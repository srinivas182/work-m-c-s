<?php

declare(strict_types=1);

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\FakeOtpChannel;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Audit\Models\PlatformAuditEvent;
use Wurk\Credits\Contracts\CreditWallet;
use Wurk\Identity\Models\Identity;
use Wurk\Onboarding\Models\Signup;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Models\TenantSubscription;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Models\Tenant;
use Wurk\Website\Models\Page;
use Wurk\Website\Models\Site;
use Wurk\Website\Models\SiteCategory;
use Wurk\Website\Models\SiteTemplate;
use Wurk\Website\Support\Templates;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

beforeEach(function () {
    $this->useFakeOtpChannel();
    $this->createShards(1);
    $this->package = app(PackageCatalog::class)->create([
        'key' => 'starter', 'name' => 'Starter', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 29900, 'yearly_price_cents' => 299000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 3,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 100, 'referral_max_levels' => 7,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'bookings', 'chatbot', 'loyalty', 'reviews', 'money', 'shifts', 'customer-portal', 'reports'],
    ], null);
});

/** Walks the sign-up to Go live (Sprint 27): You (details, code) → Your business. */
function signUpTo(object $test, string $contact = 'thandi@glow.co.za', string $handle = 'glow-salon'): void
{
    $app = fn (string $path) => 'http://'.config('wurk.domains.app').$path;
    $test->post($app('/signup/details'), ['first_name' => 'Thandi', 'last_name' => 'Mokoena', 'email' => $contact, 'phone_code' => '+27', 'phone' => signupPhone($contact), 'country' => 'ZA', 'password' => 'sunny days in durban'])->assertSessionHasNoErrors();
    $test->post($app('/signup/verify'), signupCodes($contact))->assertSessionHasNoErrors();
    $test->post($app('/signup/business'), ['business_name' => 'Glow Salon', 'handle' => $handle])->assertSessionHasNoErrors();
}

/** Go live: the package and period, then the business is created. */
function goLive(object $test, string $period = 'monthly'): TestResponse
{
    return $test->post('http://'.config('wurk.domains.app').'/signup/complete', ['package_id' => $test->package->id, 'period' => $period]);
}

it('takes a new owner from signup to a working back office on a free trial', function () {
    $this->get($this->app('/signup?package=starter&period=yearly'))
        ->assertInertia(fn (Assert $p) => $p->component('Onboarding::Signup')->where('step', 'details')->where('data.package_id', $this->package->id)->where('data.period', 'yearly'));

    signUpTo($this);
    $this->get($this->app('/signup'))->assertInertia(fn (Assert $p) => $p->where('step', 'plan')->where('steps', Signup::STEPS)->where('data.period', 'yearly'));
    goLive($this)->assertRedirect('/signup/done/glow-salon');

    $tenant = Tenant::query()->where('handle', 'glow-salon')->firstOrFail();
    $owner = Identity::query()->where('email', 'thandi@glow.co.za')->firstOrFail();
    $this->assertAuthenticatedAs($owner);
    expect($owner->email_verified_at)->not->toBeNull()
        ->and(TenantSubscription::query()->find($tenant->id)->only(['status', 'billing_period']))->toBe(['status' => 'trial', 'billing_period' => 'monthly'])
        ->and(app(TenantContext::class)->run($tenant, fn () => Gate::forUser($owner)->allows('team.manage')))->toBeTrue()
        ->and(app(TenantContext::class)->run($tenant, fn () => app(CreditWallet::class)->balance()['balance_milli']))->toBe(100000)
        ->and(PlatformAuditEvent::query()->where('action', 'signup.completed')->exists())->toBeTrue();

    $this->get($this->app('/glow-salon'))->assertOk();
});

