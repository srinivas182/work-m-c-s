<?php

declare(strict_types=1);

namespace Wurk\Jobs\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Access\Contracts\TeamDirectory;
use Wurk\Jobs\Models\Job;
use Wurk\Jobs\Models\JobEvent;
use Wurk\Jobs\Models\JobItem;
use Wurk\Jobs\Support\Jobs;
use Wurk\Jobs\Support\JobSettingsStore;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Jobs (Sprint 103): the board (every job by stage, late ones flagged), "My jobs" for the team, a job card with the
 * quote, stages, assigning and the conversation with the customer, and the business's job settings.
 */
final class JobsController
{
    public function __construct(private Jobs $jobs, private JobSettingsStore $settings, private TenantContext $context, private TeamDirectory $team) {}

    public function index(Request $request): Response
    {
        $mine = $request->boolean('mine') || ! Gate::allows('jobs.manage');
        $me = (string) $request->user()?->getAuthIdentifier();
        $names = $this->teamNames();
        $jobs = Job::query()->where(fn ($q) => $q->whereNull('closed_at')->orWhere('closed_at', '>=', now()->subDays(3)))
            ->when($mine, fn ($q) => $q->where('assigned_to', $me))
            ->orderByRaw('ready_by is null')->orderBy('ready_by')->orderByDesc('created_at')->limit(300)->get();

        return Inertia::render('Jobs::Board', [
            'enabled' => $this->settings->enabled(),
            'stages' => $this->settings->stages(),
            'mine' => $mine,
            'canManage' => Gate::allows('jobs.manage'),
            'late' => $this->jobs->late(),
            'jobs' => $jobs->map(fn (Job $j) => [
                'id' => $j->id, 'label' => $j->label(), 'subject' => $j->subject, 'customer' => $j->customer_name, 'stage' => $j->stage,
                'assigned' => $j->assigned_to !== null ? ($names[$j->assigned_to] ?? '—') : null, 'quote' => $j->quote_status,
                'ready_by' => $j->ready_by?->setTimezone($this->context->current()->timezone())->isoFormat('ddd D MMM HH:mm'),
                'late' => $j->ready_by !== null && $j->ready_by->isPast() && ! in_array($j->stage, ['ready', 'done'], true),
            ])->values(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Jobs::Create', ['team' => $this->teamOptions()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'], 'customer_phone' => ['nullable', 'string', 'max:30'], 'customer_email' => ['nullable', 'email', 'max:255'],
            'kind' => ['required', Rule::in(['bring_in', 'on_site'])], 'subject' => ['required', 'string', 'max:160'], 'problem' => ['required', 'string', 'max:4000'],
            'registration' => ['nullable', 'string', 'max:20'], 'mileage' => ['nullable', 'string', 'max:20'], 'address' => ['nullable', 'string', 'max:200'],
            'source' => ['nullable', Rule::in(['walk_in', 'phone', 'whatsapp', 'back_office'])], 'assigned_to' => ['nullable', 'string', 'size:26'],
            'ready_by' => ['nullable', 'date'],
        ]);
        $by = (string) $request->user()?->getAuthIdentifier();
        $job = $this->jobs->create([
            'customer_name' => (string) $data['customer_name'], 'customer_phone' => $data['customer_phone'] ?? null, 'customer_email' => $data['customer_email'] ?? null,
            'kind' => (string) $data['kind'], 'subject' => (string) $data['subject'], 'problem' => (string) $data['problem'],
            'details' => ['registration' => $data['registration'] ?? null, 'mileage' => $data['mileage'] ?? null, 'address' => $data['address'] ?? null],
            'source' => $data['source'] ?? 'back_office', 'ready_by' => isset($data['ready_by']) ? CarbonImmutable::parse($data['ready_by'], $this->context->current()->timezone()) : null,
        ], $by);
        if (! empty($data['assigned_to'])) {
            $this->jobs->assign($job, $data['assigned_to'], $by);
        }

        return redirect()->route('tenant.jobs.show', ['job' => $job->id])->with('status', __(':job created. The customer has the link to follow it.', ['job' => $job->label()]));
    }

    public function show(Request $request): Response
    {
        $j = $this->find($request);
        $names = $this->teamNames();
        $tz = $this->context->current()->timezone();

        return Inertia::render('Jobs::Show', [
            'job' => [
                'id' => $j->id, 'label' => $j->label(), 'subject' => $j->subject, 'problem' => $j->problem, 'kind' => $j->kind, 'details' => $j->details ?? [],
                'customer' => ['name' => $j->customer_name, 'phone' => $j->customer_phone, 'email' => $j->customer_email],
                'stage' => $j->stage, 'assigned_to' => $j->assigned_to, 'quote' => $j->quote_status, 'invoiced' => $j->invoice_id !== null,
                'ready_by' => $j->ready_by?->setTimezone($tz)->format('Y-m-d\TH:i'), 'source' => $j->source, 'link' => $this->jobs->link($j),
                'due' => Jobs::rand($this->jobs->due($j)),
            ],
            'items' => $j->items->map(fn (JobItem $i) => ['id' => $i->id, 'kind' => $i->kind, 'description' => $i->description, 'quantity' => (float) $i->quantity,
                'unit' => Jobs::rand($i->unit_cents), 'total' => Jobs::rand($i->totalCents()), 'status' => $i->status])->values(),
            'events' => $j->events->reject(fn (JobEvent $e) => $e->type === 'told')->map(fn (JobEvent $e) => [
                'id' => $e->id, 'type' => $e->type, 'body' => $e->body, 'from_customer' => $e->from_customer, 'customer_sees' => $e->customer_sees,
                'by' => $e->from_customer ? $j->customer_name : ($e->by !== null ? ($names[$e->by] ?? __('Team')) : 'WURK'),
                'at' => $e->created_at->setTimezone($tz)->isoFormat('D MMM HH:mm'),
            ])->values(),
            'stages' => $this->settings->stages(),
            'team' => $this->teamOptions(),
            'canManage' => Gate::allows('jobs.manage'),
        ]);
    }

