<?php

declare(strict_types=1);

use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Tenancy\Contracts\TenantContext;

/*
 * Sprint 116.3: everything for selling in one place — the Shop group holds Orders, Products, Stock, Coupons, Delivery
 * and Shop settings (and its pages show them as tabs). A business that doesn't sell keeps Coupons under Sell.
 */

uses(InteractsWithIdentity::class, InteractsWithShards::class);

beforeEach(function () {
    $this->createShards(1);
    $this->business = function (string $handle, array $modules, string $phone) {
        $tenant = $this->createTenant($handle);
        $p = app(PackageCatalog::class)->create([
            'key' => $handle, 'name' => 'Package', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
            'monthly_price_cents' => 29900, 'yearly_price_cents' => 299000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 5,
            'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 0, 'referral_max_levels' => 7,
            'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => $modules,
        ], null);
        app(Catalog::class)->subscribe($tenant->id, $p->id, 'monthly', allowTrial: true);
        app(Entitlements::class)->flush();
        $owner = $this->person(['phone' => $phone, 'email' => $handle.'@example.co.za']);
        $this->member($owner, $tenant);
        app(TenantContext::class)->run($tenant, fn () => app(Team::class)->add($owner->id, 'Owner', 'owner'));

        return $owner;
    };
    $this->sections = fn ($owner, string $url) => collect($this->actingAs($owner)->get($this->app($url))->inertiaProps('navigation'))
        ->groupBy('section')->map(fn ($items) => $items->pluck('label')->all())->all();
});

it('puts coupons with the shop for a business that sells', function () {
    $owner = ($this->business)('kasi-threads', ['website', 'shop', 'marketing', 'shipping', 'money'], '+27831000001');
    expect(($this->sections)($owner, '/kasi-threads/shop/products')['Shop'])->toBe(['Orders', 'Products', 'Stock', 'Left carts', 'Shop numbers', 'Coupons', 'Delivery', 'Shop settings']);
});

it('keeps coupons under Sell for a business that doesn’t sell online', function () {
    $owner = ($this->business)('glow-salon', ['website', 'bookings', 'marketing', 'money'], '+27831000002');
    $sections = ($this->sections)($owner, '/glow-salon');
    expect($sections)->not->toHaveKey('Shop')->and($sections['Sell'] ?? [])->toContain('Coupons');
});
