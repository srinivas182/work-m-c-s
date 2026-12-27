<?php

declare(strict_types=1);

namespace Wurk\Onboarding\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Identity\Contracts\Accounts;
use Wurk\Identity\Contracts\Verification;
use Wurk\Messaging\Contracts\ProviderCredentials;
use Wurk\Onboarding\Models\Signup;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Regions\Contracts\Countries;
use Wurk\Security\Contracts\PlatformSettings;
use Wurk\Tenancy\Contracts\CurrentTenant;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;
use Wurk\Tenancy\Contracts\TenantProvisioner;
use Wurk\Tenancy\Events\TenantClaimed;
use Wurk\Website\Contracts\SiteTemplates;

/**
 * Self-service signup (PRD §5.2; Sprint 27: four steps). You (details, then the code) → Your business (name, industry,
 * web address) → Your look (design and style, when designs are on offer) → Go live (package, then the business is
 * created). The package comes last, once the owner has seen their site take shape beside the form.
 */
final class SignupController
{
    private const SESSION = 'signup.id';

    private const CLAIM = 'signup.claim'; // the demo being claimed (14.8b)

    /** What the visitor arrived with (?industry=&template=&package=&period=), kept while they sign up (27.2). */
    private const INTENT = 'signup.intent';

    /** The industry a visitor last looked at on the marketing site (Sprint 28 sets it), used when the link has none. */
    public const INDUSTRY_COOKIE = 'wurk_industry';

    public function __construct(
        private readonly Verification $verification,
        private readonly Catalog $catalog,
        private readonly TenantProvisioner $tenants,
        private readonly AuditLog $audit,
    ) {}

    /** "Make it yours" (Sprint 14.8b): signup for an agent's demo — its name and address filled in, the design step skipped. */
    public function claim(Request $request, string $token): RedirectResponse
    {
        $demo = $this->tenants->claimable($token);
        if ($demo === null) {
            return redirect('/signup')->with('status', 'That demo link has expired. You can still sign up below.');
        }
        $request->session()->forget(self::SESSION);
        $request->session()->put(self::CLAIM, $demo->tenantId());

        return redirect('/signup');
    }

    /** Country codes for the mobile number (131): southern Africa first, then the rest of Africa, then the world. */
    public const DIAL_CODES = [
        ['ZA', '+27', 'South Africa'], ['NA', '+264', 'Namibia'], ['BW', '+267', 'Botswana'], ['ZW', '+263', 'Zimbabwe'], ['ZM', '+260', 'Zambia'],
        ['MZ', '+258', 'Mozambique'], ['LS', '+266', 'Lesotho'], ['SZ', '+268', 'Eswatini'], ['MW', '+265', 'Malawi'], ['AO', '+244', 'Angola'],
        ['KE', '+254', 'Kenya'], ['TZ', '+255', 'Tanzania'], ['UG', '+256', 'Uganda'], ['RW', '+250', 'Rwanda'], ['ET', '+251', 'Ethiopia'],
        ['NG', '+234', 'Nigeria'], ['GH', '+233', 'Ghana'], ['CI', '+225', 'Côte d’Ivoire'], ['SN', '+221', 'Senegal'], ['CM', '+237', 'Cameroon'],
        ['CD', '+243', 'DR Congo'], ['EG', '+20', 'Egypt'], ['MA', '+212', 'Morocco'], ['MU', '+230', 'Mauritius'],
        ['GB', '+44', 'United Kingdom'], ['US', '+1', 'United States / Canada'], ['AU', '+61', 'Australia'], ['NZ', '+64', 'New Zealand'],
        ['IN', '+91', 'India'], ['AE', '+971', 'United Arab Emirates'], ['DE', '+49', 'Germany'], ['NL', '+31', 'Netherlands'], ['PT', '+351', 'Portugal'],
    ];

