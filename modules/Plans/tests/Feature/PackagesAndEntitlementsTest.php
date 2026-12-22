<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Audit\Models\PlatformAuditEvent;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Actions\Subscriptions;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Plans\Models\Package;
use Wurk\Plans\Models\TenantSubscription;
use Wurk\Plans\Support\PlatformModules;
use Wurk\Tenancy\Contracts\TenantContext;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

function packageData(array $overrides = []): array
{
    return [
        'key' => 'starter', 'name' => 'Starter', 'description' => 'For new businesses', 'type' => 'self_managed',
        'visibility' => 'public', 'display_order' => 10, 'monthly_price_cents' => 29900, 'yearly_price_cents' => 299000,
        'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 3, 'multi_branch' => false, 'max_branches' => 1,
        'custom_domain' => false, 'monthly_credits' => 100, 'referral_max_levels' => 7, 'referral_max_commission_bp' => 3000,
        'managed_fee_cents' => null, 'modules' => ['website', 'bookings', 'chatbot', 'loyalty', 'reviews', 'money', 'shifts', 'customer-portal', 'reports'], ...$overrides,
    ];
}

beforeEach(function () {
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $this->catalog = app(PackageCatalog::class);
    $this->subs = app(Subscriptions::class);
});

it('versions commercial changes and keeps existing businesses on their terms', function () {
    $package = $this->catalog->create(packageData(), null);
    $this->subs->assign($this->glow->id, $package);
    $v1 = $package->current_version_id;

    $this->catalog->update($package, packageData(['name' => 'Starter Plus', 'description' => 'Renamed']), null);
    expect($package->fresh()->current_version_id)->toBe($v1)->and($package->fresh()->name)->toBe('Starter Plus');

    $this->catalog->update($package->fresh(), packageData(['monthly_price_cents' => 34900]), null);
    $package->refresh();
    expect($package->currentVersion->version)->toBe(2)
        ->and(TenantSubscription::query()->find($this->glow->id)->package_version_id)->toBe($v1);

    $spa = $this->createTenant('glow-spa');
    $this->subs->assign($spa->id, $package);
    expect(TenantSubscription::query()->find($spa->id)->version->monthly_price_cents)->toBe(34900)
        ->and(PlatformAuditEvent::query()->where('action', 'package.version_created')->exists())->toBeTrue();
});

it('never lets a sold version change', function () {
    $version = $this->catalog->create(packageData(), null)->currentVersion;
    $version->update(['monthly_price_cents' => 1]);
})->throws(LogicException::class, 'immutable');

it('rejects unknown modules and archived packages', function () {
    expect(fn () => $this->catalog->create(packageData(['key' => 'odd', 'modules' => ['teleport', 'chatbot', 'loyalty', 'reviews', 'money', 'shifts', 'customer-portal', 'reports']]), null))->toThrow(ValidationException::class);

    $package = $this->catalog->create(packageData(), null);
    $this->catalog->archive($package, true);
    expect(fn () => $this->subs->assign($this->glow->id, $package->fresh()))->toThrow(ValidationException::class);
});

it('starts a trial only for a business’s first package', function () {
    $package = $this->catalog->create(packageData(), null);
    $this->subs->assign($this->glow->id, $package);
    $sub = TenantSubscription::query()->find($this->glow->id);
    expect($sub->status)->toBe('trial')->and($sub->trial_ends_at->diffInDays(now()->addDays(14), true))->toBeLessThan(1);

    $this->subs->assign($this->glow->id, $package); // 122.7: changing package during the trial keeps the trial (no new one)
    expect(TenantSubscription::query()->find($this->glow->id))->status->toBe('trial')->trial_ends_at->toEqual($sub->trial_ends_at);
});

it('combines package modules with per-business exceptions', function () {
    $this->subs->assign($this->glow->id, $this->catalog->create(packageData(), null));
    $entitlements = app(Entitlements::class);

    $always = ['chatbot', 'loyalty', 'reviews', 'money', 'shifts', 'customer-portal', 'reports']; // in this package and every test business (28.2)
    expect($entitlements->modules($this->glow->id))->toEqualCanonicalizing(['website', 'bookings', ...$always])
        ->and($entitlements->limits($this->glow->id)['staff_limit'])->toBe(3);

    $this->subs->override($this->glow->id, 'shop', true, 'Pilot business', null);
    $this->subs->override($this->glow->id, 'bookings', false, 'Disputed account', null);
    expect($entitlements->modules($this->glow->id))->toEqualCanonicalizing(['website', 'shop', ...$always]);

    $this->subs->override($this->glow->id, 'bookings', null, '', null);
    expect($entitlements->entitled($this->glow->id, 'bookings'))->toBeTrue()
        ->and(PlatformAuditEvent::query()->where('action', 'entitlement.overridden')->count())->toBe(3);
});