it('sends the code to a brand-new address, and refuses a wrong code', function () {
    $this->post($this->app('/signup/details'), ['business_name' => 'Glow Salon', 'first_name' => 'T', 'last_name' => 'M', 'email' => 't@glow.co.za', 'phone_code' => '+27', 'phone' => '082 123 4567', 'country' => 'ZA', 'password' => 'sunny days in durban']);
    expect(FakeOtpChannel::$codes)->toHaveKey('+27821234567');

    $this->post($this->app('/signup/verify'), ['code' => '000000'])->assertSessionHasErrors('code');
    $this->post($this->app('/signup/business'), ['business_name' => 'Glow Salon', 'handle' => 'glow-salon'])->assertSessionHasErrors('signup');
});

it('refuses temporary mailboxes and taken or reserved web addresses', function () {
    $this->post($this->app('/signup/details'), ['business_name' => 'Xola Store', 'first_name' => 'A', 'last_name' => 'B', 'email' => 'someone@mailinator.com', 'phone_code' => '+27', 'phone' => signupPhone('someone@mailinator.com'), 'country' => 'ZA', 'password' => 'sunny days in durban'])->assertSessionHasErrors('email');
    expect(FakeOtpChannel::$sent)->toBe(0);

    $this->createTenant('taken-name');
    $this->post($this->app('/signup/details'), ['first_name' => 'A', 'last_name' => 'B', 'email' => 'a@b.co.za', 'phone_code' => '+27', 'phone' => signupPhone('a@b.co.za'), 'country' => 'ZA', 'password' => 'sunny days in durban']);
    $this->post($this->app('/signup/verify'), signupCodes('a@b.co.za'));
    $this->post($this->app('/signup/business'), ['business_name' => 'Xola Store', 'handle' => 'taken-name'])->assertSessionHasErrors('handle');
    $this->post($this->app('/signup/business'), ['business_name' => 'Xola Store', 'handle' => 'admin'])->assertSessionHasErrors('handle');
    $this->post($this->app('/signup/business'), ['business_name' => '', 'handle' => 'xola-store'])->assertSessionHasErrors('business_name');
    $this->getJson($this->app('/signup/check-handle?handle=taken-name'))->assertJson(['available' => false]);
});

it('tells someone who already has a WURK account to sign in instead of starting a second sign-up', function () {
    signUpTo($this);
    goLive($this);
    $this->post($this->app('/sign-out'));
    $this->travel(2)->minutes();

    $this->post($this->app('/signup/details'), ['first_name' => 'Thandi', 'last_name' => 'Mokoena', 'email' => 'THANDI@glow.co.za', 'phone_code' => '+27', 'phone' => signupPhone('THANDI@glow.co.za'), 'country' => 'ZA', 'password' => 'sunny days in durban'])
        ->assertSessionHasErrors(['email' => 'An account already exists with this email. Sign in instead, or use another email.']);
    expect(Tenant::query()->count())->toBe(1);
});

it('signs the new owner in with the password they chose', function () {
    signUpTo($this);
    goLive($this);
    $this->post($this->app('/sign-out'));

    $this->post($this->app('/sign-in/password'), ['identifier' => 'thandi@glow.co.za', 'password' => 'sunny days in durban'])->assertRedirect();
    $this->assertAuthenticated();
    expect(Signup::query()->sole()->data)->not->toHaveKey('password') // only ever a hash
        ->and(Signup::query()->sole()->data['password_hash'])->not->toBe('sunny days in durban');
});

it('asks for a password that is long enough', function () {
    $this->post($this->app('/signup/details'), ['first_name' => 'T', 'last_name' => 'M', 'email' => 'new@glow.co.za', 'phone_code' => '+27', 'phone' => signupPhone('new@glow.co.za'), 'country' => 'ZA', 'password' => 'short'])->assertSessionHasErrors('password');
});

