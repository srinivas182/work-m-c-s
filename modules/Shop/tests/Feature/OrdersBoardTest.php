<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Shop\Models\Order;
use Wurk\Tenancy\Contracts\TenantContext;

/*
 * Sprint 117.4: the orders board — every open order in its column (awaiting payment, to pack, packed, ready / on its
 * way, done in the last two days), with the next step as one button in the owner's words.
 */

uses(InteractsWithIdentity::class, InteractsWithShards::class);

beforeEach(function () {
    $this->createShards(1);
    $this->shop = $this->createTenant('kasi-threads');
    $p = app(PackageCatalog::class)->create([
        'key' => 'sell', 'name' => 'Package', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 29900, 'yearly_price_cents' => 299000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 5,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 0, 'referral_max_levels' => 7,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'shop', 'money'],
    ], null);
    app(Catalog::class)->subscribe($this->shop->id, $p->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $this->owner = $this->person();
    $this->member($this->owner, $this->shop);
    $this->in = fn (callable $fn) => app(TenantContext::class)->run($this->shop, $fn);
    $this->orders = ($this->in)(function () {
        app(Team::class)->add($this->owner->id, 'Thabo', 'owner');
        $make = fn (int $n, string $status, string $pay, string $how, ?string $updated = null) => Order::query()->forceCreate(['number' => $n, 'status' => $status,
            'payment_method' => $pay, 'fulfilment' => $how, 'customer_name' => 'Customer '.$n, 'customer_phone' => '+2782555020'.$n,
            'subtotal_cents' => 30000, 'delivery_cents' => 0, 'total_cents' => 30000, ...($updated ? ['updated_at' => $updated] : [])]);

        return [
            'eft' => $make(1, 'awaiting_payment', 'offline', 'collection'),
            'paid' => $make(2, 'paid', 'card', 'delivery'),
            'ready' => $make(3, 'ready', 'card', 'collection'),
            'old' => $make(4, 'done', 'card', 'collection', now()->subDays(5)->toDateTimeString()),
            'cancelled' => $make(5, 'cancelled', 'card', 'collection'),
        ];
    });
    $this->board = $this->app('/kasi-threads/shop/orders');
});

it('opens on the board with each open order and its next step', function () {
    $this->actingAs($this->owner)->get($this->board)->assertInertia(fn (Assert $p) => $p->where('show', 'board')
        ->where('orders', function ($orders) {
            $by = collect($orders)->keyBy('number');

            return $by->keys()->sort()->values()->all() === [1, 2, 3] // not the old done order, not the cancelled one
                && $by[1]['next'] === [['to' => 'paid', 'label' => 'Money arrived']]
                && $by[2]['next'][0] === ['to' => 'packed', 'label' => 'Packed'] && $by[2]['next'][1]['label'] === 'Sent — tell the customer'
                && $by[3]['next'] === [['to' => 'done', 'label' => 'Collected']];
        }));
});

it('moves an order on from the board', function () {
    $this->actingAs($this->owner)->from($this->board)->post($this->board.'/'.$this->orders['paid']->id.'/advance', ['to' => 'packed'])->assertSessionHas('status', 'Marked as packed.');
    expect(($this->in)(fn () => $this->orders['paid']->refresh()->status))->toBe('packed');
    $this->actingAs($this->owner)->get($this->board.'?show=all')->assertInertia(fn (Assert $p) => $p->where('show', 'all')->has('orders', 5)); // the list views stay
});