it('shows a friendly page instead of a module the business does not have, and hides its menu item', function () {
    Route::tenant(function () {
        Route::get('/bookings-probe', fn () => 'bookings')->middleware('entitled:bookings')->name('probe.bookings');
    }, requiresAuth: false);
    Route::getRoutes()->refreshNameLookups();

    $this->get($this->app('/glow-salon/bookings-probe'))->assertStatus(403)
        ->assertInertia(fn (Assert $p) => $p->component('Plans::NotIncluded')->where('module', 'Appointments')->where('upgrade', null)); // a visitor can't change the package

    $this->subs->assign($this->glow->id, $this->catalog->create(packageData(), null));
    $this->get($this->app('/glow-salon/bookings-probe'))->assertOk()->assertSee('bookings');

    expect(app(TenantContext::class)->run($this->glow, fn () => Gate::allows('use-module', 'bookings')))->toBeTrue()
        ->and(app(TenantContext::class)->run($this->glow, fn () => Gate::allows('use-module', 'shop')))->toBeFalse();
});

it('lets finance see packages but only package managers change them', function () {
    $finance = $this->staffWithRole('finance', 'finance@wurk.co.za');
    $this->actingAs($finance)->get($this->admin('/packages'))->assertOk()->assertInertia(fn (Assert $p) => $p->where('canManage', false));
    $this->actingAs($finance)->get($this->admin('/packages/new'))->assertForbidden();

    $admin = $this->staffWithRole('super-admin');
    $this->actingAs($admin)->post($this->admin('/packages'), [
        'key' => 'growth', 'name' => 'Growth', 'description' => '', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 20,
        'monthly_price' => '599.50', 'yearly_price' => '5995', 'trial_days' => 14, 'storage_mb' => 5120, 'staff_limit' => 10,
        'multi_branch' => true, 'max_branches' => 3, 'custom_domain' => true, 'monthly_credits' => 500,
        'referral_max_levels' => 7, 'referral_max_commission' => 25.5, 'modules' => ['website', 'shop', 'chatbot', 'loyalty', 'reviews', 'money', 'shifts', 'customer-portal', 'reports'],
    ])->assertRedirect();

    $version = Package::query()->where('key', 'growth')->firstOrFail()->currentVersion;
    expect($version->monthly_price_cents)->toBe(59950)->and($version->referral_max_commission_bp)->toBe(2550);
});

it('lets package managers change a business’s plan and modules from the admin', function () {
    $package = $this->catalog->create(packageData(), null);
    $admin = $this->staffWithRole('super-admin');

    $this->actingAs($admin)->put($this->admin("/businesses/{$this->glow->id}/plan"), ['package_id' => $package->id])->assertSessionHas('status');
    $this->actingAs($admin)->post($this->admin("/businesses/{$this->glow->id}/plan/modules"), ['module' => 'shop', 'state' => 'grant', 'reason' => 'Pilot of the shop'])->assertSessionHas('status');
    $this->actingAs($admin)->post($this->admin("/businesses/{$this->glow->id}/plan/modules"), ['module' => 'crm', 'state' => 'grant', 'reason' => ''])->assertSessionHasErrors('reason');

    $this->actingAs($admin)->get($this->admin("/businesses/{$this->glow->id}/plan"))
        ->assertInertia(fn (Assert $p) => $p->component('Plans::Admin/BusinessPlan')->where('subscription.package', 'Starter')
            ->where('modules', fn ($m) => collect($m)->firstWhere('key', 'shop')['enabled'] === true));
});

