<?php

declare(strict_types=1);

namespace Wurk\Marketing\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Marketing\Models\Collaboration;
use Wurk\Marketing\Models\Influencer;
use Wurk\Marketing\Models\InfluencerPayment;
use Wurk\Marketing\Models\InfluencerPlan;
use Wurk\Marketing\Models\InfluencerRequest;
use Wurk\Marketing\Support\CreatorCollaborations;
use Wurk\Marketing\Support\Directories;
use Wurk\Marketing\Support\InfluencerProfile;
use Wurk\Marketing\Support\Influencers;
use Wurk\Marketing\Support\SampleInfluencers;
use Wurk\Security\Contracts\PlatformSettings;

/**
 * Admin → Influencers (Sprint 69): the directory's switch, every influencer (create their account, complete or check
 * their profile, approve, pause), their plans (never public), requests between businesses and influencers, and the
 * businesses' suggestions of influencers to add.
 */
final class InfluencersController
{
    public function __construct(private readonly Influencers $influencers, private readonly Directories $directories) {}

    public function index(Request $request): Response
    {
        $status = in_array($request->query('status'), ['draft', 'live', 'paused'], true) ? (string) $request->query('status') : null;
        $rows = Influencer::query()->when($status, fn ($q) => $q->where('status', $status))->orderByRaw("status = 'draft' desc")->orderBy('name')->limit(500)->get();
        $working = InfluencerRequest::query()->where('status', 'accepted')->selectRaw('influencer_id, count(*) as n')->groupBy('influencer_id')->pluck('n', 'influencer_id');

        return Inertia::render('Marketing::Admin/Influencers', [
            'on' => $this->directories->influencersOn(),
            'status' => $status,
            'counts' => ['draft' => Influencer::query()->where('status', 'draft')->count(), 'ready' => Influencer::query()->where('status', 'draft')->get()->filter(fn ($i) => $i->missing() === [])->count(),
                'live' => Influencer::query()->where('status', 'live')->count(), 'paused' => Influencer::query()->where('status', 'paused')->count(),
                'samples' => Influencer::query()->where('sample', true)->count()],
            'influencers' => $rows->map(fn (Influencer $i) => ['id' => $i->id, 'name' => $i->name, 'city' => $i->city, 'status' => $i->status, 'plan' => $i->plan,
                'plan_requested' => $i->plan_requested, 'completeness' => $i->completeness(), 'followers' => $i->followers(), 'businesses' => (int) ($working[$i->id] ?? 0),
                'sample' => $i->sample, 'linked' => $i->identity_id !== null])->all(),
            'requests' => InfluencerRequest::query()->latest()->limit(20)->get()->map(fn (InfluencerRequest $r) => ['business' => $r->business_name,
                'influencer' => Influencer::query()->whereKey($r->influencer_id)->value('name'), 'status' => $r->status, 'at' => $r->created_at->toIso8601String()])->all(),
            'nominations' => \DB::table('influencer_nominations')->where('status', 'new')->latest()->limit(50)->get()->map(fn ($n) => (array) $n)->all(),
            // 77: paid collaborations — what WURK owes creators, problems to settle, the latest, and WURK's fee
            'collabFeePercent' => CreatorCollaborations::feeBp() / 100,
            'collaborations' => $this->collaborations(),
            'myUrl' => 'https://'.config('wurk.domains.my').'/creator',
        ]);
    }

    /** @return list<array<string, mixed>> owed and disputed first, then the latest */
    private function collaborations(): array
    {
        $rows = Collaboration::query()->whereIn('status', ['approved', 'disputed'])->oldest('approved_at')->limit(100)->get()
            ->concat(Collaboration::query()->whereNotIn('status', ['approved', 'disputed'])->latest()->limit(30)->get());
        $names = Influencer::query()->whereIn('id', $rows->pluck('influencer_id'))->get(['id', 'name', 'payout'])->keyBy('id');

        return array_values($rows->map(fn (Collaboration $c) => ['id' => $c->id, 'business' => $c->business_name, 'creator' => $names[$c->influencer_id]->name ?? 'Removed',
            'creator_id' => $c->influencer_id, 'title' => $c->title, 'status' => $c->status, 'price_cents' => $c->price_cents, 'fee_cents' => $c->feeCents(), 'payout_cents' => $c->payoutCents(),
            'has_bank' => ! empty($names[$c->influencer_id]->payout ?? null), 'problem' => $c->problem, 'delivery' => $c->delivery ?? [], 'reference' => $c->reference,
            'approved_at' => $c->approved_at?->toIso8601String(), 'paid_out_at' => $c->paid_out_at?->toIso8601String(), 'payout_reference' => $c->payout_reference])->all());
    }