it('never creates two businesses when finish is pressed twice', function () {
    signUpTo($this);
    $signup = Signup::query()->firstOrFail();
    goLive($this);

    $this->withSession(['signup.id' => $signup->id])->post($this->app('/signup/complete'), ['package_id' => $this->package->id, 'period' => 'monthly'])->assertSessionHasErrors('signup');
    expect(Tenant::query()->where('handle', 'glow-salon')->count())->toBe(1)
        ->and(DB::table('trial_claims')->count())->toBe(1);
});

it('resumes an unfinished signup on another device after verifying again', function () {
    $this->post($this->app('/signup/details'), ['first_name' => 'Thandi', 'last_name' => 'Mokoena', 'email' => 'thandi@glow.co.za', 'phone_code' => '+27', 'phone' => signupPhone('thandi@glow.co.za'), 'country' => 'ZA', 'password' => 'sunny days in durban']);
    $this->post($this->app('/signup/verify'), signupCodes('thandi@glow.co.za'));
    $this->post($this->app('/signup/business'), ['business_name' => 'Glow Salon', 'handle' => 'glow-salon']);

    $this->flushSession();
    $this->travel(2)->minutes();
    $this->post($this->app('/signup/details'), ['first_name' => 'Thandi', 'last_name' => 'Mokoena', 'email' => 'thandi@glow.co.za', 'phone_code' => '+27', 'phone' => signupPhone('thandi@glow.co.za'), 'country' => 'ZA', 'password' => 'sunny days in durban']);
    $this->post($this->app('/signup/verify'), signupCodes('thandi@glow.co.za'));

    $this->get($this->app('/signup'))->assertInertia(fn (Assert $p) => $p->where('step', 'plan')->where('data.handle', 'glow-salon')->where('data.business_name', 'Glow Salon'));
    expect(Signup::query()->count())->toBe(1);
});

it('expires signups after 7 days', function () {
    $this->post($this->app('/signup/details'), ['first_name' => 'T', 'last_name' => 'M', 'email' => 'thandi@glow.co.za', 'phone_code' => '+27', 'phone' => signupPhone('thandi@glow.co.za'), 'country' => 'ZA', 'password' => 'sunny days in durban']);
    $codes = signupCodes('thandi@glow.co.za');
    $this->travel(8)->days();
    $this->post($this->app('/signup/verify'), $codes)->assertSessionHasErrors('signup');
});

it('limits signups per person, with only a high backstop per shared IP address', function () {
    // South African mobile networks put many customers behind one IP address.
    $request = Request::create('/signup', 'GET', server: ['REMOTE_ADDR' => '41.0.0.7']);
    $request->setLaravelSession($session = app('session')->driver());
    $session->setId(str_repeat('a', 40));

    $limits = collect(RateLimiter::limiter('signup')($request))->map(fn ($l) => [$l->key, $l->maxAttempts, $l->decaySeconds])->all();
    expect($limits)->toBe([['signup:session:'.str_repeat('a', 40), 30, 60], ['signup:ip:41.0.0.7', 300, 60]]);

    $start = collect(RateLimiter::limiter('signup-start')($request))->map(fn ($l) => [$l->key, $l->maxAttempts, $l->decaySeconds])->all();
    expect($start)->toBe([['signup-start:session:'.str_repeat('a', 40), 5, 3600], ['signup-start:ip:41.0.0.7', 60, 3600]]);
});

it('explains a rate limit on the same screen instead of showing a raw 429', function () {
    $handler = app(ExceptionHandler::class);
    $screen = Request::create('/signup/business', 'POST', server: ['HTTP_X_INERTIA' => 'true', 'HTTP_REFERER' => $this->app('/signup')]);
    $screen->setLaravelSession(app('session')->driver());
    app()->instance('request', $screen);

    $response = $handler->render($screen, new ThrottleRequestsException);
    expect($response->getStatusCode())->toBe(302)
        ->and($response->getSession()?->get('warning') ?? session('warning'))->toContain('wait a minute');

    $json = Request::create('/signup/check-handle', 'GET', server: ['HTTP_ACCEPT' => 'application/json']);
    expect($handler->render($json, new ThrottleRequestsException)->getStatusCode())->toBe(429);
});

