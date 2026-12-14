<?php

declare(strict_types=1);

namespace Wurk\Jobs\Support;

use Carbon\CarbonInterface;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;
use Wurk\Access\Contracts\TeamDirectory;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Crm\Contracts\ContactBook;
use Wurk\Jobs\Models\Job;
use Wurk\Jobs\Models\JobEvent;
use Wurk\Jobs\Models\JobItem;
use Wurk\Platform\Contracts\JobInvoices;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Job cards (Sprint 103): a customer asks, the business quotes, the customer approves line by line, the job is assigned
 * and moves through the business's stages, the customer is told at the stages that matter, and it becomes an invoice.
 * Everything that happens is an event on the job; the ones the customer sees make their job page.
 */
final readonly class Jobs
{
    public function __construct(
        private TenantContext $context,
        private JobSettingsStore $settings,
        private JobNotifier $notifier,
        private ContactBook $contacts,
        private TeamDirectory $team,
        private AuditLog $audit,
    ) {}

    /**
     * @param  array{customer_name: string, customer_phone?: string|null, customer_email?: string|null, subject: string, problem: string,
     *   kind?: string|null, details?: array<string, string|null>|null, source?: string|null, ready_by?: CarbonInterface|null, branch_id?: string|null}  $data
     */
    public function create(array $data, ?string $by): Job
    {
        $phone = self::phone($data['customer_phone'] ?? null);
        $email = ($e = strtolower(trim((string) ($data['customer_email'] ?? '')))) !== '' ? $e : null;
        if ($phone === null && $email === null) {
            throw ValidationException::withMessages(['customer_phone' => __('A mobile number or email, so the customer can follow the job.')]);
        }
        $details = array_filter(array_map(fn ($v) => is_string($v) ? mb_substr(trim($v), 0, 120) : null, (array) ($data['details'] ?? [])), fn ($v) => $v !== null && $v !== '');
        $job = DB::connection($this->context->connectionName())->transaction(function () use ($data, $phone, $email, $details, $by): Job {
            $number = (int) Job::query()->lockForUpdate()->max('number') + 1;

            return Job::query()->create([
                'number' => $number, 'branch_id' => $data['branch_id'] ?? null,
                'customer_name' => mb_substr(trim($data['customer_name']), 0, 120), 'customer_phone' => $phone, 'customer_email' => $email,
                'kind' => ($data['kind'] ?? 'bring_in') === 'on_site' ? 'on_site' : 'bring_in',
                'subject' => mb_substr(trim($data['subject']), 0, 160), 'details' => $details ?: null, 'problem' => mb_substr(trim($data['problem']), 0, 4000),
                'source' => in_array($data['source'] ?? null, ['chat', 'whatsapp', 'form', 'walk_in', 'phone', 'booking', 'back_office'], true) ? $data['source'] : 'back_office',
                'stage' => 'received', 'ready_by' => $data['ready_by'] ?? null, 'created_by' => $by,
            ]);
        });
        try {
            $contact = $this->contacts->remember($job->customer_name, $phone, $email, 'job', $job->id, $job->branch_id, "{$job->label()}: {$job->subject}");
            $job->forceFill(['contact_id' => $contact])->save();
        } catch (Throwable $e) {
            report($e);
        }
        // Sprint 113 (T-03): a request from the website is the customer's own words — shown as theirs, not the business's.
        $this->event($job, 'created', true, $by, $job->problem, fromCustomer: $job->source === 'form');
        $this->audit->record('jobs.created', 'job', $job->id, ['number' => $job->number, 'source' => $job->source]);
        $stage = $this->settings->stage('received');
        if ($stage['tell']) {
            $this->tell($job, __('We’ve got your request (:job). We’ll keep you posted here.', ['job' => $job->label()]), 'received');
        }
        if ($by === null) { // asked for by the customer (chat, form): the team hears about it
            app(PushNotifications::class)->notify('booking', __('New job request: :subject', ['subject' => $job->subject]), $job->customer_name.' — '.Str::limit($job->problem, 80), route('tenant.jobs.show', ['job' => $job->id], false));
        }

        return $job;
    }

    /** Moves the job on. The customer is told when the business chose to tell them at this stage. */
    public function moveTo(Job $job, string $stage, ?string $by, ?string $note = null): Job
    {
        if (! in_array($stage, JobSettingsStore::STAGE_KEYS, true)) {
            throw ValidationException::withMessages(['stage' => __('Unknown stage.')]);
        }
        if ($stage === $job->stage) {
            return $job;
        }
        $was = $job->stage;
        $job->forceFill(['stage' => $stage, 'closed_at' => $stage === 'done' ? now() : null,
            'ready_at' => in_array($stage, ['ready', 'done'], true) ? ($job->ready_at ?? now()) : null])->save();
        $s = $this->settings->stage($stage);
        $words = $s['label'].($note !== null && trim($note) !== '' ? ' — '.trim($note) : '');
        $this->event($job, 'stage', true, $by, $words, ['from' => $was, 'to' => $stage]);
        if ($s['tell']) {
            $news = match ($stage) {
                'ready' => $s['label'].'.'.($this->due($job) > 0 ? ' '.__('To pay: :amount.', ['amount' => self::rand($this->due($job))]) : '').($note ? ' '.trim($note) : ''),
                default => $words.'.',
            };
            $this->tell($job, $news, $stage);
        }

        return $job;
    }

    public function assign(Job $job, ?string $identityId, ?string $by): Job
    {
        $name = null;
        if ($identityId !== null) {
            $member = collect($this->team->roster())->firstWhere('identity_id', $identityId);
            if ($member === null || ! $member['active']) {
                throw ValidationException::withMessages(['assigned_to' => __('Choose someone on the team.')]);
            }
            // Sprint 108: assigned to someone whose role can't open jobs, the job was invisible to them.
            if (! self::canWork($identityId)) {
                throw ValidationException::withMessages(['assigned_to' => __(':name’s role can’t open jobs. In Team, give them the Staff role, or a role with “Jobs: work on the jobs assigned to them”.', ['name' => $member['name']])]);
            }
            $name = $member['name'];
        }
        $job->forceFill(['assigned_to' => $identityId])->save();
        $this->event($job, 'assigned', false, $by, $name ?? __('Nobody'));
        if ($identityId !== null && $identityId !== $by) {
            app(PushNotifications::class)->notify('booking', __('New job for you: :subject', ['subject' => $job->subject]), Str::limit($job->problem, 100),
                route('tenant.jobs.show', ['job' => $job->id], false), 'jobs.work', [$identityId], $by);
        }

        return $job;
    }

    /** When it's promised. The customer is told when it's set or moved. */
    public function promise(Job $job, ?CarbonInterface $readyBy, ?string $by): Job
    {
        $job->forceFill(['ready_by' => $readyBy, 'late_warned_at' => null])->save();
        if ($readyBy !== null) {
            $when = $readyBy->setTimezone($this->context->current()->timezone())->isoFormat('ddd D MMM, HH:mm');
            $this->event($job, 'promised', true, $by, __('Ready by :when', ['when' => $when]));
            $this->tell($job, __('It should be ready by :when.', ['when' => $when]), 'promise:'.$readyBy->getTimestamp());
        }

        return $job;
    }

    /** @param array{kind?: string|null, description: string, quantity?: int|float|string|null, unit_cents: int} $line */
    public function addItem(Job $job, array $line): JobItem
    {
        if ($job->invoice_id !== null) {
            throw ValidationException::withMessages(['description' => __('This job is invoiced already.')]);
        }

        return JobItem::query()->create([
            'job_id' => $job->id, 'kind' => in_array($line['kind'] ?? null, ['labour', 'part', 'other'], true) ? $line['kind'] : 'labour',
            'description' => mb_substr(trim($line['description']), 0, 200), 'quantity' => max(0.01, (float) ($line['quantity'] ?? 1)),
            'unit_cents' => max(0, $line['unit_cents']), 'position' => (int) $job->items()->max('position') + 1,
        ]);
    }

    public function removeItem(Job $job, JobItem $item): void
    {
        if ($item->job_id === $job->id && $item->status === 'proposed' && $job->invoice_id === null) {
            $item->delete();
        }
    }

    /** Sends the lines still waiting for an answer to the customer, to approve on their job page. */
    public function sendQuote(Job $job, ?string $by): Job
    {
        $waiting = $job->items()->where('status', 'proposed')->get();
        if ($waiting->isEmpty()) {
            throw ValidationException::withMessages(['items' => __('Add what the work costs first.')]);
        }
        $total = $waiting->sum(fn (JobItem $i) => $i->totalCents());
        $job->forceFill(['quote_status' => 'sent', 'quote_sent_at' => now(), 'stage' => in_array($job->stage, ['received', 'checking'], true) ? 'quote' : $job->stage])->save();
        $this->event($job, 'quote', true, $by, __('Quote: :total', ['total' => self::rand($total)]), ['items' => $waiting->pluck('id')->all()]);
        $this->tell($job, __('Your quote is ready: :total. Please approve it (all or part) on the link.', ['total' => self::rand($total)]), 'quote:'.$job->quote_sent_at?->getTimestamp());

        return $job;
    }

    /**
     * The customer's answer, line by line (or the business recording it from a phone call). Anything approved starts
     * the work; the team is told either way.
     *
     * @param  list<string>  $approved
     */
    public function decide(Job $job, array $approved, bool $fromCustomer, ?string $by): Job
    {
        $waiting = $job->items()->where('status', 'proposed')->get();
        if ($waiting->isEmpty()) {
            return $job;
        }
        $yes = $waiting->filter(fn (JobItem $i) => in_array($i->id, $approved, true));
        $no = $waiting->reject(fn (JobItem $i) => in_array($i->id, $approved, true));
        JobItem::query()->whereIn('id', $yes->pluck('id'))->update(['status' => 'approved', 'decided_at' => now()]);
        JobItem::query()->whereIn('id', $no->pluck('id'))->update(['status' => 'declined', 'decided_at' => now()]);
        $status = match (true) {
            $no->isEmpty() => 'approved',
            $yes->isEmpty() => 'declined',
            default => 'partly',
        };
        $job->forceFill(['quote_status' => $status, 'stage' => $yes->isNotEmpty() && $job->stage === 'quote' ? 'in_progress' : $job->stage])->save();
        $words = match ($status) {
            'approved' => __('Approved: :total', ['total' => self::rand($yes->sum(fn (JobItem $i) => $i->totalCents()))]),
            'declined' => __('Declined the quote'),
            default => __('Approved :yes; not now: :no', ['yes' => $yes->pluck('description')->implode(', '), 'no' => $no->pluck('description')->implode(', ')]),
        };
        $this->event($job, $status === 'declined' ? 'declined' : 'approved', true, $by, $words, ['approved' => $yes->pluck('id')->values()->all(), 'declined' => $no->pluck('id')->values()->all()], $fromCustomer);
        $this->audit->record('jobs.quote_decided', 'job', $job->id, ['status' => $status, 'by_customer' => $fromCustomer]);
        if ($fromCustomer) {
            app(PushNotifications::class)->notify('booking', __(':customer answered the quote', ['customer' => $job->customer_name]), $job->label().': '.$words,
                route('tenant.jobs.show', ['job' => $job->id], false), 'jobs.work', array_values(array_filter([$job->assigned_to])));
        }

        return $job;
    }

    /** A message on the job: from the customer (their page) or to them (the team), which they're sent. */
    public function message(Job $job, string $text, bool $fromCustomer, ?string $by): JobEvent
    {
        $text = mb_substr(trim($text), 0, 2000);
        if ($text === '') {
            throw ValidationException::withMessages(['message' => __('Write a message.')]);
        }
        $event = $this->event($job, 'message', true, $by, $text, null, $fromCustomer);
        if ($fromCustomer) {
            app(PushNotifications::class)->notify('chat', __('Message from :customer', ['customer' => $job->customer_name]), $job->label().': '.Str::limit($text, 100),
                route('tenant.jobs.show', ['job' => $job->id], false), 'jobs.work', array_values(array_filter([$job->assigned_to])));
        } else {
            $this->tell($job, $text, 'msg:'.$event->id);
        }

        return $event;
    }

    /** A note for the team only. */
    public function note(Job $job, string $text, ?string $by): JobEvent
    {
        return $this->event($job, 'note', false, $by, mb_substr(trim($text), 0, 2000));
    }

    /**
     * The invoice: approved lines (and anything never sent for approval), sent to the customer when asked.
     *
     * @return array{id: string, label: string, link: string, sent_by: string|null}
     */
    public function invoice(Job $job, bool $send, ?string $by): array
    {
        if ($job->invoice_id !== null) {
            throw ValidationException::withMessages(['invoice' => __('This job is invoiced already.')]);
        }
        $lines = $job->items()->whereIn('status', ['approved', 'proposed'])->get()
            ->map(fn (JobItem $i) => ['description' => $i->description, 'quantity' => (float) $i->quantity, 'unit_cents' => $i->unit_cents])->all();
        $lines = array_values($lines);
        if ($lines === []) {
            throw ValidationException::withMessages(['invoice' => __('Add what the work costs first.')]);
        }
        $invoice = app(JobInvoices::class)->create($job->customer_name, $job->customer_phone, $job->customer_email, $lines, $send, $by);
        $job->forceFill(['invoice_id' => $invoice['id']])->save();
        $this->event($job, 'invoiced', true, $by, $invoice['label'], ['link' => $invoice['link']]);

        return $invoice;
    }

    /** The customer's job page: no login, the link is the key (signed, never expires). */
    public function link(Job $job): string
    {
        return URL::signedRoute('jobs.public.show', ['handle' => $this->context->current()->handle(), 'job' => $job->id]);
    }

    /** What the customer owes for the work agreed so far (cents, before VAT). */
    public function due(Job $job): int
    {
        return (int) $job->items()->whereIn('status', ['approved'])->get()->sum(fn (JobItem $i) => $i->totalCents());
    }

    /** Jobs past their promised time and not yet ready, for the board and the owner's warning. */
    public function late(): int
    {
        return Job::query()->whereNotNull('ready_by')->where('ready_by', '<', now())->whereNotIn('stage', ['ready', 'done'])->count();
    }

    public static function rand(int $cents): string
    {
        return 'R'.number_format($cents / 100, 2, '.', ' ');
    }

    /** South African numbers to +27…; anything else as typed (digits and a leading +). */
    public static function phone(?string $phone): ?string
    {
        $digits = preg_replace('/[^\d+]/', '', (string) $phone) ?? '';
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            return '+27'.substr($digits, 1);
        }

        return str_starts_with($digits, '+') ? $digits : (strlen($digits) >= 11 ? '+'.$digits : $digits);
    }

    /** @param array<string, mixed>|null $data */
    private function event(Job $job, string $type, bool $customerSees, ?string $by, ?string $body, ?array $data = null, bool $fromCustomer = false): JobEvent
    {
        $job->touch();

        return JobEvent::query()->create(['job_id' => $job->id, 'type' => $type, 'customer_sees' => $customerSees, 'from_customer' => $fromCustomer,
            'by' => $fromCustomer ? null : $by, 'body' => $body, 'data' => $data, 'created_at' => now()]);
    }

    private function tell(Job $job, string $news, string $key): void
    {
        $how = $this->notifier->tell($job, $news, $this->link($job), $key);
        if ($how !== 'none') {
            JobEvent::query()->create(['job_id' => $job->id, 'type' => 'told', 'customer_sees' => false, 'body' => $how, 'data' => ['key' => $key], 'created_at' => now()]);
        }
    }

    /** Whether this person's role lets them open the jobs assigned to them (Sprint 108). */
    public static function canWork(string $identityId): bool
    {
        return Gate::forUser(new GenericUser(['id' => $identityId]))->allows('jobs.work');
    }
}
