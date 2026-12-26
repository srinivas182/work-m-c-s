<?php

declare(strict_types=1);

namespace Wurk\Campaigns\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Campaigns\Exceptions\CampaignHeld;
use Wurk\Campaigns\Support\CampaignResults;
use Wurk\Campaigns\Support\CampaignSender;
use Wurk\Campaigns\Support\Journeys;
use Wurk\Campaigns\Support\ReadyMade;
use Wurk\Crm\Contracts\Audiences;
use Wurk\Crm\Contracts\Takings;
use Wurk\Identity\Contracts\PeopleDirectory;
use Wurk\Platform\Contracts\AudienceFilters;
use Wurk\Platform\Contracts\AudienceSegments;
use Wurk\Platform\Support\Undo;
use Wurk\Tenancy\Contracts\BranchDirectory;
use Wurk\Tenancy\Contracts\TenantContext;

/** Customers → Campaigns (Sprint 15.3a). */
final class CampaignsController
{
    public const SEGMENTS = ['all' => 'Everyone who agreed to hear from you', 'recent' => 'Seen in the last 30 days', 'inactive' => 'Not seen in 60+ days', 'branch' => 'Customers of one branch'];

    public function __construct(private TenantContext $context, private CampaignSender $sender) {}

    public function index(): Response
    {
        $db = DB::connection($this->context->connectionName());
        $t = $this->context->id();
        $stats = $db->table('campaign_messages')->where('tenant_id', $t)->selectRaw("campaign_id, count(*) as total, sum(case when status = 'sent' then 1 else 0 end) as sent, sum(case when status = 'failed' then 1 else 0 end) as failed, count(opened_at) as opened, count(clicked_at) as clicked")
            ->groupBy('campaign_id')->get()->keyBy('campaign_id');

        $redeemed = $db->table('coupon_redemptions')->join('coupons', 'coupons.id', '=', 'coupon_redemptions.coupon_id')->where('coupon_redemptions.tenant_id', $t)->where('coupons.tenant_id', $t)
            ->whereNotNull('coupons.campaign_id')->whereNull('coupon_redemptions.released_at')->get(['coupons.campaign_id', 'coupon_redemptions.source_type', 'coupon_redemptions.source_id'])->groupBy('campaign_id');
        $takings = app(Takings::class);

        return Inertia::render('Campaigns::Index', [
            'campaigns' => $db->table('campaigns')->where('tenant_id', $t)->whereNull('deleted_at')->orderByDesc('created_at')->limit(50)->get()->map(fn ($c) => [
                'brought' => app(CampaignResults::class)->forCampaign((string) $c->id, $c->sent_at === null ? null : (string) $c->sent_at), // 119.4
                'redeemed' => isset($redeemed[$c->id]) ? $redeemed[$c->id]->count() : 0,
                'sales_cents' => isset($redeemed[$c->id]) ? $takings->paidFor(array_values($redeemed[$c->id]->map(fn ($r) => [(string) $r->source_type, (string) $r->source_id])->all())) : 0,
                'id' => $c->id, 'name' => $c->name, 'channel' => $c->channel, 'status' => $c->status, 'scheduled_at' => $c->scheduled_at, 'sent_at' => $c->sent_at,
                'sent' => (int) ($stats[$c->id]->sent ?? 0), 'failed' => (int) ($stats[$c->id]->failed ?? 0), 'total' => (int) ($stats[$c->id]->total ?? 0),
                'opened' => (int) ($stats[$c->id]->opened ?? 0), 'clicked' => (int) ($stats[$c->id]->clicked ?? 0),
            ])->all(),
            'readyMade' => ReadyMade::all(),
            'journeys' => app(Journeys::class)->all(), // 119.3
            // 120.2: how many agreed, and the link that asks the rest.
            'consent' => [...app(Audiences::class)->consentCounts(), 'link' => (parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https').'://'.$this->context->current()->handle().'.'.config('wurk.domains.root').'/stay-in-touch'],
            'thisMonth' => app(CampaignResults::class)->between(CarbonImmutable::now()->startOfMonth(), CarbonImmutable::now()->addMinute()), // 119.4
        ]);
    }

    public function create(Request $request, BranchDirectory $branches): Response
    {
        $ready = ReadyMade::all()[(string) $request->query('ready', '')] ?? null;

        return Inertia::render('Campaigns::Compose', ['segments' => $this->segments(), 'filters' => app(AudienceFilters::class)->available(), // 119.1
            'saved' => $this->savedAudiences(), // 119.2
            // 125.1: this line had slipped into the comment above, so the page crashed for every business.
            'branches' => $branches->several() ? array_map(fn ($b) => ['id' => $b['id'], 'name' => $b['name']], $branches->all()) : [],
            'draft' => $ready]);
    }

    public function estimate(Request $request): JsonResponse
    {
        $d = $this->validateAudience($request);

        return response()->json($this->sender->estimate($d['channel'], $d['segment'], $d['branch_id'] ?? null, $d['rules'] ?? null));
    }

    public function store(Request $request): RedirectResponse
    {
        $d = [...$this->validateAudience($request), ...$request->validate([
            'name' => ['required', 'string', 'max:120'], 'subject' => ['nullable', 'required_if:channel,email', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:'.($request->input('channel') === 'sms' ? 300 : 10000)],
        ], ['subject.required_if' => 'An email needs a subject.', 'body.max' => 'SMS messages are kept to 300 characters.'])];
        $id = (string) Str::ulid();
        DB::connection($this->context->connectionName())->table('campaigns')->insert(['id' => $id, 'tenant_id' => $this->context->id(), 'name' => $d['name'], 'channel' => $d['channel'],
            'segment' => $d['segment'], 'branch_id' => $d['branch_id'] ?? null,
            'rules' => $d['segment'] === 'custom' ? json_encode(CampaignSender::rules($d['rules'] ?? null)) : null, 'subject' => $d['subject'] ?? null, 'body' => $d['body'], 'status' => 'draft',
            'created_by' => (string) Auth::id(), 'created_at' => now(), 'updated_at' => now()]);

        // Sprint 112: to the campaign itself — the current address is "…/campaigns/new", so "…/new/{id}" was a 404.
        return redirect()->route('tenant.campaigns.show', ['campaign' => $id])->with('status', 'Saved. Send yourself a test, then send it.');
    }

    /** Sprint 119.3: switch a ready-made journey on or off, and word its message. */
    public function saveJourney(Request $request, string $journey): RedirectResponse
    {
        $d = $request->validate(['on' => ['required', 'boolean'], 'channel' => ['required', Rule::in(['email', 'sms'])],
            'subject' => ['nullable', 'required_if:channel,email', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:'.($request->input('channel') === 'sms' ? 300 : 10000)], 'days' => ['nullable', 'integer', 'min:14', 'max:730']],
            ['subject.required_if' => 'An email needs a subject.', 'body.max' => 'SMS messages are kept to 300 characters.']);
        app(Journeys::class)->save($journey, ['on' => (bool) $d['on'], 'channel' => (string) $d['channel'], 'subject' => $d['subject'] ?? null, 'body' => (string) $d['body'], 'days' => $d['days'] ?? null]);
        $name = __(Journeys::JOURNEYS[$journey]['name']);

        return back()->with('status', $d['on'] ? __(':name is on — it sends each morning to the customers it fits.', ['name' => $name]) : __(':name is off.', ['name' => $name]));
    }

    /** Sprint 119.2: keep "Choose who" rules under a name, to use again. */
    public function saveAudience(Request $request): RedirectResponse
    {
        $d = $request->validate(['name' => ['required', 'string', 'max:80'], 'rules' => ['required', 'array', 'min:1', 'max:5'],
            'rules.*.key' => ['required', 'string', Rule::in(array_column(app(AudienceFilters::class)->available(), 'key'))], 'rules.*.value' => ['required', 'max:60']]);
        DB::connection($this->context->connectionName())->table('campaign_audiences')->insert(['id' => (string) Str::ulid(), 'tenant_id' => $this->context->id(),
            'name' => trim((string) $d['name']), 'rules' => json_encode(CampaignSender::rules($d['rules'])), 'created_by' => (string) Auth::id(), 'created_at' => now(), 'updated_at' => now()]);

        return back()->with('status', __('Saved as “:name” — pick it next time under Who.', ['name' => trim((string) $d['name'])]));
    }

    public function forgetAudience(string $audience): RedirectResponse
    {
        DB::connection($this->context->connectionName())->table('campaign_audiences')->where('tenant_id', $this->context->id())->where('id', $audience)->delete();

        return back()->with('status', __('Saved audience removed.'));
    }

    /** @return list<array{id: string, name: string, rules: list<array{key: string, value: string}>}> */
    private function savedAudiences(): array
    {
        return array_values(DB::connection($this->context->connectionName())->table('campaign_audiences')->where('tenant_id', $this->context->id())->orderBy('name')->get()
            ->map(fn ($a) => ['id' => (string) $a->id, 'name' => (string) $a->name, 'rules' => CampaignSender::rules(CampaignSender::decode($a->rules))])->all());
    }

    public function show(string $campaign): Response
    {
        $c = $this->find($campaign);

        return Inertia::render('Campaigns::Show', ['campaign' => (array) $c, 'segment' => $c->segment === 'list' ? __('Customers a journey picked') : ($this->segments()[$c->segment] ?? $c->segment),
            'estimate' => in_array($c->status, ['draft', 'scheduled'], true) ? $this->sender->estimate((string) $c->channel, (string) $c->segment, $c->branch_id, CampaignSender::decode($c->rules ?? null)) : null]);
    }

    public function test(string $campaign, PeopleDirectory $people): RedirectResponse
    {
        $c = $this->find($campaign);
        $me = $people->contacts([(string) Auth::id()])[(string) Auth::id()] ?? null;
        $to = $c->channel === 'sms' ? ($me['phone'] ?? null) : ($me['email'] ?? null);
        if ($to === null) {
            throw ValidationException::withMessages(['send' => 'We have no '.($c->channel === 'sms' ? 'phone number' : 'email').' for you to send the test to.']);
        }
        $this->act(fn () => $this->sender->test($campaign, (string) $to, (string) ($me['name'] ?? 'Test')));

        return back()->with('status', 'Test sent to '.$to.'.');
    }

    /** Delete a draft (Sprint 16.6b) — restorable from Recently deleted for 30 days. Sent or scheduled campaigns stay. */
    public function destroy(string $campaign, AuditLog $audit): RedirectResponse
    {
        $c = $this->find($campaign);
        if ($c->status !== 'draft') {
            return back()->with('warning', 'Only drafts can be deleted — cancel the schedule first.');
        }
        DB::connection($this->context->connectionName())->table('campaigns')->where('tenant_id', $this->context->id())->where('id', $c->id)->update(['deleted_at' => now()]);
        $audit->record('campaigns.draft_deleted', 'campaign', $c->id, ['name' => $c->name]);

        return redirect()->route('tenant.campaigns')->with('status', "Draft “{$c->name}” deleted.")->with('undo', Undo::restore('campaigns', $c->id)); // 128.4
    }

    public function send(Request $request, string $campaign): RedirectResponse
    {
        $d = $request->validate(['when' => ['required', Rule::in(['now', 'later'])], 'at' => ['nullable', 'required_if:when,later', 'date', 'after:now']], ['at.after' => 'Pick a time in the future.']);
        $c = $this->find($campaign);
        if ($d['when'] === 'later') {
            if (! in_array($c->status, ['draft', 'scheduled'], true)) {
                throw ValidationException::withMessages(['send' => 'This campaign has already been sent.']);
            }
            DB::connection($this->context->connectionName())->table('campaigns')->where('tenant_id', $this->context->id())->where('id', $c->id)->whereIn('status', ['draft', 'scheduled'])
                ->update(['status' => 'scheduled', 'scheduled_at' => CarbonImmutable::parse((string) $d['at'], $this->context->current()->timezone())->setTimezone((string) config('app.timezone')), 'updated_at' => now()]);

            return back()->with('status', 'Scheduled.');
        }
        $sent = 0;
        try {
            $this->act(function () use ($campaign, &$sent) {
                $sent = $this->sender->send($campaign);
            });
        } catch (CampaignHeld $held) { // 130: not an error — it waits for WURK's check
            return back()->with('status', $held->getMessage());
        }

        return back()->with('status', "Sending to {$sent} ".($sent === 1 ? 'customer' : 'customers').' — it goes out in the background; this page shows how far it’s got.');
    }

    /** @return array{channel: string, segment: string, branch_id?: string|null, rules?: list<array{key: string, value: string}>|null} */
    private function validateAudience(Request $request): array
    {
        /** @var array{channel: string, segment: string, branch_id?: string|null, rules?: list<array{key: string, value: string}>|null} */
        return $request->validate(['channel' => ['required', Rule::in(['email', 'sms'])], 'segment' => ['required', Rule::in(array_keys($this->segments()))],
            'branch_id' => ['nullable', 'required_if:segment,branch', 'string', 'max:26'],
            // 119.1: "Choose who", up to five rules from the filters this business has.
            'rules' => ['nullable', 'required_if:segment,custom', 'array', 'min:1', 'max:5'],
            'rules.*.key' => ['required', 'string', Rule::in(array_column(app(AudienceFilters::class)->available(), 'key'))],
            'rules.*.value' => ['required', 'max:60'],
        ], ['rules.required_if' => 'Add at least one rule for who it goes to.']);
    }

    /** @return array<string, string> built-in audiences, then those other modules offer here (e.g. top referrers) */
    private function segments(): array
    {
        return [...self::SEGMENTS, ...app(AudienceSegments::class)->available(), 'custom' => 'Customers I choose (by service, product, visits…)'];
    }

    private function find(string $id): \stdClass
    {
        return DB::connection($this->context->connectionName())->table('campaigns')->where('tenant_id', $this->context->id())->where('id', $id)->whereNull('deleted_at')->first() ?? abort(404);
    }

    private function act(\Closure $fn): void
    {
        try {
            $fn();
        } catch (CampaignHeld $e) {
            throw $e;
        } catch (\DomainException $e) {
            throw ValidationException::withMessages(['send' => $e->getMessage()]);
        }
    }
}