/** Publishes one salon template so signup offers the category and design steps. */
function publishSalonTemplate(): void
{
    test()->artisan('website:seed-categories');
    $templates = app(Templates::class);
    $template = $templates->create(SiteCategory::query()->where('key', 'salon-beauty')->firstOrFail(), 'salon-hair', 'Hair & braids salon', 'Bold and warm', null, null);
    $text = fn (string $heading) => ['schema' => 1, 'blocks' => [['id' => 'b1', 'type' => 'Text', 'version' => 1, 'props' => ['heading' => $heading]]]];
    $templates->saveDraft($template, [
        'pages' => [
            ['key' => 'home', 'title' => 'Home', 'slug' => 'home', 'is_home' => true, 'content' => $text('Braids that last')],
            ['key' => 'prices', 'title' => 'Prices', 'slug' => 'prices', 'is_home' => false, 'content' => $text('Our prices')],
        ],
        'menus' => ['header' => [['label' => 'Prices', 'type' => 'page', 'page' => 'prices']], 'footer' => []],
        'branding' => ['primary' => '#9D174D', 'font_pairing' => 'classic', 'corners' => 'soft'],
    ], 1);
    $templates->publish($template->fresh(), null, null);
}

it('lets a new owner choose an industry and design, and builds their website from it', function () {
    publishSalonTemplate();
    $app = fn (string $p) => $this->app($p);
    $this->post($app('/signup/details'), ['first_name' => 'Thandi', 'last_name' => 'Mokoena', 'email' => 'thandi@glow.co.za', 'phone_code' => '+27', 'phone' => signupPhone('thandi@glow.co.za'), 'country' => 'ZA', 'password' => 'sunny days in durban']);
    $this->post($app('/signup/verify'), signupCodes('thandi@glow.co.za'));

    $this->get($app('/signup'))->assertInertia(fn (Assert $p) => $p->where('step', 'business')->where('steps', Signup::STEPS_WITH_TEMPLATES)
        ->where('catalogue.0.key', 'salon-beauty')->where('catalogue.0.templates.0.colour', '#9D174D')); // 27.3: each design's colour
    $this->post($app('/signup/business'), ['business_name' => 'Glow Salon', 'handle' => 'glow-salon'])->assertSessionHasErrors('category'); // designs on offer: the industry is asked
    $this->post($app('/signup/business'), ['business_name' => 'Glow Salon', 'handle' => 'glow-salon', 'category' => 'health'])->assertSessionHasErrors('category'); // not offered: no design yet
    $this->post($app('/signup/business'), ['business_name' => 'Glow Salon', 'handle' => 'glow-salon', 'category' => 'salon-beauty'])->assertSessionHasNoErrors();
    $this->post($app('/signup/template'), ['template' => 'someone-elses'])->assertSessionHasErrors('template');
    $this->post($app('/signup/template'), ['template' => 'salon-hair', 'style' => 'gaudy'])->assertSessionHasErrors('style');
    $this->post($app('/signup/template'), ['template' => 'salon-hair', 'style' => 'dark'])->assertSessionHasNoErrors(); // Sprint 107: Dark carries on too
    $this->post($app('/signup/back/template'))->assertSessionHasNoErrors();
    $this->post($app('/signup/template'), ['template' => 'salon-hair', 'style' => 'luxury'])->assertSessionHasNoErrors(); // 20.1: one of its three styles
    $this->get($app('/signup'))->assertInertia(fn (Assert $p) => $p->where('step', 'plan')->where('data.style', 'luxury'));

    $this->post($app('/signup/back/business'))->assertSessionHasNoErrors(); // back to change the name; the design is kept
    $this->post($app('/signup/business'), ['business_name' => 'Glow Hair Studio', 'handle' => 'glow-salon', 'category' => 'salon-beauty']);
    $this->get($app('/signup'))->assertInertia(fn (Assert $p) => $p->where('step', 'template')->where('data.template', 'salon-hair'));
    $this->post($app('/signup/template'), ['template' => 'salon-hair', 'style' => 'luxury']);
    $this->post($app('/signup/complete'), ['package_id' => 'not-a-package', 'period' => 'monthly'])->assertSessionHasErrors('package_id');
    goLive($this)->assertRedirect('/signup/done/glow-salon');

    $tenant = Tenant::query()->where('handle', 'glow-salon')->firstOrFail();
    app(TenantContext::class)->run($tenant, function () {
        expect(Site::query()->firstOrFail()->only(['category_key', 'template_key']))->toBe(['category_key' => 'salon-beauty', 'template_key' => 'salon-hair'])
            ->and(Site::query()->firstOrFail()->branding)->toMatchArray(['style' => 'luxury', 'font_pairing' => 'elegant', 'corners' => 'square', 'primary' => '#9D174D'])
            ->and(Page::query()->orderBy('position')->pluck('slug')->all())->toBe(['home', 'prices'])
            // Sprint 97: live at sign-up — every page published, without the owner pressing Publish.
            ->and(Page::query()->whereNull('published_version_id')->count())->toBe(0);
    });

    // Sprint 97: "You're live" — only for the person who signed this business up.
    $this->get($app('/signup/done/glow-salon'))->assertInertia(fn (Assert $p) => $p->component('Onboarding::Done')
        ->where('business', 'Glow Hair Studio')->where('designed', true)->where('payFirst', null)
        ->where('site', fn ($site) => str_ends_with($site, '://glow-salon.'.config('wurk.domains.root')))
        ->where('shortcut', fn ($s) => str_ends_with($s, 'glow-salon.'.config('wurk.domains.root').'/admin'))
        ->where('backOffice', '/glow-salon?welcome=1')->where('trialEnds', fn ($d) => $d !== null)
        ->where('steps.0.href', '/glow-salon/bookings/settings'));
    $this->get($app('/signup/done/no-such-business'))->assertNotFound();
    auth()->logout();
    $this->get($app('/signup/done/glow-salon'))->assertRedirect(); // signed out: sign in first
});