    public function show(Request $request, Countries $countries): Response
    {
        $signup = $this->current($request);
        if ($signup?->completed_at !== null) {
            $request->session()->forget(self::SESSION);
            $signup = null;
        }
        $this->rememberIntent($request);
        $intent = $this->intent($request);

        $packages = $this->catalog->onSale();
        $data = $signup->data ?? [];
        $demo = $this->claimedDemo($request, $data);
        $catalogue = $this->offersTemplates() && $demo === null ? $this->catalogue() : [];
        $category = (string) ($data['category'] ?? $this->categoryIn($catalogue, $intent['industry'] ?? null) ?? '');
        $template = (string) ($data['template'] ?? '');
        $wanted = $intent['template'] ?? '';
        if ($template === '' && $this->offeredIn($catalogue, $category, $wanted)) {
            $template = $wanted;
        }

        $meta = $this->meta($catalogue, $category);

        return Inertia::render('Onboarding::Signup', [
            'meta' => $meta,
            'step' => $signup?->currentStep() ?? 'details',
            'steps' => $catalogue !== [] ? Signup::STEPS_WITH_TEMPLATES : Signup::STEPS,
            'claim' => $demo === null ? null : ['business' => $demo->displayName(), 'site' => $request->getScheme().'://'.$demo->handle().'.'.config('wurk.domains.root')],
            'catalogue' => $catalogue,
            'data' => [
                'business_name' => $data['business_name'] ?? $demo?->displayName() ?? '',
                'first_name' => $data['first_name'] ?? '',
                'last_name' => $data['last_name'] ?? '',
                'email' => $data['email'] ?? (str_contains((string) ($data['contact'] ?? ''), '@') ? (string) $data['contact'] : ''),
                'phone' => $data['phone'] ?? '',
                'country' => $data['country'] ?? 'ZA',
                'package_id' => $data['package_id'] ?? $this->packageId($intent['package'] ?? null, $packages),
                'period' => $data['period'] ?? (($intent['period'] ?? null) === 'yearly' ? 'yearly' : 'monthly'),
                'handle' => $data['handle'] ?? ($demo === null ? '' : (string) preg_replace('/-demo-[a-z0-9]{4}$/', '', $demo->handle())),
                'category' => $category,
                'template' => $template,
                'style' => $data['style'] ?? 'minimal',
            ],
            'maskedContact' => $data['masked'] ?? null,
            'maskedPhone' => isset($data['phone']) ? ($data['masked_phone'] ?? null) : null, // 131: a second code, to the mobile
            'confirmed' => ['email' => (bool) ($data['email_ok'] ?? false), 'phone' => (bool) ($data['phone_ok'] ?? false)],
            'dialCodes' => self::DIAL_CODES,
            // 122.6: test servers say the fixed code (never in production).
            'testCode' => is_string($c = config('wurk.identity.otp.test_code')) && preg_match('/^\d{4,8}$/', $c) === 1 && ! app()->isProduction() ? $c : null,
            'packages' => $packages,
            'countries' => array_map(fn (array $c) => ['code' => $c['code'], 'name' => $c['name'], 'vat' => $c['vat_bp'] / 100], $countries->enabled()),
            'trialAvailable' => $signup === null || ! $this->trialClaimed($signup->fingerprint),
            'trialCard' => self::trialCard(), // 30.1: the next step is adding a card (nothing charged until the trial ends)
            'rootDomain' => config('wurk.domains.root'),
        ])->withViewData(['meta' => $meta]); // written into <head> on the server, so search engines and link previews see it (131)
    }

    /**
     * The page's title and description (131), for the industry the visitor came from when there is one
     * (/signup?industry=hospitality → "WURK for guest houses and lodges").
     *
     * @param  list<array<string, mixed>>  $catalogue
     * @return array{title: string, description: string}
     */
    private function meta(array $catalogue, string $category): array
    {
        $name = null;
        foreach ($catalogue as $c) {
            if (($c['key'] ?? null) === $category && is_string($c['name'] ?? null) && $c['name'] !== '') {
                $name = mb_strtolower($c['name']);
            }
        }

        return $name === null
            ? ['title' => 'Start your free trial', 'description' => 'Start your free WURK trial: your website, online bookings, payments, customers and marketing in one app. Set up in minutes, no card needed.']
            : ['title' => 'Start your free trial — WURK for '.$name,
                'description' => 'Get your '.$name.' business online with WURK: a website made for '.$name.', online bookings, payments and customers in one app. Free trial, set up in minutes, no card needed.'];
    }

    /** Whether a new trial starts with a card (Admin → Billing settings → trials, Sprint 30.1, when card payments are set up). */
    public static function trialCard(): bool
    {
        $card = (bool) (((array) app(PlatformSettings::class)->get('trials', []))['card'] ?? config('wurk.trials.card', true));

        return $card && app(ProviderCredentials::class)->active('payments.paystack') !== null;
    }

