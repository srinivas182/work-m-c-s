<?php

declare(strict_types=1);

namespace Wurk\Jobs\Support;

use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;
use Wurk\Access\Contracts\TeamDirectory;
use Wurk\Ai\Contracts\Ai;
use Wurk\Jobs\Models\Job;
use Wurk\Jobs\Models\JobEvent;
use Wurk\Jobs\Models\JobItem;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Sprint 104: running the jobs as a team — photos and voice notes from the phone, who to give the next job to, late
 * warnings before the customer has to ask, reminders for unanswered quotes, follow-ups on work the customer said
 * "not now" to, and how the business is doing (on time, quotes approved).
 */
final readonly class JobTeam
{
    public const DISK = 'local';

    /** Quotes unanswered this long get one reminder. */
    public const QUOTE_REMINDER_HOURS = 24;

    /** Declined work is worth asking about again after this long. */
    public const FOLLOW_UP_DAYS = 30;

    public function __construct(private TenantContext $context, private Jobs $jobs, private TeamDirectory $team) {}

    /** A photo on the job (what the mechanic found); the customer sees it on their page when shared. */
    public function photo(Job $job, UploadedFile $file, bool $customerSees, ?string $caption, ?string $by): JobEvent
    {
        $path = 'jobs/'.$this->context->id().'/'.$job->id.'/'.Str::ulid().'.'.($file->guessExtension() ?: 'jpg');
        Storage::disk(self::DISK)->put($path, (string) file_get_contents($file->getRealPath()));
        $job->touch();

        return JobEvent::query()->create(['job_id' => $job->id, 'type' => 'photo', 'customer_sees' => $customerSees, 'by' => $by,
            'body' => $caption !== null && trim($caption) !== '' ? mb_substr(trim($caption), 0, 300) : null, 'data' => ['path' => $path, 'mime' => $file->getMimeType()], 'created_at' => now()]);
    }

    /**
     * The photo's bytes, only for a photo on this job (and only a shared one when the customer asks).
     *
     * @return array{bytes: string, mime: string}|null
     */
    public function photoFile(Job $job, string $eventId, bool $forCustomer): ?array
    {
        $e = JobEvent::query()->where('job_id', $job->id)->where('type', 'photo')->find($eventId);
        if ($e === null || ($forCustomer && ! $e->customer_sees)) {
            return null;
        }
        $bytes = Storage::disk(self::DISK)->get((string) ($e->data['path'] ?? ''));

        return $bytes === null ? null : ['bytes' => $bytes, 'mime' => (string) ($e->data['mime'] ?? 'image/jpeg')];
    }

    /**
     * A voice note from the mechanic: written down by WURK AI, kept as a note for the team or sent to the customer.
     */
    public function voice(Job $job, UploadedFile $audio, bool $toCustomer, ?string $by): JobEvent
    {
        try {
            $heard = app(Ai::class)->transcribe((string) file_get_contents($audio->getRealPath()), (string) $audio->getMimeType(), null, $this->context->id());
        } catch (Throwable) {
            throw ValidationException::withMessages(['audio' => __('WURK AI couldn’t write that down just now. Type it instead.')]);
        }
        if ($heard->unclear()) {
            throw ValidationException::withMessages(['audio' => __('That wasn’t clear enough to write down. Try again, closer to the phone.')]);
        }

        return $toCustomer ? $this->jobs->message($job, $heard->text, false, $by) : $this->jobs->note($job, '🎙 '.$heard->text, $by);
    }

    /**
     * Who to give the next job to: the active team member with the fewest open jobs.
     *
     * @return array{id: string, name: string, open: int}|null
     */
    public function suggest(): ?array
    {
        $open = Job::query()->whereNull('closed_at')->whereNotIn('stage', ['ready', 'done'])->whereNotNull('assigned_to')
            ->selectRaw('assigned_to, count(*) as n')->groupBy('assigned_to')->pluck('n', 'assigned_to')->all();
        $best = null;
        foreach ($this->team->roster() as $m) {
            if (! $m['active']) {
                continue;
            }
            $n = (int) ($open[$m['identity_id']] ?? 0);
            if ($best === null || $n < $best['open']) {
                $best = ['id' => $m['identity_id'], 'name' => $m['name'], 'open' => $n];
            }
        }

        return $best;
    }

    /** The prepared "running late" message, sent with one tap; the new time is optional. */
    public function runningLate(Job $job, ?CarbonInterface $newTime, ?string $by): void
    {
        if ($newTime !== null) {
            $job->forceFill(['ready_by' => $newTime, 'late_warned_at' => null])->save();
        }
        $when = $newTime?->setTimezone($this->context->current()->timezone())->isoFormat('ddd D MMM, HH:mm');
        $this->jobs->message($job, $when !== null
            ? __('We’re sorry — your :subject is taking longer than we said. It should now be ready by :when. We’ll keep you posted.', ['subject' => $job->subject, 'when' => $when])
            : __('We’re sorry — your :subject is taking longer than we said. We’ll update you as soon as we know more.', ['subject' => $job->subject]), false, $by);
    }

    /**
     * Every 15 minutes: the team hears before a job runs late (30 minutes before its time, once), and a quote
     * left unanswered for a day is sent to the customer again (once).
     *
     * @return array{late: int, reminded: int}
     */
    public function nudge(): array
    {
        $late = 0;
        foreach (Job::query()->whereNull('late_warned_at')->whereNotNull('ready_by')->where('ready_by', '<', now()->addMinutes(30))
            ->whereNotIn('stage', ['ready', 'done'])->limit(100)->get() as $job) {
            app(PushNotifications::class)->notify('booking', __('Running late? :subject', ['subject' => $job->subject]),
                __(':job was promised for :when. Tap to let the customer know.', ['job' => $job->label(), 'when' => $job->ready_by?->setTimezone($this->context->current()->timezone())->format('H:i')]),
                route('tenant.jobs.show', ['job' => $job->id], false), 'jobs.manage', array_values(array_filter([$job->assigned_to])));
            $job->forceFill(['late_warned_at' => now()])->save();
            $late++;
        }
        $reminded = 0;
        foreach (Job::query()->where('quote_status', 'sent')->whereNull('quote_reminded_at')->where('quote_sent_at', '<', now()->subHours(self::QUOTE_REMINDER_HOURS))
            ->whereNull('closed_at')->limit(100)->get() as $job) {
            $waiting = $job->items()->where('status', 'proposed')->get();
            if ($waiting->isNotEmpty()) {
                $this->jobs->message($job, __('A reminder: your quote for :subject (:total) is waiting for your OK. Approve all or part of it on the link — nothing is done without it.',
                    ['subject' => $job->subject, 'total' => Jobs::rand((int) $waiting->sum(fn (JobItem $i) => $i->totalCents()))]), false, null);
            }
            $job->forceFill(['quote_reminded_at' => now()])->save();
            $reminded++;
        }

        return ['late' => $late, 'reminded' => $reminded];
    }

    /**
     * Customers who said "not now" to part of a quote a month or more ago, on finished jobs: worth one friendly ask.
     *
     * @return list<array{id: string, label: string, customer: string, subject: string, declined: list<string>, total: string}>
     */
    public function followUps(): array
    {
        $out = [];
        foreach (Job::query()->whereNotNull('closed_at')->where('closed_at', '<', now()->subDays(self::FOLLOW_UP_DAYS))->whereNull('followed_up_at')
            ->whereHas('items', fn ($q) => $q->where('status', 'declined'))->latest('closed_at')->limit(50)->get() as $job) {
            $declined = $job->items()->where('status', 'declined')->get();
            $out[] = ['id' => $job->id, 'label' => $job->label(), 'customer' => $job->customer_name, 'subject' => $job->subject,
                'declined' => array_values(array_map('strval', $declined->pluck('description')->all())), 'total' => Jobs::rand((int) $declined->sum(fn (JobItem $i) => $i->totalCents()))];
        }

        return $out;
    }

    public function followUp(Job $job, ?string $by): void
    {
        $declined = $job->items()->where('status', 'declined')->pluck('description')->implode(', ');
        if ($declined === '') {
            return;
        }
        $this->jobs->message($job, __('Hi! Last time we suggested: :work. Would you like us to book that in for your :subject? Reply here and we’ll arrange it.', ['work' => $declined, 'subject' => $job->subject]), false, $by);
        $job->forceFill(['followed_up_at' => now()])->save();
    }

    /**
     * The last 30 days: jobs ready on time (of those promised a time), quotes approved (of those answered), jobs done.
     *
     * @return array{on_time: int|null, approved: int|null, done: int}
     */
    public function stats(): array
    {
        $since = now()->subDays(30);
        $promised = Job::query()->whereNotNull('ready_by')->whereNotNull('ready_at')->where('ready_at', '>=', $since)->get(['ready_by', 'ready_at']);
        $onTime = $promised->filter(fn (Job $j) => $j->ready_at !== null && $j->ready_by !== null && $j->ready_at->lte($j->ready_by))->count();
        $answered = Job::query()->whereIn('quote_status', ['approved', 'partly', 'declined'])->where('updated_at', '>=', $since)->pluck('quote_status');

        return [
            'on_time' => $promised->isEmpty() ? null : (int) round(100 * $onTime / $promised->count()),
            'approved' => $answered->isEmpty() ? null : (int) round(100 * $answered->filter(fn ($s) => $s !== 'declined')->count() / $answered->count()),
            'done' => Job::query()->where('stage', 'done')->where('closed_at', '>=', $since)->count(),
        ];
    }
}
