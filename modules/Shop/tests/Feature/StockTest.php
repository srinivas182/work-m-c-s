<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Shop\Models\Product;
use Wurk\Shop\Models\Variant;
use Wurk\Shop\Support\BranchStock;
use Wurk\Shop\Support\StockKeeping;
use Wurk\Tenancy\Contracts\BranchDirectory;
use Wurk\Tenancy\Contracts\TenantContext;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 38: stock — scan, count or receive, running-low pushes once until restocked, and reorders on WhatsApp. */

beforeEach(function () {
    $this->createShards(1);
    $this->shop = $this->createTenant('spaza-deluxe', name: 'Spaza Deluxe');
    $p = app(PackageCatalog::class)->create([
        'key' => 'grow', 'name' => 'Grow', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 69900, 'yearly_price_cents' => 699000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 10,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 0, 'referral_max_levels' => 7,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'shop'],
    ], null);
    app(Catalog::class)->subscribe($this->shop->id, $p->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $this->in = fn (callable $f) => app(TenantContext::class)->run($this->shop, $f);
    $this->owner = $this->person();
    $this->member($this->owner, $this->shop);
    [$this->main, $this->bread] = ($this->in)(function () {
        app(Team::class)->add($this->owner->id, 'Lindiwe', 'owner');
        $main = app(BranchDirectory::class)->main();
        $product = Product::query()->create(['name' => 'White bread', 'slug' => 'white-bread', 'status' => 'published', 'options' => []]);
        $bread = Variant::query()->create(['product_id' => $product->id, 'price_cents' => 2000, 'stock' => 0, 'sku' => 'BRD-W', 'barcode' => '6001234567890']);
        app(BranchStock::class)->set($bread, [$main => 10]);

        return [$main, $bread->refresh()];
    });
    $this->sent = [];
    $push = Mockery::mock(PushNotifications::class);
    $push->shouldReceive('notify')->andReturnUsing(function (...$a) {
        $this->sent[] = $a[1];
    });
    app()->instance(PushNotifications::class, $push);
    $this->url = $this->app('/spaza-deluxe/shop/stock');
    $this->at = fn () => ($this->in)(fn () => app(BranchStock::class)->at($this->bread->refresh(), $this->main));
});

it('finds an item by barcode or code', function () {
    $this->actingAs($this->owner)->getJson($this->url.'/find?code=6001234567890')->assertOk()->assertJsonPath('id', $this->bread->id);
    $this->actingAs($this->owner)->getJson($this->url.'/find?code=BRD-W')->assertOk()->assertJsonPath('id', $this->bread->id);
    $this->actingAs($this->owner)->getJson($this->url.'/find?code=nope')->assertNotFound();
});

it('adds a delivery, sets a count, and keeps a record of each', function () {
    $this->actingAs($this->owner)->post($this->url, ['variant_id' => $this->bread->id, 'quantity' => 12, 'reason' => 'received'])->assertSessionHas('status');
    expect(($this->at)())->toBe(22);
    $this->actingAs($this->owner)->post($this->url, ['variant_id' => $this->bread->id, 'quantity' => 18, 'reason' => 'counted'])->assertSessionHas('status');
    expect(($this->at)())->toBe(18)->and(($this->in)(fn () => $this->bread->refresh()->stock))->toBe(18);
    $moves = ($this->in)(fn () => DB::connection(app(TenantContext::class)->connectionName())->table('shop_stock_moves')->orderBy('id')->pluck('delta')->all());
    expect(array_map('intval', $moves))->toBe([12, -4]);
});

it('pushes once when it runs low, and again only after a restock', function () {
    ($this->in)(fn () => $this->bread->update(['low_at' => 5]));
    $this->actingAs($this->owner)->post($this->url, ['variant_id' => $this->bread->id, 'quantity' => 4, 'reason' => 'counted']);
    $this->actingAs($this->owner)->post($this->url, ['variant_id' => $this->bread->id, 'quantity' => 3, 'reason' => 'counted']);
    expect($this->sent)->toBe(['Running low: White bread']);

    $this->actingAs($this->owner)->post($this->url, ['variant_id' => $this->bread->id, 'quantity' => 20, 'reason' => 'received']); // 23
    $this->actingAs($this->owner)->post($this->url, ['variant_id' => $this->bread->id, 'quantity' => 2, 'reason' => 'counted']);
    expect($this->sent)->toHaveCount(2);
});

it('groups what is low by supplier, with a WhatsApp reorder', function () {
    $this->actingAs($this->owner)->post($this->url.'/suppliers', ['name' => 'Sasko Depot', 'whatsapp' => '082 555 1234'])->assertSessionHas('status');
    $supplier = ($this->in)(fn () => (string) DB::connection(app(TenantContext::class)->connectionName())->table('shop_suppliers')->value('id'));
    $this->actingAs($this->owner)->put($this->url.'/items/'.$this->bread->id, ['barcode' => '6001234567890', 'low_at' => 12, 'reorder_qty' => 24, 'supplier_id' => $supplier])
        ->assertSessionHas('status');

    $this->actingAs($this->owner)->get($this->url)->assertInertia(fn (Assert $p) => $p->component('Shop::Stock')
        ->where('items.0.quantity', 10)->where('items.0.price_cents', 2000)->where('suppliers.0.low.0.order', 24)
        ->where('suppliers.0.reorder.link', fn ($l) => str_starts_with((string) $l, 'https://wa.me/27825551234?text=') && str_contains(rawurldecode((string) $l), '24 × White bread (BRD-W)'))
        ->where('lowWithoutSupplier', []));

    $this->actingAs($this->owner)->post($this->url.'/suppliers/'.$supplier.'/ordered')->assertSessionHas('status');
});

it('refuses items whose stock isn’t tracked', function () {
    $loose = ($this->in)(fn () => Variant::query()->create(['product_id' => $this->bread->product_id, 'price_cents' => 500, 'stock' => null]));
    $this->actingAs($this->owner)->post($this->url, ['variant_id' => $loose->id, 'quantity' => 1, 'reason' => 'received'])->assertSessionHasErrors('quantity');
    expect(($this->in)(fn () => app(StockKeeping::class)->find('')))->toBeNull();
});

it('warns at the shop’s own running-low level for products without one, and lists what’s low on Home (117.3)', function () {
    // No level on the bread: the shop's (3 until changed) applies.
    $this->actingAs($this->owner)->post($this->url, ['variant_id' => $this->bread->id, 'quantity' => 2, 'reason' => 'counted'])->assertSessionHas('status');
    expect($this->sent)->toBe(['Running low: White bread']);
    $this->actingAs($this->owner)->get($this->app('/spaza-deluxe'))->assertInertia(fn (Assert $p) => $p
        ->where('needs', fn ($needs) => collect($needs)->contains(fn ($n) => $n['kind'] === 'Running low' && $n['title'] === 'White bread' && $n['detail'] === '2 left')));

    // The owner turns the shop's level off: nothing listed for products without their own level.
    $settings = $this->actingAs($this->owner)->get($this->app('/spaza-deluxe/shop/settings'))->inertiaProps('settings');
    expect($settings['low_stock_default'])->toBe(3);
    $this->actingAs($this->owner)->put($this->app('/spaza-deluxe/shop/settings'), [...$settings, 'collection_address' => '1 Main Rd, Soweto', 'low_stock_default' => null])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->get($this->app('/spaza-deluxe'))->assertInertia(fn (Assert $p) => $p
        ->where('needs', fn ($needs) => ! collect($needs)->contains('kind', 'Running low')));
});