    public function details(Request $request, Countries $countries, Accounts $accounts): RedirectResponse
    {
        $data = $request->validate([
            'business_name' => ['nullable', 'string', 'min:2', 'max:120'], // asked on Your business since Sprint 27
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            // 131: both an email and a mobile number (with its country code), each confirmed with a code.
            'email' => ['required', 'string', 'max:255', 'email:rfc'],
            'phone_code' => ['required', 'string', 'regex:/^\+[1-9]\d{0,3}$/'],
            'phone' => ['required', 'string', 'max:30'],
            'country' => ['required', 'string', 'size:2'],
            // 122.6: owners sign in with a password; it's kept only as a hash until the account is made.
            'password' => ['required', 'string', ...$accounts->passwordRules()],
        ], [
            'email.email' => 'Enter a valid email address, like name@example.com.',
            'phone_code.*' => 'Choose your country code.',
        ]);
        $hash = Hash::make((string) $data['password']);
        unset($data['password']);
        if (($data['business_name'] ?? null) === null) {
            unset($data['business_name']);
        }

        if (! in_array($data['country'], array_column($countries->enabled(), 'code'), true)) {
            throw ValidationException::withMessages(['country' => 'WURK isn’t available in that country yet.']);
        }
        $email = mb_strtolower(trim((string) $data['email']));
        if (in_array((string) substr(strrchr($email, '@') ?: '', 1), (array) config('onboarding.disposable-domains', []), true)) {
            throw ValidationException::withMessages(['email' => 'Use an email address you’ll keep — temporary mailboxes can’t be used.']);
        }
        $phone = self::internationalNumber((string) $data['phone_code'], (string) $data['phone']);

        // 122.6: one WURK account per email or number — someone who already has one signs in instead of starting again.
        if (! is_string($request->session()->get(self::CLAIM))) {
            $taken = [];
            if ($this->existingAccount($accounts, $email)) {
                $taken['email'] = 'An account already exists with this email. Sign in instead, or use another email.';
            }
            if ($this->existingAccount($accounts, $phone)) {
                $taken['phone'] = 'An account already exists with this number. Sign in instead, or use another number.';
            }
            if ($taken !== []) {
                throw ValidationException::withMessages($taken);
            }
        }

        $sentEmail = $this->verification->send($email, 'signup', $request->ip(), 'email');
        $sentPhone = $this->verification->send($phone, 'signup', $request->ip(), 'phone');
        $fingerprint = $this->verification->fingerprint($email);

        // Same person, unfinished signup within 7 days: carry on with it.
        $signup = Signup::query()->where('fingerprint', $fingerprint)->whereNull('completed_at')->where('created_at', '>', now()->subDays(7))->latest()->first()
            ?? $this->current($request);
        unset($data['phone_code']);
        $merged = [...($signup->data ?? []), ...$data, 'email' => $sentEmail['value'], 'phone' => $sentPhone['value'], 'contact' => $sentEmail['value'],
            'masked' => $sentEmail['masked'], 'masked_phone' => $sentPhone['masked'], 'email_ok' => false, 'phone_ok' => false, 'password_hash' => $hash];
        if (is_string($claim = $request->session()->get(self::CLAIM))) {
            $merged['claim_tenant_id'] = $claim;
        }

        if ($signup === null || $signup->completed_at !== null) {
            $signup = Signup::query()->create(['fingerprint' => $fingerprint, 'step' => 'verify', 'data' => $merged, 'ip' => $request->ip()]);
        } else {
            $signup->update(['fingerprint' => $fingerprint, 'step' => 'verify', 'data' => $merged, 'verified_at' => null]);
        }

        $request->session()->put(self::SESSION, $signup->id);

        return back();
    }

    /** "+27" and "082 123 4567" → "+27821234567" (a leading 0 is the local trunk prefix, dropped). */
    public static function internationalNumber(string $code, string $number): string
    {
        $digits = (string) preg_replace('/\D/', '', $number);
        $code = (string) preg_replace('/\D/', '', $code);
        if ($code !== '' && str_starts_with($digits, '00'.$code)) {
            $digits = substr($digits, 2 + strlen($code));
        } elseif ($code !== '' && str_starts_with(trim($number), '+') && str_starts_with($digits, $code)) {
            $digits = substr($digits, strlen($code));
        }
        $digits = ltrim($digits, '0');
        if (preg_match('/^\d{6,14}$/', $digits) !== 1 || strlen($code.$digits) > 15) {
            throw ValidationException::withMessages(['phone' => 'Enter a valid mobile number, like 82 123 4567.']);
        }

        return '+'.$code.$digits;
    }