    public function stage(Request $request): RedirectResponse
    {
        $data = $request->validate(['stage' => ['required', Rule::in(JobSettingsStore::STAGE_KEYS)], 'note' => ['nullable', 'string', 'max:300']]);
        $this->jobs->moveTo($this->find($request), $data['stage'], (string) $request->user()?->getAuthIdentifier(), $data['note'] ?? null);

        return back();
    }

    public function assign(Request $request): RedirectResponse
    {
        Gate::authorize('jobs.manage');
        $data = $request->validate(['assigned_to' => ['nullable', 'string', 'size:26']]);
        $this->jobs->assign($this->find($request), $data['assigned_to'] ?? null, (string) $request->user()?->getAuthIdentifier());

        return back();
    }

    public function promise(Request $request): RedirectResponse
    {
        $data = $request->validate(['ready_by' => ['nullable', 'date']]);
        $this->jobs->promise($this->find($request), isset($data['ready_by']) ? CarbonImmutable::parse($data['ready_by'], $this->context->current()->timezone()) : null, (string) $request->user()?->getAuthIdentifier());

        return back();
    }

    public function addItem(Request $request): RedirectResponse
    {
        $data = $request->validate(['kind' => ['required', Rule::in(['labour', 'part', 'other'])], 'description' => ['required', 'string', 'max:200'],
            'quantity' => ['required', 'numeric', 'min:0.01', 'max:9999'], 'price' => ['required', 'numeric', 'min:0', 'max:9999999']]);
        $this->jobs->addItem($this->find($request), ['kind' => $data['kind'], 'description' => $data['description'], 'quantity' => $data['quantity'], 'unit_cents' => (int) round((float) $data['price'] * 100)]);

        return back();
    }

    public function removeItem(Request $request): RedirectResponse
    {
        $j = $this->find($request);
        $this->jobs->removeItem($j, JobItem::query()->where('job_id', $j->id)->findOrFail((string) $request->route('item')));

        return back();
    }

    public function quote(Request $request): RedirectResponse
    {
        $this->jobs->sendQuote($this->find($request), (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', __('Quote sent. You’ll be told when the customer answers.'));
    }

    /** The customer said yes (or no) by phone or at the counter. */
    public function decide(Request $request): RedirectResponse
    {
        $data = $request->validate(['approved' => ['array'], 'approved.*' => ['string', 'size:26']]);
        $this->jobs->decide($this->find($request), array_values($data['approved'] ?? []), false, (string) $request->user()?->getAuthIdentifier());

        return back();
    }

    public function message(Request $request): RedirectResponse
    {
        $data = $request->validate(['text' => ['required', 'string', 'max:2000'], 'to_customer' => ['boolean']]);
        $j = $this->find($request);
        $by = (string) $request->user()?->getAuthIdentifier();
        $request->boolean('to_customer') ? $this->jobs->message($j, $data['text'], false, $by) : $this->jobs->note($j, $data['text'], $by);

        return back();
    }

    public function invoice(Request $request): RedirectResponse
    {
        Gate::authorize('jobs.manage');
        $invoice = $this->jobs->invoice($this->find($request), $request->boolean('send', true), (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', __(':invoice created:sent', ['invoice' => $invoice['label'], 'sent' => $invoice['sent_by'] !== null && $invoice['sent_by'] !== 'link' ? __(' and sent by :how.', ['how' => $invoice['sent_by']]) : '.']));
    }

    public function settings(): Response
    {
        return Inertia::render('Jobs::Settings', ['enabled' => $this->settings->enabled(), 'byDefault' => $this->settings->onByDefault(), 'stages' => $this->settings->stages()]);
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $data = $request->validate(['enabled' => ['boolean'], 'stages' => ['array'], 'stages.*.key' => ['required', Rule::in(JobSettingsStore::STAGE_KEYS)],
            'stages.*.label' => ['nullable', 'string', 'max:40'], 'stages.*.tell' => ['boolean']]);
        $this->settings->save((bool) ($data['enabled'] ?? false), array_values($data['stages'] ?? []));

        return back()->with('status', __('Saved.'));
    }

    /** Staff who only work on jobs see their own; managers see every job. */
    private function find(Request $request): Job
    {
        $job = Job::query()->findOrFail((string) $request->route('job'));
        abort_unless(Gate::allows('jobs.manage') || $job->assigned_to === (string) $request->user()?->getAuthIdentifier(), 403);

        return $job;
    }

    /** @return array<string, string> identity id => name */
    private function teamNames(): array
    {
        $out = [];
        foreach ($this->team->roster() as $m) {
            $out[$m['identity_id']] = $m['name'];
        }

        return $out;
    }

    /** @return list<array{id: string, name: string}> */
    private function teamOptions(): array
    {
        return array_values(array_map(fn (array $m) => ['id' => $m['identity_id'], 'name' => $m['name']], array_filter($this->team->roster(), fn (array $m) => $m['active'])));
    }
}