it('lets HQ give an unpaid business a free trial, and says why a module is off', function () {
    $package = $this->catalog->create(packageData(['trial_days' => 0]), null);
    app(Catalog::class)->subscribe($this->glow->id, $package->id, 'monthly', allowTrial: false);
    app(PlatformModules::class)->set('reviews', false, null);
    $admin = $this->staffWithRole('super-admin');
    $plan = $this->admin("/businesses/{$this->glow->id}/plan");

    $this->actingAs($admin)->get($plan)->assertInertia(fn (Assert $p) => $p->where('subscription.status', 'pending_payment')
        ->where('modules', fn ($m) => collect($m)->firstWhere('key', 'shop')['why_off'] === 'package' && collect($m)->firstWhere('key', 'reviews')['why_off'] === 'everyone'));

    $this->actingAs($admin)->post("{$plan}/trial", ['days' => 14])->assertSessionHas('status');
    $sub = TenantSubscription::query()->find($this->glow->id);
    expect($sub->status)->toBe('trial')->and((int) round(now()->diffInDays($sub->trial_ends_at)))->toBe(14)
        ->and(PlatformAuditEvent::query()->where('action', 'subscription.trial_given')->exists())->toBeTrue();

    $this->actingAs($admin)->post("{$plan}/trial", ['days' => 7]); // more days on top
    expect((int) round(now()->diffInDays(TenantSubscription::query()->find($this->glow->id)->trial_ends_at)))->toBe(21);
    $this->actingAs($admin)->post("{$plan}/trial", ['days' => 0])->assertSessionHasErrors('days');
});

it('puts the standard packages on sale in one step while nothing is on sale, so sign-up never dead-ends', function () {
    $finance = $this->staffWithRole('finance', 'finance@wurk.co.za');
    $this->actingAs($finance)->post($this->admin('/packages/standard'))->assertForbidden();

    $admin = $this->staffWithRole('super-admin');
    $this->actingAs($admin)->get($this->admin('/packages'))->assertInertia(fn (Assert $p) => $p->where('noneOnSale', true));
    $this->actingAs($admin)->post($this->admin('/packages/standard'))->assertRedirect()->assertSessionHas('status');

    $onSale = app(Catalog::class)->onSale();
    expect(array_column($onSale, 'key'))->toBe(['start', 'grow', 'pro'])
        ->and(array_map(fn (array $p) => (int) round($p['monthly_cents'] * 1.15 / 100), $onSale))->toBe([299, 699, 1499]);
    $this->actingAs($admin)->get($this->admin('/packages'))->assertInertia(fn (Assert $p) => $p->where('noneOnSale', false));

    // Offered only while nothing is on sale: a second press changes nothing.
    $versions = Package::query()->pluck('current_version_id', 'key')->all();
    $this->actingAs($admin)->post($this->admin('/packages/standard'))->assertRedirect();
    expect(Package::query()->pluck('current_version_id', 'key')->all())->toBe($versions);
});

it('puts Start, Grow and Pro on sale on a new installation, and leaves WURK’s own packages alone after that', function () {
    $this->artisan('packages:install-defaults')->assertSuccessful();
    expect(Package::query()->orderBy('display_order')->pluck('key')->all())->toBe(['start', 'grow', 'pro']);

    $versions = Package::query()->pluck('current_version_id', 'key')->all();
    $this->artisan('packages:install-defaults')->assertSuccessful(); // every deploy: nothing changes
    expect(Package::query()->pluck('current_version_id', 'key')->all())->toBe($versions);
});

it('lists every module with its packages and businesses, and switches one off for everyone without deleting anything', function () {
    $package = $this->catalog->create(packageData(['key' => 'start', 'modules' => ['website', 'bookings', 'shop']]), null);
    $this->subs->assign($this->glow->id, $package);
    $admin = $this->staffWithRole('super-admin');
    $this->actingAs($admin)->get($this->admin('/modules'))->assertOk()->assertInertia(fn (Assert $p) => $p->component('Plans::Admin/Modules')
        ->where('modules', fn ($ms) => collect($ms)->firstWhere('key', 'shop')['businesses'] === 1 && collect($ms)->firstWhere('key', 'shop')['packages'] === ['Starter']
            && collect($ms)->firstWhere('key', 'missed-calls')['about'] !== ''));

    $this->actingAs($admin)->put($this->admin('/modules/shop'), ['on' => false])->assertSessionHas('status');
    app(Entitlements::class)->flush();
    expect(app(Entitlements::class)->entitled($this->glow->id, 'shop'))->toBeFalse()
        ->and(app(Entitlements::class)->entitled($this->glow->id, 'bookings'))->toBeTrue()
        ->and(app(Catalog::class)->onSale()[0]['modules'])->not->toContain('shop');

    $this->actingAs($admin)->put($this->admin('/modules/shop'), ['on' => true]);
    app(Entitlements::class)->flush();
    expect(app(Entitlements::class)->entitled($this->glow->id, 'shop'))->toBeTrue();

    $finance = $this->staffWithRole('finance', 'finance@wurk.co.za');
    $this->actingAs($finance)->put($this->admin('/modules/shop'), ['on' => false])->assertForbidden();
});