    public function resend(Request $request): RedirectResponse
    {
        $signup = $this->require($request, 'verify');
        $to = $request->input('to') === 'phone' && is_string($signup->data['phone'] ?? null) ? 'phone' : 'email';
        $contact = $to === 'phone' ? (string) $signup->data['phone'] : (string) ($signup->data['email'] ?? $signup->data['contact']);
        $this->verification->send($contact, 'signup', $request->ip(), $to === 'phone' ? 'phone_code' : 'code');

        return back()->with('status', $to === 'phone' ? 'We sent a new code to your mobile.' : 'We sent a new code to your email.');
    }

    public function verify(Request $request): RedirectResponse
    {
        $signup = $this->require($request, 'verify');
        $d = $signup->data;
        $wrong = 'That code isn’t right or has expired. Check it, or ask for a new one.';

        if (! is_string($d['phone'] ?? null)) { // a sign-up started before 131: one code, to the one contact
            $code = (string) $request->validate(['code' => ['required', 'string', 'max:12']])['code'];
            if (! $this->verification->confirm((string) $d['contact'], $code, 'signup')) {
                throw ValidationException::withMessages(['code' => $wrong]);
            }
        } else {
            $codes = $request->validate(['code' => ['nullable', 'string', 'max:12'], 'phone_code' => ['nullable', 'string', 'max:12']]);
            $errors = [];
            // A code already accepted isn't asked for again (each code works once).
            foreach (['email' => 'code', 'phone' => 'phone_code'] as $contact => $field) {
                if (($d[$contact.'_ok'] ?? false) === true) {
                    continue;
                }
                $code = (string) ($codes[$field] ?? '');
                if ($code !== '' && $this->verification->confirm((string) $d[$contact], $code, 'signup')) {
                    $d[$contact.'_ok'] = true;
                } else {
                    $errors[$field] = $code === '' ? ($contact === 'email' ? 'Enter the code we emailed you.' : 'Enter the code we sent to your mobile.') : $wrong;
                }
            }
            $signup->update(['data' => $d]);
            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }
        }

        // Resume: what was chosen earlier is kept, and they carry on where they stopped.
        $signup->update(['verified_at' => now(), 'step' => $this->resumeAt($signup->data)]);