it('never blocks signup when the chosen template disappears before finishing', function () {
    publishSalonTemplate();
    $app = fn (string $p) => $this->app($p);
    $this->post($app('/signup/details'), ['first_name' => 'Thandi', 'last_name' => 'Mokoena', 'email' => 'thandi@glow.co.za', 'phone_code' => '+27', 'phone' => signupPhone('thandi@glow.co.za'), 'country' => 'ZA', 'password' => 'sunny days in durban']);
    $this->post($app('/signup/verify'), signupCodes('thandi@glow.co.za'));
    $this->post($app('/signup/business'), ['business_name' => 'Glow Salon', 'handle' => 'glow-salon', 'category' => 'salon-beauty']);
    $this->post($app('/signup/template'), ['template' => 'salon-hair']);

    app(Templates::class)->retire(SiteTemplate::query()->where('key', 'salon-hair')->firstOrFail(), null);
    goLive($this)->assertRedirect('/signup/done/glow-salon'); // the business exists; the starter layout is used

    expect(Tenant::query()->where('handle', 'glow-salon')->exists())->toBeTrue();
});

it('previews published templates publicly, never drafts', function () {
    publishSalonTemplate();
    $this->get($this->app('/templates/salon-hair/preview'))->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('Website::TemplatePreview')->where('page.key', 'home')->where('menus.header.0.href', '/templates/salon-hair/preview?page=prices'));
    $this->get($this->app('/templates/salon-hair/preview?page=prices'))->assertInertia(fn (Assert $p) => $p->where('content.blocks.0.props.heading', 'Our prices'));

    $draft = app(Templates::class)->create(SiteCategory::query()->where('key', 'health')->firstOrFail(), 'dental', 'Dental practice', null, null, null);
    $this->get($this->app('/templates/dental/preview'))->assertNotFound();
});