it('gives a trial the most complete package’s branches, own domain and team size, but not its credits (Sprint 107)', function () {
    config(['wurk.trials.all_features' => true]);
    $starter = $this->catalog->create(packageData(), null);
    $this->catalog->create(packageData(['key' => 'pro', 'name' => 'Pro', 'staff_limit' => 0, 'multi_branch' => true, 'max_branches' => 5,
        'custom_domain' => true, 'monthly_credits' => 900, 'storage_mb' => 10240, 'modules' => [...packageData()['modules'], 'shop', 'multi-branch']]), null);
    $this->subs->assign($this->glow->id, $starter);
    $limits = app(Entitlements::class)->limits($this->glow->id);

    expect($limits['multi_branch'])->toBeTrue()->and($limits['max_branches'])->toBe(5)->and($limits['custom_domain'])->toBeTrue()
        ->and($limits['staff_limit'])->toBe(0)->and($limits['storage_mb'])->toBe(10240)->and($limits['monthly_credits'])->toBe(100);

    // Once paying, the business has its own package's limits.
    TenantSubscription::query()->whereKey($this->glow->id)->update(['status' => 'active']);
    app(Entitlements::class)->flush();
    $limits = app(Entitlements::class)->limits($this->glow->id);
    expect($limits['multi_branch'])->toBeFalse()->and($limits['max_branches'])->toBe(1)->and($limits['custom_domain'])->toBeFalse()->and($limits['staff_limit'])->toBe(3);
});

it('gives every business on a package HQ’s change straight away', function () {
    $package = $this->catalog->create(packageData(['modules' => ['bookings']]), null);
    app(Catalog::class)->subscribe($this->glow->id, $package->id, 'monthly', allowTrial: true);
    $admin = $this->staffWithRole('super-admin');

    $this->actingAs($admin)->put($this->admin("/packages/{$package->id}"), [
        'name' => 'Starter', 'description' => 'For new businesses', 'visibility' => 'public', 'display_order' => 10, 'monthly_price' => 299, 'yearly_price' => 2990,
        'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 3, 'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 100,
        'referral_max_levels' => 7, 'referral_max_commission' => 30, 'modules' => ['bookings', 'website'],
    ])->assertSessionHas('status', fn ($s) => str_contains($s, '1 business(es) on this package have its modules and limits now'));

    expect(TenantSubscription::query()->find($this->glow->id))->package_version_id->toBe($package->fresh()->current_version_id)->status->toBe('trial')
        ->and(app(Entitlements::class)->entitled($this->glow->id, 'website'))->toBeTrue();
});

it('moves businesses on an older version to the current one, keeping whether they have paid', function () {
    $package = $this->catalog->create(packageData(['modules' => ['bookings']]), null);
    app(Catalog::class)->subscribe($this->glow->id, $package->id, 'monthly', allowTrial: false);
    $this->catalog->update($package->fresh(), packageData(['modules' => ['bookings', 'website'], 'monthly_price_cents' => 31900]), null);
    $admin = $this->staffWithRole('super-admin');
    $plan = $this->admin("/businesses/{$this->glow->id}/plan");

    $this->actingAs($admin)->get($plan)->assertInertia(fn (Assert $p) => $p->where('subscription.latest', false)->where('subscription.missing', ['website']));
    $this->actingAs($admin)->post($this->admin("/packages/{$package->id}/move-to-latest"))->assertSessionHas('status', '1 business(es) moved to the current version.');
    $sub = TenantSubscription::query()->find($this->glow->id);
    expect($sub->package_version_id)->toBe($package->fresh()->current_version_id)->and($sub->status)->toBe('pending_payment')
        ->and(app(Entitlements::class)->entitled($this->glow->id, 'website'))->toBeTrue();

    $this->actingAs($admin)->put($plan, ['package_id' => $package->id]); // changing package doesn't make an unpaid business paid
    expect(TenantSubscription::query()->find($this->glow->id)->status)->toBe('pending_payment');
});
