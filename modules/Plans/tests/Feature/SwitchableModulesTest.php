<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Access\Contracts\SeatPolicy;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Plans\Models\Package;
use Wurk\Plans\Models\PackageVersion;
use Wurk\Tenancy\Contracts\TenantContext;

uses(InteractsWithShards::class, InteractsWithIdentity::class);

/*
 * Sprint 28.2: every module WURK has built can be switched per package and per business; existing packages keep
 * everything they had; the three packages are Start, Grow and Pro with unlimited staff and the business's own domain.
 */

beforeEach(function () {
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $this->owner = $this->person(['phone' => '+27831000000', 'email' => 'owner@glow.co.za']);
    $this->member($this->owner, $this->glow);
    app(TenantContext::class)->run($this->glow, fn () => app(Team::class)->add($this->owner->id, 'Zodwa', 'owner'));
    $this->switchOff = function (string $key): void {
        DB::table('entitlement_overrides')->where('tenant_id', $this->glow->id)->where('module_key', $key)->update(['granted' => false]);
        app(Entitlements::class)->flush();
    };
    $this->back = fn (string $path) => 'http://'.config('wurk.domains.app').'/glow-salon'.$path;
});

it('lists every switchable module in the catalogue admins choose from', function () {
    $keys = array_keys((array) config('wurk.modules'));
    expect($keys)->toContain('chatbot', 'loyalty', 'reviews', 'money', 'shifts', 'customer-portal', 'reports', 'website', 'bookings', 'shop');
});

it('shows a "not in your package" page instead of a module the business’s package leaves out, and hides it from the menu', function () {
    $pages = ['loyalty' => '/customers/loyalty', 'reviews' => '/reviews', 'money' => '/money/owed', 'shifts' => '/shifts', 'customer-portal' => '/settings/customer-accounts', 'reports' => '/reports'];
    foreach ($pages as $path) {
        $this->actingAs($this->owner)->get(($this->back)($path))->assertOk();
    }
    foreach ($pages as $key => $path) {
        ($this->switchOff)($key);
        $this->actingAs($this->owner)->get(($this->back)($path))->assertForbidden()->assertInertia(fn (Assert $p) => $p->component('Plans::NotIncluded'));
    }
    $this->actingAs($this->owner)->get(($this->back)('/website/pages'))->assertInertia(fn (Assert $p) => $p->where('navigation', fn ($nav) => collect($nav)
        ->pluck('label')->intersect(['Loyalty card', 'Reviews', 'Who owes me', 'Shifts', 'Customer accounts', 'Overview'])->isEmpty()));
    // POPIA data requests stay, whatever the package.
    $this->actingAs($this->owner)->get(($this->back)('/data-requests'))->assertOk();
});

it('closes the customer accounts on the business’s website when its package leaves them out', function () {
    $site = 'http://glow-salon.'.config('wurk.domains.root').'/account';
    $this->get($site)->assertOk();
    ($this->switchOff)('customer-portal');
    $this->get($site)->assertNotFound();
});

it('gives every package version sold so far the newly switchable modules, so no business loses anything', function () {
    $package = Package::query()->create(['key' => 'old', 'name' => 'Old', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1, 'status' => 'active']);
    $id = (string) Str::ulid();
    DB::table('package_versions')->insert(['id' => $id, 'package_id' => $package->id, 'version' => 1, 'currency' => 'ZAR', 'monthly_price_cents' => 1, 'yearly_price_cents' => 1,
        'trial_days' => 0, 'storage_mb' => 1, 'staff_limit' => 1, 'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 0,
        'credit_packs_allowed' => true, 'prepaid' => false, 'referral_max_levels' => 1, 'referral_max_commission_bp' => 0, 'managed_fee_cents' => null,
        'modules' => json_encode(['website', 'bookings']), 'created_at' => now()]);

    $migration = require base_path('modules/Plans/database/migrations/2028_12_01_000001_grant_switchable_modules_to_package_versions.php');
    $migration->up();
    expect(PackageVersion::query()->findOrFail($id)->modules)->toBe(['website', 'bookings', 'chatbot', 'loyalty', 'reviews', 'money', 'shifts', 'customer-portal', 'reports']);
    $migration->up(); // safe to run twice
    expect(PackageVersion::query()->findOrFail($id)->modules)->toHaveCount(9);
    $migration->down();
    expect(PackageVersion::query()->findOrFail($id)->modules)->toBe(['website', 'bookings']);
});

it('creates Start, Grow and Pro: R299, R699 and R1,499 a month with VAT, unlimited staff and the business’s own domain', function () {
    $this->artisan('packages:seed-placeholders')->assertSuccessful();

    $byKey = Package::query()->with('currentVersion')->get()->keyBy('key');
    expect($byKey->keys()->sort()->values()->all())->toBe(['grow', 'pro', 'start']);
    foreach (['start' => [29900, 299000], 'grow' => [69900, 699000], 'pro' => [149900, 1499000]] as $key => [$monthly, $yearly]) {
        $v = $byKey[$key]->currentVersion;
        expect((int) round($v->monthly_price_cents * 1.15))->toBe($monthly)->and((int) round($v->yearly_price_cents * 1.15))->toBe($yearly)
            ->and($v->staff_limit)->toBe(0)->and($v->custom_domain)->toBeTrue()->and($v->trial_days)->toBe(14)
            ->and($v->modules)->toContain('website', 'bookings', 'chatbot', 'ai-assistant', 'crm', 'money', 'reviews', 'customer-portal', 'reports');
    }
    expect($byKey['start']->currentVersion->modules)->not->toContain('shop')
        ->and($byKey['grow']->currentVersion->modules)->toContain('shop', 'loyalty', 'referrals', 'marketing')->not->toContain('shifts')
        ->and($byKey['pro']->currentVersion->modules)->toContain('multi-branch', 'shifts')->and($byKey['pro']->currentVersion->max_branches)->toBe(5);
});

it('replaces the old example packages on a test server, keeping their subscribers’ versions', function () {
    foreach (['starter', 'growth', 'pro'] as $i => $key) {
        Package::query()->create(['key' => $key, 'name' => ucfirst($key), 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => $i, 'status' => 'active']);
    }
    $this->artisan('packages:seed-placeholders')->expectsOutputToContain('already exist')->assertSuccessful();
    $this->artisan('packages:seed-placeholders', ['--replace' => true])->assertSuccessful();

    expect(Package::query()->where('status', 'active')->pluck('key')->sort()->values()->all())->toBe(['grow', 'pro', 'start'])
        ->and(Package::query()->whereIn('key', ['starter', 'growth'])->pluck('status')->unique()->all())->toBe(['archived']);
});

it('lets a team grow without limit when the package says 0', function () {
    $this->artisan('packages:seed-placeholders')->assertSuccessful();
    app(Catalog::class)->subscribe($this->glow->id, (string) Package::query()->where('key', 'start')->value('id'), 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();

    expect(app(SeatPolicy::class)->refusal($this->glow->id, 500))->toBeNull();
});
