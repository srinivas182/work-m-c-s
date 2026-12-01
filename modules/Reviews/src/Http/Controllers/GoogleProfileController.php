<?php

declare(strict_types=1);

namespace Wurk\Reviews\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Platform\Contracts\BusinessFacts;
use Wurk\Reviews\Google\GoogleBusiness;
use Wurk\Reviews\Google\GoogleError;
use Wurk\Reviews\Google\GoogleProfiles;
use Wurk\Reviews\Models\GoogleProfile;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * Customers → Google profile (Sprint 31): connect the owner's Google account, choose or create the listing, verify
 * it, see what differs from the website and put the website's version on Google, and how many people called or asked
 * for directions. The business travels in an encrypted, expiring `state` matched to the owner's session.
 */
final readonly class GoogleProfileController
{
    public function __construct(private GoogleBusiness $google, private GoogleProfiles $profiles, private TenantContext $context, private AuditLog $audit) {}

    public function show(Request $request): Response
    {
        $p = $this->profiles->profile();
        $props = ['available' => $this->google->available(), 'connected' => $p !== null && $p->access_token !== null, 'account' => $p?->account_label,
            'listing' => null, 'listings' => [], 'compare' => [], 'insights' => null, 'verification' => $p?->verification, 'error' => null,
            'categories' => [], 'facts' => null, 'verifyOptions' => null, 'awaitingCode' => false];
        if ($p === null || $p->access_token === null) {
            return Inertia::render('Reviews::Google', $props);
        }

        try {
            if ($p->location === null) {
                // Choose a listing, or create one from the website.
                foreach ($this->google->accounts($p) as $account) {
                    foreach ($this->google->locations($p, $account['name']) as $l) {
                        $props['listings'][] = ['account' => $account['name'], 'name' => (string) $l['name'], 'title' => (string) ($l['title'] ?? ''),
                            'address' => implode(', ', (array) ($l['storefrontAddress']['addressLines'] ?? []))];
                    }
                }
                $f = app(BusinessFacts::class)->collect();
                $props['facts'] = ['name' => $f['name'] ?: $this->context->current()->displayName(), 'phone' => $f['contact']['phone'] ?: $f['contact']['whatsapp'], 'address' => $f['contact']['address']];
                $search = trim((string) $request->query('category', ''));
                if ($search !== '') {
                    $props['categories'] = $this->google->categories($p, mb_substr($search, 0, 60));
                }
            } else {
                $location = $this->google->location($p, $p->location);
                $this->profiles->rememberReviewLink($location);
                $verified = $this->google->verified($p, $p->location);
                if ($verified && $p->verification !== 'verified') {
                    $p->update(['verification' => 'verified']);
                }
                $props['verification'] = $p->verification;
                $props['listing'] = ['title' => (string) ($location['title'] ?? ''), 'maps' => $location['metadata']['mapsUri'] ?? null, 'review_link' => $location['metadata']['newReviewUri'] ?? null];
                $props['compare'] = $this->profiles->compare($location);
                $props['insights'] = $verified ? $this->google->insights($p) : null;
                if (! $verified && $request->boolean('verify')) {
                    $props['verifyOptions'] = $this->google->verificationOptions($p, $p->location);
                }
                $props['awaitingCode'] = $request->session()->has('google_verification');
            }
        } catch (GoogleError $e) {
            $props['error'] = $e->getMessage();
        }

        return Inertia::render('Reviews::Google', $props);
    }

    public function connect(Request $request): RedirectResponse
    {
        abort_unless($this->google->available(), 404);
        $nonce = Str::random(40);
        $request->session()->put('google_business_oauth', $nonce);
        $state = Crypt::encryptString((string) json_encode(['tenant' => $this->context->id(), 'nonce' => $nonce, 'exp' => now()->addMinutes(10)->getTimestamp()]));

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => $this->google->credentials()['client_id'], 'redirect_uri' => route('reviews.google.callback'), 'response_type' => 'code',
            'state' => $state, 'scope' => GoogleBusiness::SCOPE, 'access_type' => 'offline', 'prompt' => 'consent', 'include_granted_scopes' => 'true',
        ]));
    }

    public function callback(Request $request, TenantDirectory $tenants): RedirectResponse
    {
        try {
            $state = (array) json_decode(Crypt::decryptString((string) $request->query('state')), true);
        } catch (\Throwable) {
            abort(403, 'This connection link isn’t valid. Please try connecting again.');
        }
        $expected = $request->session()->pull('google_business_oauth');
        if (! is_string($expected) || ! hash_equals($expected, (string) ($state['nonce'] ?? '')) || (int) ($state['exp'] ?? 0) < now()->getTimestamp()) {
            abort(403, 'This connection link has expired or wasn’t started here. Please try connecting again.');
        }
        $tenant = $tenants->find((string) ($state['tenant'] ?? '')) ?? abort(404);
        $back = '/'.$tenant->handle().'/google';
        if ($request->query('error') !== null || ! is_string($request->query('code'))) {
            return redirect($back)->with('status', 'Google wasn’t connected.');
        }
        $c = $this->google->credentials();
        $token = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', ['grant_type' => 'authorization_code', 'code' => $request->query('code'),
            'redirect_uri' => route('reviews.google.callback'), 'client_id' => $c['client_id'], 'client_secret' => $c['client_secret']]);
        if (! $token->successful() || ! is_string($token->json('access_token'))) {
            return redirect($back)->with('warning', 'Google couldn’t be connected. Please try again.');
        }
        if (! str_contains((string) $token->json('scope', GoogleBusiness::SCOPE), 'business.manage')) {
            return redirect($back)->with('warning', 'Tick “See, edit, create and delete your Google business listings” on Google’s screen, so WURK can look after it.');
        }
        $payload = (array) json_decode((string) base64_decode(strtr(explode('.', (string) $token->json('id_token'))[1] ?? '', '-_', '+/')), true);

        app(TenantContext::class)->run($tenant, function () use ($token, $payload): void {
            GoogleProfile::query()->updateOrCreate(['tenant_id' => app(TenantContext::class)->id()], [
                'access_token' => (string) $token->json('access_token'), 'refresh_token' => (string) $token->json('refresh_token'),
                'expires_at' => now()->addSeconds((int) $token->json('expires_in', 3600)), 'account_label' => isset($payload['email']) ? mb_substr((string) $payload['email'], 0, 190) : null,
            ]);
            $this->audit->record('reviews.google_connected', 'google_profile', app(TenantContext::class)->id(), []);
        });

        return redirect($back)->with('status', 'Google is connected. Choose your listing, or create one.');
    }

    /** The owner's listing to look after. */
    public function choose(Request $request): RedirectResponse
    {
        $d = $request->validate(['account' => ['required', 'string', 'regex:#^accounts/[0-9A-Za-z_-]+$#'], 'location' => ['required', 'string', 'regex:#^locations/[0-9A-Za-z_-]+$#'], 'title' => ['nullable', 'string', 'max:190']]);
        $p = $this->profiles->profile() ?? abort(404);
        $p->update(['account' => $d['account'], 'location' => $d['location'], 'title' => $d['title'] ?? null]);
        $this->syncSoon($p);

        return back()->with('status', 'Done. WURK now looks after this listing and brings its reviews in.');
    }

    /** A new listing from what the website says (Google shows it once it's verified). */
    public function create(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'category' => ['required', 'string', 'regex:#^categories/[0-9A-Za-z_:.-]+$#'],
            'address' => ['nullable', 'string', 'max:200'], 'city' => ['required_with:address', 'nullable', 'string', 'max:80'], 'postcode' => ['nullable', 'regex:/^\d{4}$/'],
            'service_area' => ['required_without:address', 'nullable', 'string', 'max:120'],
        ], ['category.*' => 'Choose what kind of business it is.', 'service_area.required_without' => 'Add your address, or the area you serve if customers don’t come to you.']);
        $p = $this->profiles->profile() ?? abort(404);
        $f = app(BusinessFacts::class)->collect();
        $phone = $f['contact']['phone'] ?: $f['contact']['whatsapp'];
        $title = mb_substr($f['name'] ?: $this->context->current()->displayName(), 0, 100);
        $listing = array_filter([
            'title' => $title,
            'languageCode' => 'en',
            'categories' => ['primaryCategory' => ['name' => $d['category']]],
            'websiteUri' => $this->profiles->websiteUrl(),
            'phoneNumbers' => $phone === '' ? null : ['primaryPhone' => GoogleProfiles::e164($phone)],
            'storefrontAddress' => ($d['address'] ?? '') === '' ? null : ['regionCode' => 'ZA', 'languageCode' => 'en', 'addressLines' => [$d['address']], 'locality' => $d['city'], 'postalCode' => $d['postcode'] ?? null],
            'serviceArea' => ($d['service_area'] ?? '') === '' ? null : ['businessType' => 'CUSTOMER_LOCATION_ONLY', 'places' => ['placeInfos' => [['placeName' => $d['service_area']]]], 'regionCode' => 'ZA'],
            'regularHours' => $f['hours'] === null ? null : ['periods' => GoogleProfiles::periods($f['hours'])],
            'profile' => $f['description'] === '' ? null : ['description' => mb_substr($f['description'], 0, 750)],
        ]);
        try {
            $account = $this->google->accounts($p)[0]['name'] ?? throw new GoogleError('Your Google account has no business account yet. Open business.google.com once, then try again.', 0);
            $created = $this->google->create($p, $account, $listing);
        } catch (GoogleError $e) {
            throw ValidationException::withMessages(['category' => $e->getMessage()]);
        }
        $p->update(['account' => $account, 'location' => (string) ($created['name'] ?? ''), 'title' => $title, 'verification' => 'unverified']);
        $this->audit->record('reviews.google_created', 'google_profile', $p->tenant_id, ['location' => $created['name'] ?? null]);

        return back()->with('status', 'Your listing is created. Verify it below so Google shows it.');
    }

    public function verify(Request $request): RedirectResponse
    {
        $d = $request->validate(['method' => ['required', 'in:SMS,PHONE_CALL,EMAIL,ADDRESS'], 'phone' => ['nullable', 'string', 'max:30'], 'email' => ['nullable', 'email', 'max:190']]);
        $p = $this->listed();
        $detail = match ($d['method']) {
            'SMS', 'PHONE_CALL' => ['phoneNumber' => (string) ($d['phone'] ?? '')],
            'EMAIL' => ['emailAddress' => (string) ($d['email'] ?? '')],
            default => [],
        };
        try {
            $name = $this->google->verify($p, (string) $p->location, $d['method'], $detail);
        } catch (GoogleError $e) {
            throw ValidationException::withMessages(['method' => $e->getMessage()]);
        }
        $p->update(['verification' => 'pending']);
        $request->session()->put('google_verification', $name);

        return back()->with('status', $d['method'] === 'ADDRESS'
            ? 'Google is posting a card with a code to your address. It takes about 2 weeks; enter the code here when it comes.'
            : 'Google has sent a code. Enter it below.');
    }

    public function complete(Request $request): RedirectResponse
    {
        $pin = (string) $request->validate(['pin' => ['required', 'string', 'regex:/^[0-9A-Za-z]{4,10}$/']], ['pin.*' => 'Enter the code exactly as Google sent it.'])['pin'];
        $p = $this->listed();
        $verification = (string) $request->session()->get('google_verification', '');
        if ($verification === '') {
            throw ValidationException::withMessages(['pin' => 'Ask Google for a code first.']);
        }
        try {
            $this->google->completeVerification($p, $verification, $pin);
        } catch (GoogleError $e) {
            throw ValidationException::withMessages(['pin' => $e->getMessage()]);
        }
        $request->session()->forget('google_verification');
        $p->update(['verification' => 'verified']);
        $this->audit->record('reviews.google_verified', 'google_profile', $p->tenant_id, []);

        return back()->with('status', 'Verified. Your business shows on Google Search and Maps (changes can take a day).');
    }

    /** Puts the website's version of the chosen fields on Google. */
    public function push(Request $request): RedirectResponse
    {
        $keys = (array) $request->validate(['fields' => ['required', 'array', 'min:1'], 'fields.*' => ['in:'.implode(',', GoogleProfiles::PUSHABLE)]])['fields'];
        $p = $this->listed();
        try {
            $sent = $this->profiles->push($p, array_values(array_map('strval', $keys)), (string) $request->user()?->getAuthIdentifier());
        } catch (GoogleError $e) {
            return back()->with('warning', $e->getMessage());
        }

        return back()->with('status', $sent === [] ? 'Nothing to update.' : 'Sent to Google. Most changes show within a few minutes; some are checked by Google first.');
    }

    public function syncNow(): RedirectResponse
    {
        $p = $this->listed();
        try {
            $new = $this->profiles->syncReviews($p);
        } catch (GoogleError $e) {
            return back()->with('warning', $e->getMessage());
        }

        return back()->with('status', $new === 0 ? 'Your Google reviews are up to date.' : ($new === 1 ? '1 new Google review.' : "{$new} new Google reviews."));
    }

    public function disconnect(): RedirectResponse
    {
        $p = $this->profiles->profile();
        if ($p !== null) {
            $this->google->revoke($p);
            $p->delete();
            $this->audit->record('reviews.google_disconnected', 'google_profile', $this->context->id(), []);
        }

        return back()->with('status', 'Google is disconnected. Your Google reviews stay in WURK; new ones won’t come in.');
    }

    private function listed(): GoogleProfile
    {
        $p = $this->profiles->profile();
        abort_if($p === null || $p->location === null, 404);

        return $p;
    }

    private function syncSoon(GoogleProfile $p): void
    {
        try {
            $this->profiles->syncReviews($p);
        } catch (GoogleError) {
            // the hourly run tries again
        }
    }
}
