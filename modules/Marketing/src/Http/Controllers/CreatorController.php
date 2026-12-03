<?php

declare(strict_types=1);

namespace Wurk\Marketing\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Identity\Contracts\Accounts;
use Wurk\Identity\Contracts\Verification;
use Wurk\Marketing\Models\Influencer;
use Wurk\Marketing\Models\InfluencerPlan;
use Wurk\Marketing\Models\InfluencerRequest;
use Wurk\Marketing\Support\Directories;
use Wurk\Marketing\Support\InfluencerProfile;
use Wurk\Marketing\Support\Influencers;

/**
 * The influencer's back office at my.wurkafrica.com/creator (Sprint 69): sign in with the phone or email HQ entered,
 * complete the profile, answer businesses' requests, see the businesses they work with (what they earn at each is in
 * My WURK, the same as every partner), and ask for a bigger plan — plans are only offered here, never in public.
 */
final readonly class CreatorController
{
    public function __construct(private Influencers $influencers) {}

    public function show(Request $request): Response
    {
        $me = Auth::id();
        if ($me === null) {
            return Inertia::render('Marketing::Creator/SignIn', ['sent' => $request->session()->get('creator.masked')]);
        }
        $i = $this->influencers->forIdentity((string) $me);
        if ($i === null) {
            return Inertia::render('Marketing::Creator/NotFound');
        }
        $plan = $this->influencers->plan($i);
        $requests = InfluencerRequest::query()->where('influencer_id', $i->id)->whereIn('status', ['sent', 'accepted'])->latest()->get();

        return Inertia::render('Marketing::Creator/Home', [
            'profile' => InfluencerProfile::forForm($i),
            'plan' => ['key' => $plan->key, 'name' => $plan->name, 'businesses' => $plan->businesses, 'samples' => $plan->samples],
            'working' => $this->influencers->working($i),
            'requests' => $requests->map(fn (InfluencerRequest $r) => ['id' => $r->id, 'business' => $r->business_name, 'message' => $r->message, 'status' => $r->status,
                'rate_bp' => $r->rate_bp, 'new_customer_cents' => $r->new_customer_cents, 'at' => $r->created_at->toIso8601String()])->all(),
            'plans' => InfluencerPlan::query()->where('active', true)->orderBy('display_order')->get()->map(fn (InfluencerPlan $p) => ['key' => $p->key, 'name' => $p->name,
                'monthly_cents' => $p->monthly_cents, 'businesses' => $p->businesses, 'samples' => $p->samples, 'verified' => $p->verified, 'featured' => $p->featured])->all(),
            'niches' => Influencer::NICHES, 'platforms' => Influencer::PLATFORMS,
            'directoryOn' => app(Directories::class)->influencersOn(),
            'publicUrl' => 'https://'.config('wurk.domains.root').'/influencers/'.$i->slug,
        ]);
    }

    /** A code to the phone or email HQ entered — sent only when it belongs to an influencer; the answer never says which. */
    public function code(Request $request, Verification $verification): RedirectResponse
    {
        $contact = trim((string) $request->validate(['contact' => ['required', 'string', 'max:120']], ['contact.required' => 'Enter your phone number or email.'])['contact']);
        $masked = str_contains($contact, '@') ? mb_substr($contact, 0, 2).'…'.mb_strstr($contact, '@') : '…'.mb_substr((string) preg_replace('/\D/', '', $contact), -3);
        if (self::matching($contact) !== null) {
            $masked = $verification->send($contact, 'creator', $request->ip())['masked'];
        }
        $request->session()->put('creator.contact', $contact);
        $request->session()->put('creator.masked', $masked);

        return back()->with('status', 'If WURK set up an influencer profile for you, we sent a code to '.$masked.'.');
    }

    public function verify(Request $request, Verification $verification, Accounts $accounts): RedirectResponse
    {
        $code = (string) $request->validate(['code' => ['required', 'string', 'max:10']])['code'];
        $contact = (string) $request->session()->get('creator.contact', '');
        $i = $contact === '' ? null : self::matching($contact);
        if ($i === null || ! $verification->confirm($contact, trim($code), 'creator')) {
            throw ValidationException::withMessages(['code' => 'That code isn’t right, or it has expired. Ask for a new one.']);
        }
        [$first, $last] = array_pad(explode(' ', $i->name, 2), 2, '');
        $identity = $i->identity_id ?? $accounts->forVerifiedContact($contact, $first, $last); // their WURK ID: existing, or new now that they've proved the number
        $i->update(['identity_id' => $identity]);
        $request->session()->forget(['creator.contact', 'creator.masked']);

        return $accounts->signIn($request, $identity, '/creator');
    }

    public function update(Request $request): RedirectResponse
    {
        $i = $this->mine();
        $i->update(InfluencerProfile::validated($request, $i, $this->influencers->plan($i)->samples));
        if ($i->status === 'live' && $i->missing() !== []) {
            $i->update(['status' => 'draft']); // something required was removed: HQ checks it again
        }

        return back()->with('status', $i->missing() === [] && $i->status === 'draft' ? 'Saved. Your profile is complete — WURK will check it and put it live.' : 'Saved.');
    }

    public function photo(Request $request): RedirectResponse
    {
        $request->validate(['photo' => ['required', 'image', 'max:4096']]);
        InfluencerProfile::savePhoto($this->mine(), $request->file('photo'));

        return back()->with('status', 'Photo saved.');
    }

    public function accept(string $request): RedirectResponse
    {
        $i = $this->mine();
        $this->influencers->accept(InfluencerRequest::query()->findOrFail($request), $i, (string) Auth::id());

        return back()->with('status', 'Accepted. Your link for them is in My WURK — share it and earn from every sale it brings.');
    }

    public function decline(string $request): RedirectResponse
    {
        $this->influencers->decline(InfluencerRequest::query()->findOrFail($request), $this->mine());

        return back()->with('status', 'Declined.');
    }

    public function end(string $request): RedirectResponse
    {
        $r = InfluencerRequest::query()->where('influencer_id', $this->mine()->id)->findOrFail($request);
        $this->influencers->end($r);

        return back()->with('status', 'Ended. You keep what you’ve earned with them.');
    }

    /** Ask for a plan: WURK sends the invoice and switches it on when paid. */
    public function plan(Request $request): RedirectResponse
    {
        $key = (string) $request->validate(['plan' => ['required', Rule::exists('influencer_plans', 'key')->where('active', true)]])['plan'];
        $i = $this->mine();
        if ($key === 'free') {
            $i->update(['plan_requested' => null]);

            return back()->with('status', 'You’re on Free.');
        }
        $i->update(['plan_requested' => $key]);
        app(\Wurk\Audit\Contracts\AuditLog::class)->record('influencers.plan_requested', 'influencer', $i->id, ['plan' => $key], ['platform' => true]);

        return back()->with('status', 'Thanks — WURK will send you the invoice. Your new plan starts as soon as it’s paid.');
    }

    private function mine(): Influencer
    {
        return $this->influencers->forIdentity((string) Auth::id()) ?? abort(404);
    }

    private static function matching(string $contact): ?Influencer
    {
        $digits = fn (?string $p) => $p === null ? '' : substr((string) preg_replace('/\D/', '', $p), -9);
        $email = mb_strtolower($contact);

        return Influencer::query()->where('sample', false)->get()->first(fn (Influencer $i) => (str_contains($contact, '@') && $i->email === $email)
            || (! str_contains($contact, '@') && strlen($digits($contact)) === 9 && $digits($i->phone) === $digits($contact)));
    }
}