it('starts with the industry, design and package the visitor arrived with, and ignores anything else (27.2)', function () {
    publishSalonTemplate();
    $this->get($this->app('/signup?industry=salon-beauty&template=salon-hair&package=starter&period=yearly'))
        ->assertInertia(fn (Assert $p) => $p->where('data.category', 'salon-beauty')->where('data.template', 'salon-hair')->where('data.package_id', $this->package->id)->where('data.period', 'yearly'));
    $this->get($this->app('/signup')) // remembered for the rest of the sign-up
        ->assertInertia(fn (Assert $p) => $p->where('data.category', 'salon-beauty')->where('data.template', 'salon-hair'));

    $this->flushSession();
    $this->get($this->app('/signup?industry=health&template=salon-hair')) // no design for health yet; a design of another industry
        ->assertInertia(fn (Assert $p) => $p->where('data.category', '')->where('data.template', ''));

    $this->flushSession();
    $this->withUnencryptedCookie('wurk_industry', 'salon-beauty')->get($this->app('/signup')) // the industry last looked at on the marketing site
        ->assertInertia(fn (Assert $p) => $p->where('data.category', 'salon-beauty')->where('data.template', ''));
    $this->flushSession();
    $this->withUnencryptedCookie('wurk_industry', '<script>')->get($this->app('/signup'))->assertInertia(fn (Assert $p) => $p->where('data.category', ''));
});

it('carries an unfinished sign-up from the old seven steps on at the nearest new step', function () {
    signUpTo($this);
    $signup = Signup::query()->firstOrFail();
    foreach (['package' => 'business', 'category' => 'business', 'address' => 'business', 'finish' => 'plan'] as $old => $new) {
        $signup->update(['step' => $old]);
        $this->get($this->app('/signup'))->assertInertia(fn (Assert $p) => $p->where('step', $new));
    }
    goLive($this)->assertRedirect('/signup/done/glow-salon'); // "finish" from before the release goes live as it was
});

