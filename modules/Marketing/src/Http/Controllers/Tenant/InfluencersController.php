<?php

declare(strict_types=1);

namespace Wurk\Marketing\Http\Controllers\Tenant;

use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Marketing\Models\Collaboration;
use Wurk\Marketing\Models\Influencer;
use Wurk\Marketing\Models\InfluencerRequest;
use Wurk\Marketing\Models\Listing;
use Wurk\Marketing\Support\CreatorCollaborations;
use Wurk\Marketing\Support\Directories;
use Wurk\Marketing\Support\InfluencerProfile;
use Wurk\Marketing\Support\Influencers;
use Wurk\Payments\Contracts\PlatformPayments;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Contracts\SiteAudience;

/**
 * Marketing → Influencers (Sprint 69, Grow and Pro): find local creators WURK has approved, ask them to promote the
 * business with what they'll earn per sale, see who said yes. Once they accept they're one of the business's partners,
 * managed with every other partner.
 */
final readonly class InfluencersController
{
    public function __construct(private TenantContext $context, private Influencers $influencers) {}

    public function index(Request $request): Response
    {
        abort_unless(app(Directories::class)->influencersOn(), 404);
        $town = (string) Listing::query()->where('tenant_id', $this->context->id())->value('city'); // their own town first
        $city = $request->has('city') ? mb_substr(trim((string) $request->query('city')), 0, 80) : $town;
        $niche = in_array($request->query('niche'), Influencer::NICHES, true) ? (string) $request->query('niche') : null;
        $requests = InfluencerRequest::query()->where('tenant_id', $this->context->id())->latest()->get();
        $asked = $requests->whereIn('status', ['sent', 'accepted'])->pluck('status', 'influencer_id');
        $found = Influencer::query()->where('status', 'live')->get()
            ->filter(fn (Influencer $i) => $city === '' || mb_stripos((string) $i->city, $city) !== false || mb_stripos((string) $i->suburb, $city) !== false)
            ->filter(fn (Influencer $i) => $niche === null || in_array($niche, $i->niches ?? [], true))
            ->sortBy(fn (Influencer $i) => [$i->sample ? 1 : 0, -$i->followers()])->take(60)->values();
        $names = Influencer::query()->whereIn('id', $requests->pluck('influencer_id'))->pluck('name', 'id');

        return Inertia::render('Marketing::Tenant/Influencers', [
            'city' => $city, 'niche' => $niche, 'niches' => Influencer::NICHES,
            'influencers' => $found->map(fn (Influencer $i) => [...InfluencerProfile::forPublic($i), 'id' => $i->id, 'asked' => $asked[$i->id] ?? null])->all(),
            'requests' => $requests->map(fn (InfluencerRequest $r) => ['id' => $r->id, 'influencer' => $names[$r->influencer_id] ?? 'Removed', 'status' => $r->status,
                'rate_bp' => $r->rate_bp, 'new_customer_cents' => $r->new_customer_cents, 'at' => $r->created_at->toIso8601String()])->all(),
            'partnersUrl' => route('tenant.referrals'),
            // 77: paid collaborations, and how this business can pay for one
            'collaborations' => $this->collaborations($names),
            'payMethods' => array_map(fn (string $p) => ['key' => $p, 'name' => app(PlatformPayments::class)->name($p)], app(PlatformPayments::class)->available()),
            'feePercent' => CreatorCollaborations::feeBp() / 100,
        ]);
    }

    /**
     * @param  Collection<string, string>  $names
     * @return list<array<string, mixed>>
     */
    private function collaborations($names): array
    {
        $all = Collaboration::query()->where('tenant_id', $this->context->id())->latest()->limit(50)->get();
        $names = $names->union(Influencer::query()->whereIn('id', $all->pluck('influencer_id'))->pluck('name', 'id'));
        $audience = app()->bound(SiteAudience::class) ? app(SiteAudience::class) : null;

        $collabs = app(CreatorCollaborations::class);

        return array_values($all->map(function (Collaboration $c) use ($names, $audience, $collabs): array {
            $from = $c->funded_at ? CarbonImmutable::instance($c->funded_at) : null;

            return ['id' => $c->id, 'creator' => $names[$c->influencer_id] ?? 'Removed', 'title' => $c->title, 'deliverables' => $c->deliverables,
                'due_on' => $c->due_on->toDateString(), 'price_cents' => $c->price_cents, 'counter_cents' => $c->counter_cents, 'counter_note' => $c->counter_note,
                'status' => $c->status, 'delivery' => $c->delivery ?? [], 'delivery_note' => $c->delivery_note, 'changes_asked' => $c->changes_asked,
                // the link they share: visitors and bookings from it are counted on the business's website (76)
                'link' => $collabs->link($c),
                'results' => $from === null || $audience === null ? null : $audience->fromSource(ucfirst(strtolower($c->source())), $from, CarbonImmutable::now()),
                'approve_by' => $c->delivered_at?->copy()->addDays(CreatorCollaborations::APPROVE_WITHIN_DAYS)->toDateString()];
        })->all());
    }

    public function ask(Request $request, string $influencer): RedirectResponse
    {
        abort_unless(app(Directories::class)->influencersOn(), 404);
        $i = Influencer::query()->findOrFail($influencer);
        $d = $request->validate(['message' => ['required', 'string', 'min:10', 'max:1000'], 'percent' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'new_customer' => ['nullable', 'numeric', 'min:0', 'max:10000']]);
        if ($i->sample) {
            return back()->with('status', 'That’s a sample profile, so nobody will answer — real influencers appear here as WURK approves them.');
        }
        $this->influencers->request($this->context->id(), $i, $d['message'], isset($d['percent']) ? (int) round((float) $d['percent'] * 100) : null,
            isset($d['new_customer']) ? (int) round((float) $d['new_customer'] * 100) : null);

        return back()->with('status', "Sent. {$i->name} sees your request in their WURK and answers there — we’ll show it here.");
    }

    public function withdraw(string $request): RedirectResponse
    {
        $r = InfluencerRequest::query()->where('tenant_id', $this->context->id())->findOrFail($request);
        if ($r->status === 'accepted') {
            $this->influencers->end($r);

            return back()->with('status', 'Ended. They stop earning from new sales; what they’ve earned stays theirs.');
        }
        abort_unless($r->status === 'sent', 404);
        $r->update(['status' => 'withdrawn', 'answered_at' => now()]);

        return back()->with('status', 'Request withdrawn.');
    }

    /** Suggest someone who isn't listed: WURK checks them and adds them. */
    public function nominate(Request $request): RedirectResponse
    {
        $d = $request->validate(['name' => ['required', 'string', 'max:120'], 'contact' => ['required', 'string', 'max:190'],
            'links' => ['nullable', 'string', 'max:600'], 'note' => ['nullable', 'string', 'max:600']]);
        DB::table('influencer_nominations')->insert(['id' => (string) Str::ulid(), 'tenant_id' => $this->context->id(), 'name' => $d['name'], 'contact' => $d['contact'],
            'links' => $d['links'] ?? null, 'note' => $d['note'] ?? null, 'status' => 'new', 'created_at' => now(), 'updated_at' => now()]);

        return back()->with('status', 'Thanks — WURK will check their profile and invite them. Once approved they show here.');
    }
}