        return back();
    }

    /** Your business: its name, what kind of business it is (chooses the designs) and its web address. */
    public function business(Request $request): RedirectResponse
    {
        $signup = $this->require($request, 'business');
        $needsIndustry = $this->needsDesign($signup->data);
        $d = $request->validate([
            'business_name' => ['required', 'string', 'min:2', 'max:120'],
            'category' => $needsIndustry ? ['required', 'string', 'max:60'] : ['nullable', 'string', 'max:60'],
            'handle' => ['required', 'string', 'max:40'],
        ]);
        $category = $needsIndustry ? (string) $d['category'] : null;
        if ($category !== null && $this->categoryIn($this->catalogue(), $category) === null) {
            throw ValidationException::withMessages(['category' => 'Choose one of the kinds of business shown.']);
        }

        $handle = strtolower(trim((string) $d['handle']));
        $demo = isset($signup->data['claim_tenant_id']) ? app(TenantDirectory::class)->find((string) $signup->data['claim_tenant_id']) : null;
        if ($handle !== $demo?->handle() && ($problem = $this->tenants->handleProblem($handle)) !== null) { // a claimed demo may keep its own address
            throw ValidationException::withMessages(['handle' => $problem]);
        }

        $data = [...$signup->data, 'business_name' => trim((string) $d['business_name']), 'handle' => $handle];
        if ($category !== null) {
            $keep = $this->offeredIn($this->catalogue(), $category, (string) ($data['template'] ?? '')); // a design of another industry goes
            $data = [...$data, 'category' => $category, ...($keep ? [] : ['template' => null])];
        }
        $signup->update(['step' => $this->needsDesign($data) ? 'template' : 'plan', 'data' => $data]);

        return back();
    }

    /** Your look: one of the industry's designs, in one of its four styles (20.1; Dark from Sprint 43, accepted here from 107). */
    public function template(Request $request): RedirectResponse
    {
        $signup = $this->require($request, 'template');
        $d = $request->validate(['template' => ['required', 'string'], 'style' => ['nullable', 'in:luxury,minimal,bold,dark']]);
        $key = (string) $d['template'];
        if (! ($this->templates()?->offers((string) ($signup->data['category'] ?? ''), $key) ?? false)) {
            throw ValidationException::withMessages(['template' => 'Choose one of the designs shown.']);
        }
        $signup->update(['step' => 'plan', 'data' => [...$signup->data, 'template' => $key, 'style' => $d['style'] ?? 'minimal']]);

        return back();
    }

    public function checkHandle(Request $request): JsonResponse
    {
        $problem = $this->tenants->handleProblem((string) $request->query('handle', ''));

        return new JsonResponse(['available' => $problem === null, 'problem' => $problem]);
    }

    public function back(Request $request, string $step): RedirectResponse
    {
        $signup = $this->require($request, 'business', 'template', 'plan');
        $allowed = $this->needsDesign($signup->data) ? ['business', 'template'] : ['business'];
        if (in_array($step, $allowed, true)) {
            $signup->update(['step' => $step]);
        }

        return back();
    }

    /** Go live: the package and how often to pay, then the business is created. */
    public function complete(Request $request, Accounts $accounts): RedirectResponse
    {
        $signup = $this->require($request, 'plan');
        $choice = $request->validate([
            'package_id' => ['required', 'string', 'in:'.implode(',', array_column($this->catalog->onSale(), 'id'))],
            'period' => ['required', 'in:monthly,yearly'],
        ]);
        $signup->update(['data' => [...$signup->data, ...$choice]]);
        $d = $signup->data;

        // One free trial per verified email or number; otherwise the business starts unpaid
        // and the owner pays for the first period straight away (Billing).
        $trial = ! $this->trialClaimed($signup->fingerprint);

        $result = DB::transaction(function () use ($signup, $d, $accounts, $trial): array {
            $locked = Signup::query()->whereKey($signup->id)->lockForUpdate()->firstOrFail();
            if ($locked->completed_at !== null) {
                return ['handle' => (string) $locked->data['handle'], 'identity' => (string) $locked->data['identity_id']];
            }

            $claiming = isset($d['claim_tenant_id']);
            try {
                $tenant = $claiming
                    ? $this->tenants->claim((string) $d['claim_tenant_id'], (string) $d['business_name'], (string) $d['handle']) // the demo becomes theirs
                    : $this->tenants->provision((string) $d['business_name'], (string) $d['handle'], (string) $d['country']);
            } catch (\DomainException $e) {
                throw ValidationException::withMessages(['signup' => $e->getMessage()]);
            }
            $identityId = $accounts->forVerifiedContact((string) $d['contact'], (string) $d['first_name'], (string) $d['last_name']);
            if (is_string($d['phone'] ?? null) && ($d['phone_ok'] ?? false) === true && ! $accounts->addVerifiedPhone($identityId, (string) $d['phone'])) {
                throw ValidationException::withMessages(['signup' => 'Another WURK account now uses this mobile number. Go back and use a different number.']);
            }
            $accounts->makeOwner($identityId, $tenant->tenantId(), trim($d['first_name'].' '.$d['last_name']));
            if (is_string($d['password_hash'] ?? null)) {
                $accounts->setPassword($identityId, (string) $d['password_hash']); // already a hash: stored as it is
            }
            $subscription = $this->catalog->subscribe($tenant->tenantId(), (string) $d['package_id'], (string) $d['period'], allowTrial: $trial);
            if ($claiming) {
                event(new TenantClaimed($tenant->tenantId(), $identityId)); // now theirs: the agent's access ends, the agent is credited
            }

            if ($subscription['status'] === 'trial') {
                // The latest business that used it (122.5: a repeat trial is possible when HQ allows it).
                DB::table('trial_claims')->updateOrInsert(['fingerprint' => $locked->fingerprint], ['tenant_id' => $tenant->tenantId(), 'claimed_at' => now()]);
            }
            $locked->update(['completed_at' => now(), 'tenant_id' => $tenant->tenantId(), 'data' => [...$locked->data, 'identity_id' => $identityId]]);
            $this->audit->record('signup.completed', 'tenant', $tenant->tenantId(), ['package_id' => $d['package_id'], 'period' => $d['period'], 'status' => $subscription['status']], ['platform' => true, 'actor_id' => $identityId]);

            return ['handle' => $tenant->handle(), 'identity' => $identityId, 'tenant' => $tenant];
        });

        $request->session()->forget([self::SESSION, self::CLAIM, self::INTENT]);

        // The chosen template becomes the website. Outside the signup transaction, and never
        // fatal: if it fails the business still exists and gets the starter layout instead.
        // Sprint 97: and it goes live straight away — the design's own wording, published. The design's example services
        // are added switched off, so no example price is shown until the owner has checked it.
        if (! empty($d['template']) && empty($d['claim_tenant_id']) && isset($result['tenant']) && ($templates = $this->templates()) !== null) {
            try {
                app(TenantContext::class)->run($result['tenant'], function () use ($templates, $d): void {
                    $templates->apply((string) $d['template'], isset($d['style']) ? (string) $d['style'] : null, servicesOn: false);
                    $templates->publishAll('Live at sign-up');
                });
            } catch (\Throwable $e) {
                report($e);
            }
        }

        // Sprint 97: "You're live" — the website, the back office, and the first things to check.
        return $accounts->signIn($request, $result['identity'], '/signup/done/'.$result['handle']);
    }

    /** Sprint 97: the page after "Create my business" — only for the person who just signed this business up. */
    public function done(Request $request, string $handle, TenantDirectory $tenants): Response
    {
        $tenant = $tenants->findByHandle($handle);
        $signup = $tenant === null ? null : Signup::query()->where('tenant_id', $tenant->tenantId())->whereNotNull('completed_at')->latest('completed_at')->first();
        abort_if($tenant === null || $signup === null || ($signup->data['identity_id'] ?? null) !== (string) $request->user()?->getAuthIdentifier(), 404);
        $sub = $this->catalog->subscriptionOf($tenant->tenantId());
        $site = $request->getScheme().'://'.$tenant->handle().'.'.config('wurk.domains.root');
        $office = '/'.$tenant->handle();

        return Inertia::render('Onboarding::Done', [
            'business' => $tenant->displayName(),
            'site' => $site,
            'shortcut' => $site.'/admin',
            'backOffice' => $office.'?welcome=1',
            'designed' => ! empty($signup->data['template']) && empty($signup->data['claim_tenant_id']),
            // 122.5: the design they chose, shown in a browser frame (their live site can't be framed).
            'preview' => ! empty($signup->data['template']) && empty($signup->data['claim_tenant_id'])
                ? '/templates/'.rawurlencode((string) $signup->data['template']).'/preview?embed=1&style='.rawurlencode((string) ($signup->data['style'] ?? '')).'&name='.rawurlencode($tenant->displayName())
                : null,
            'trialEnds' => ($sub['status'] ?? '') === 'trial' ? $sub['trial_ends_at'] : null,
            'payFirst' => ($sub['status'] ?? '') !== 'trial' ? $office.'/settings/billing' : null,
            'steps' => [
                ['title' => 'Check your services and prices', 'text' => 'We added your design’s usual services, switched off. Set your own prices and switch each one on — then customers can book.', 'href' => $office.'/bookings/settings'],
                ['title' => 'Add your logo and colours', 'text' => 'Your logo, colours and fonts appear on every page.', 'href' => $office.'/website/branding'],
                ['title' => 'Make the words yours', 'text' => 'Your website uses your design’s wording. Change anything that isn’t quite you — or ask WURK to rewrite it.', 'href' => $office.'/website/pages'],
                ['title' => 'Add your own photos', 'text' => 'Real photos of your place and work win customers’ trust.', 'href' => $office.'/website/photos'],
            ],
        ]);
    }

    private function current(Request $request): ?Signup
    {
        $id = $request->session()->get(self::SESSION);

        return is_string($id) ? Signup::query()->find($id) : null;
    }

    /**
     * Where a sign-up carries on after the code: Your business until its name and address (and industry, when designs
     * are on offer) are in, then Your look until a design is chosen, then Go live.
     *
     * @param  array<string, mixed>  $data
     */
    private function resumeAt(array $data): string
    {
        $needsDesign = $this->needsDesign($data);
        if (empty($data['business_name']) || empty($data['handle']) || ($needsDesign && empty($data['category']))) {
            return 'business';
        }

        return $needsDesign && empty($data['template']) ? 'template' : 'plan';
    }

    /**
     * Designs are chosen when any are on offer, except for a claimed demo (it already has its site).
     *
     * @param  array<string, mixed>  $data
     */
    private function needsDesign(array $data): bool
    {
        return $this->offersTemplates() && empty($data['claim_tenant_id']);
    }

    private function templates(): ?SiteTemplates
    {
        return app()->bound(SiteTemplates::class) ? app(SiteTemplates::class) : null;
    }

    /** @return list<array{key: string, name: string, description: string|null, icon: string, templates: list<array{key: string, name: string, description: string|null, colour: string|null, image: string|null}>}> */
    private function catalogue(): array
    {
        return $this->templates()?->catalogue() ?? [];
    }

    private function offersTemplates(): bool
    {
        return $this->catalogue() !== [];
    }

    /** @param  list<array{key: string, templates: list<array{key: string}>}>  $catalogue */
    private function categoryIn(array $catalogue, mixed $key): ?string
    {
        return is_string($key) && in_array($key, array_column($catalogue, 'key'), true) ? $key : null;
    }

    /** @param  list<array{key: string, templates: list<array{key: string}>}>  $catalogue */
    private function offeredIn(array $catalogue, string $category, string $template): bool
    {
        foreach ($catalogue as $c) {
            if ($c['key'] === $category) {
                return in_array($template, array_column($c['templates'], 'key'), true);
            }
        }

        return false;
    }

    /** Keeps what the visitor arrived with for the rest of their sign-up; anything that isn't a plain short value is ignored. */
    private function rememberIntent(Request $request): void
    {
        $intent = [];
        foreach (['industry', 'template', 'package', 'period'] as $key) {
            $value = $request->query($key);
            if (is_string($value) && preg_match('/^[a-z0-9-]{1,60}$/', $value) === 1) {
                $intent[$key] = $value;
            }
        }
        if ($intent !== []) {
            $request->session()->put(self::INTENT, [...$this->intent($request), ...$intent]);
        }
    }

    /** @return array{industry?: string, template?: string, package?: string, period?: string} */
    private function intent(Request $request): array
    {
        /** @var array{industry?: string, template?: string, package?: string, period?: string} $intent */
        $intent = (array) $request->session()->get(self::INTENT, []);
        $cookie = $request->cookie(self::INDUSTRY_COOKIE);
        if (! isset($intent['industry']) && is_string($cookie) && preg_match('/^[a-z0-9-]{1,60}$/', $cookie) === 1) {
            $intent['industry'] = $cookie;
        }

        return $intent;
    }

    private function require(Request $request, string ...$steps): Signup
    {
        $signup = $this->current($request);
        $verifiedOk = $signup !== null && ($signup->verified_at !== null || $steps === ['verify']);
        if ($signup === null || ! $signup->isOpen() || ! in_array($signup->currentStep(), $steps, true) || ! $verifiedOk) {
            throw ValidationException::withMessages(['signup' => 'Your signup expired. Please start again.']);
        }

        return $signup;
    }

    private function existingAccount(Accounts $accounts, string $contact): bool
    {
        try {
            return $accounts->identityFor($contact) !== null;
        } catch (ValidationException) {
            return false; // not an email or number: the verification step says so
        }
    }

    private function trialClaimed(string $fingerprint): bool
    {
        // 122.5: HQ can let the same person try again (test servers: Admin → Invoice settings → Free trials).
        if (! (bool) (((array) app(PlatformSettings::class)->get('trials', []))['one_per_person'] ?? true)) {
            return false;
        }

        return DB::table('trial_claims')->where('fingerprint', $fingerprint)->exists();
    }

    /** @param  list<array{id: string, key: string}>  $packages */
    private function packageId(?string $key, array $packages): string
    {
        foreach ($packages as $p) {
            if ($p['key'] === $key) {
                return $p['id'];
            }
        }

        return $packages[0]['id'] ?? '';
    }

    /** @param array<string, mixed> $data */
    private function claimedDemo(Request $request, array $data): ?CurrentTenant
    {
        $id = $data['claim_tenant_id'] ?? $request->session()->get(self::CLAIM);
        $demo = is_string($id) ? app(TenantDirectory::class)->find($id) : null;

        return $demo !== null && $demo->isDemo() && $demo->isActive() ? $demo : null;
    }
}