    /** Sprint 77: WURK's fee on paid collaborations (new ones; agreed ones keep theirs). */
    public function collabFee(Request $request, AuditLog $audit): RedirectResponse
    {
        $percent = (float) $request->validate(['percent' => ['required', 'numeric', 'min:0', 'max:50']])['percent'];
        app(PlatformSettings::class)->set('creators.collab_fee_bp', (int) round($percent * 100), (string) $request->user()?->getAuthIdentifier());
        $audit->record('collaborations.fee_set', 'setting', 'creators.collab_fee_bp', ['percent' => $percent], ['platform' => true]);

        return back()->with('status', "WURK’s fee on new collaborations is now {$percent}%.");
    }

    /** Sprint 77: HQ paid the creator by bank transfer (the creator's bank details are on their profile). */
    public function collabPaidOut(Request $request, string $collaboration, CreatorCollaborations $collabs): RedirectResponse
    {
        $ref = (string) $request->validate(['reference' => ['required', 'string', 'max:120']])['reference'];
        $collabs->paidOut(Collaboration::query()->findOrFail($collaboration), strip_tags($ref), (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', 'Marked paid. The creator has been told.');
    }

    /** Sprint 77: a problem settled — pay the creator, or refund the business (refund it in the payment provider's dashboard). */
    public function collabSettle(Request $request, string $collaboration, CreatorCollaborations $collabs): RedirectResponse
    {
        $outcome = (string) $request->validate(['outcome' => ['required', 'in:pay,refund']])['outcome'];
        $collabs->settle(Collaboration::query()->findOrFail($collaboration), $outcome, (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', $outcome === 'pay' ? 'Settled: the creator will be paid (it’s in “Owed to creators”).' : 'Settled: refund the business in the payment provider’s dashboard, using the payment reference.');
    }

    public function switch(Request $request, AuditLog $audit): RedirectResponse
    {
        $on = (bool) $request->validate(['on' => ['required', 'boolean']])['on'];
        $this->directories->set('influencers', $on, (string) $request->user()?->getAuthIdentifier());
        $audit->record($on ? 'directory.opened' : 'directory.closed', 'directory', 'influencers', [], ['platform' => true]);

        return back()->with('status', $on ? 'The influencer directory is open: approved influencers show on the website, and Grow and Pro businesses can find them.' : 'The influencer directory is closed. Nothing is deleted.');
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $request->validate(['name' => ['required', 'string', 'max:120'], 'phone' => ['nullable', 'string', 'max:30', 'required_without:email'], 'email' => ['nullable', 'email', 'max:190']]);
        $i = $this->influencers->create($d['name'], $d['phone'] ?? null, $d['email'] ?? null, (string) $request->user()?->getAuthIdentifier());

        return redirect('/influencers/'.$i->id)->with('status', "{$i->name}’s account is ready. They sign in at ".config('wurk.domains.my').'/creator with this phone or email to complete their profile — or complete it here.');
    }

    public function edit(Influencer $influencer): Response
    {
        return Inertia::render('Marketing::Admin/InfluencerForm', ['influencer' => InfluencerProfile::forForm($influencer),
            'plans' => InfluencerPlan::query()->orderBy('display_order')->get(['key', 'name', 'monthly_cents', 'businesses'])->all(),
            'niches' => Influencer::NICHES, 'platforms' => Influencer::PLATFORMS, 'businesses' => $this->influencers->working($influencer),
            'payments' => InfluencerPayment::query()->where('influencer_id', $influencer->id)->latest()->limit(24)->get()
                ->map(fn ($p) => ['reference' => $p->reference, 'plan' => $p->plan, 'months' => $p->months, 'amount_cents' => $p->amount_cents, 'status' => $p->status,
                    'at' => ($p->paid_at ?? $p->created_at)->toIso8601String(), 'until' => $p->plan_until?->toIso8601String()])->all()]);
    }

    public function update(Request $request, Influencer $influencer): RedirectResponse
    {
        $influencer->update(InfluencerProfile::validated($request, $influencer, 0)); // HQ isn't limited by the plan
        if ($request->hasFile('photo_file')) {
            $request->validate(['photo_file' => ['image', 'max:4096']]);
            InfluencerProfile::savePhoto($influencer, $request->file('photo_file'));
        }

        return back()->with('status', 'Saved.');
    }

    public function photo(Request $request, Influencer $influencer): RedirectResponse
    {
        $request->validate(['photo' => ['required', 'image', 'max:4096']]);
        InfluencerProfile::savePhoto($influencer, $request->file('photo'));

        return back()->with('status', 'Photo saved.');
    }

    public function status(Request $request, Influencer $influencer): RedirectResponse
    {
        $d = $request->validate(['status' => ['required', Rule::in(['live', 'paused', 'draft'])], 'verified' => ['sometimes', 'boolean']]);
        if (array_key_exists('verified', $d)) {
            $influencer->update(['verified' => (bool) $d['verified']]);
        }
        $this->influencers->setStatus($influencer, $d['status'], (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', match ($d['status']) {
            'live' => $this->directories->influencersOn() ? 'Approved — they show in the influencer directory.' : 'Approved — they’ll show as soon as you open the influencer directory.',
            'paused' => 'Paused — hidden from the directory; their partnerships carry on.',
            default => 'Back to draft.',
        });
    }

    /** HQ records an influencer's plan (after they pay): until when it runs. */
    public function plan(Request $request, Influencer $influencer, AuditLog $audit): RedirectResponse
    {
        $d = $request->validate(['plan' => ['required', Rule::exists('influencer_plans', 'key')], 'months' => ['required', 'integer', 'min:1', 'max:24']]);
        $influencer->update(['plan' => $d['plan'], 'plan_until' => $d['plan'] === 'free' ? null : now()->addMonths((int) $d['months']), 'plan_requested' => null]);
        $audit->record('influencers.plan', 'influencer', $influencer->id, ['plan' => $d['plan'], 'months' => $d['months']], ['platform' => true]);

        return back()->with('status', 'Plan saved.');
    }

    public function destroy(Influencer $influencer, AuditLog $audit): RedirectResponse
    {
        foreach (InfluencerRequest::query()->where('influencer_id', $influencer->id)->where('status', 'accepted')->get() as $r) {
            $this->influencers->end($r);
        }
        InfluencerRequest::query()->where('influencer_id', $influencer->id)->where('status', 'sent')->update(['status' => 'withdrawn']);
        $audit->record('influencers.removed', 'influencer', $influencer->id, ['name' => $influencer->name], ['platform' => true]);
        $influencer->delete();

        return redirect('/influencers')->with('status', 'Removed.');
    }

    public function plans(): Response
    {
        return Inertia::render('Marketing::Admin/InfluencerPlans', ['plans' => InfluencerPlan::query()->orderBy('display_order')->get()->all()]);
    }

    public function savePlan(Request $request, string $key, AuditLog $audit): RedirectResponse
    {
        $plan = InfluencerPlan::query()->findOrFail($key);
        $d = $request->validate(['name' => ['required', 'string', 'max:60'], 'monthly_cents' => ['required', 'integer', 'min:0', 'max:100000000'],
            'businesses' => ['required', 'integer', 'min:0', 'max:10000'], 'samples' => ['required', 'integer', 'min:0', 'max:1000'],
            'verified' => ['boolean'], 'featured' => ['boolean'], 'can_apply' => ['boolean'], 'team' => ['boolean'], 'active' => ['boolean']]);
        if ($key === 'free') { // Free is always offered and always free: it's where unpaid plans fall back to
            $d = [...$d, 'monthly_cents' => 0, 'active' => true];
        }
        $plan->update($d);
        $audit->record('influencers.plan_changed', 'influencer_plan', $key, $d, ['platform' => true]);

        return back()->with('status', "{$plan->name} saved.");
    }

    /** A business suggested someone: add them as a draft (HQ then creates their account), or decline. */
    public function nomination(Request $request, string $nomination): RedirectResponse
    {
        $n = \DB::table('influencer_nominations')->where('id', $nomination)->first() ?? abort(404);
        $add = (bool) $request->validate(['add' => ['required', 'boolean']])['add'];
        \DB::table('influencer_nominations')->where('id', $nomination)->update(['status' => $add ? 'added' : 'declined', 'updated_at' => now()]);
        if (! $add) {
            return back()->with('status', 'Declined.');
        }
        $contact = (string) $n->contact;
        $i = $this->influencers->create((string) $n->name, str_contains($contact, '@') ? null : $contact, str_contains($contact, '@') ? $contact : null, (string) $request->user()?->getAuthIdentifier());

        return redirect('/influencers/'.$i->id)->with('status', 'Added as a draft. Check their profile and approve it when it’s complete.');
    }

    public function samples(SampleInfluencers $samples): RedirectResponse
    {
        return back()->with('status', 'Added '.$samples->add().' sample influencers.');
    }

    public function removeSamples(SampleInfluencers $samples): RedirectResponse
    {
        return back()->with('status', 'Removed '.$samples->remove().' sample influencers.');
    }
}