it('shows a design live with the business name, framed only by WURK itself (27.3)', function () {
    publishSalonTemplate();
    $response = $this->get($this->app('/templates/salon-hair/preview?embed=1&name='.urlencode('  Glow   Salon  ')));
    $response->assertOk()->assertInertia(fn (Assert $p) => $p->where('businessName', 'Glow Salon')->where('embed', true))
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    expect((string) $response->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'self'")->not->toContain("frame-ancestors 'none'");

    $this->get($this->app('/templates/salon-hair/preview?name='.str_repeat('x', 200)))->assertInertia(fn (Assert $p) => $p->where('businessName', str_repeat('x', 80))->where('embed', false));
    $this->get($this->app('/templates/no-such-design/preview?embed=1'))->assertNotFound()->assertHeader('X-Frame-Options', 'SAMEORIGIN'); // shown in the frame, not refused
    for ($i = 0; $i < 120; $i++) {
        $this->get($this->app('/templates/no-such-design/preview'));
    }
    $this->get($this->app('/templates/salon-hair/preview?embed=1'))->assertTooManyRequests()->assertHeader('X-Frame-Options', 'SAMEORIGIN'); // a rate limit shows in the frame too
    $this->get($this->app('/signup'))->assertHeader('X-Frame-Options', 'DENY'); // every other page still refuses framing
});

it('asks for both an email and a mobile number with its country code, and confirms each with its own code (131)', function () {
    $this->post($this->app('/signup/details'), ['first_name' => 'T', 'last_name' => 'M', 'email' => '', 'phone_code' => 'x', 'phone' => '', 'country' => 'ZA', 'password' => 'sunny days in durban'])
        ->assertSessionHasErrors(['email', 'phone_code', 'phone']);
    $this->post($this->app('/signup/details'), ['first_name' => 'T', 'last_name' => 'M', 'email' => 'naledi@glow.co.za', 'phone_code' => '+27', 'phone' => '12', 'country' => 'ZA', 'password' => 'sunny days in durban'])
        ->assertSessionHasErrors(['phone' => 'Enter a valid mobile number, like 82 123 4567.']);

    // A Botswana number, typed with its trunk 0 and spaces: both codes go out.
    $this->post($this->app('/signup/details'), ['first_name' => 'Naledi', 'last_name' => 'Kgosi', 'email' => 'Naledi@Glow.co.za', 'phone_code' => '+267', 'phone' => '071 234 567', 'country' => 'ZA', 'password' => 'sunny days in durban'])
        ->assertSessionHasNoErrors();
    expect(FakeOtpChannel::$codes)->toHaveKeys(['naledi@glow.co.za', '+26771234567']);
    $this->get($this->app('/signup'))->assertInertia(fn (Assert $p) => $p->where('step', 'verify')->where('maskedPhone', fn ($m) => is_string($m) && str_ends_with($m, '67'))
        ->where('confirmed', ['email' => false, 'phone' => false])->where('dialCodes.0', ['ZA', '+27', 'South Africa'])
        ->where('meta.title', 'Start your free trial'));

    // The email code is right, the mobile one wrong: the email is remembered, only the mobile is asked again.
    $this->post($this->app('/signup/verify'), ['code' => FakeOtpChannel::$codes['naledi@glow.co.za'], 'phone_code' => '000000'])->assertSessionHasErrors(['phone_code'])->assertSessionDoesntHaveErrors('code');
    $this->get($this->app('/signup'))->assertInertia(fn (Assert $p) => $p->where('step', 'verify')->where('confirmed', ['email' => true, 'phone' => false]));
    $this->travel(31)->seconds();
    $this->post($this->app('/signup/resend'), ['to' => 'phone'])->assertSessionHas('status', 'We sent a new code to your mobile.');
    $this->post($this->app('/signup/verify'), ['phone_code' => FakeOtpChannel::$codes['+26771234567']])->assertSessionHasNoErrors();

    $this->post($this->app('/signup/business'), ['business_name' => 'Glow Salon', 'handle' => 'glow-salon'])->assertSessionHasNoErrors();
    goLive($this)->assertRedirect('/signup/done/glow-salon');
    $owner = Identity::query()->where('email', 'naledi@glow.co.za')->sole();
    expect($owner->phone)->toBe('+26771234567')->and($owner->phone_verified_at)->not->toBeNull()->and($owner->email_verified_at)->not->toBeNull();

    // Both sign the owner in, and both are taken for a second sign-up.
    $this->post($this->app('/sign-out'));
    $this->post($this->app('/sign-in/password'), ['identifier' => '+267 71 234 567', 'password' => 'sunny days in durban'])->assertRedirect();
    $this->assertAuthenticatedAs($owner);
    $this->post($this->app('/sign-out'));
    $this->travel(2)->minutes();
    $this->post($this->app('/signup/details'), ['first_name' => 'N', 'last_name' => 'K', 'email' => 'other@glow.co.za', 'phone_code' => '+267', 'phone' => '71234567', 'country' => 'ZA', 'password' => 'sunny days in durban'])
        ->assertSessionHasErrors(['phone' => 'An account already exists with this number. Sign in instead, or use another number.']);
});

it('gives the sign-up page a title and description for search engines, for the industry the visitor came from (131)', function () {
    $html = (string) $this->get($this->app('/signup'))->assertOk()->getContent();
    expect($html)->toContain('<title inertia>Start your free trial · WURK</title>')
        ->toContain('<meta name="description" content="Start your free WURK trial: your website, online bookings, payments, customers and marketing in one app.');
});
