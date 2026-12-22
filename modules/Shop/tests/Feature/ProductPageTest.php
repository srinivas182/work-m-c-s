<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Mail;
use Tests\Support\InteractsWithShards;
use Wurk\Payments\Contracts\BusinessPayments;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Shop\Mail\BackInStockMail;
use Wurk\Shop\Models\Product;
use Wurk\Shop\Models\ShopSettings;
use Wurk\Shop\Models\StockAlert;
use Wurk\Shop\Models\Variant;
use Wurk\Shop\Support\PriceBreaks;
use Wurk\Shop\Support\ShopCatalog;
use Wurk\Tenancy\Contracts\TenantContext;

/*
 * Sprint 123: buy more pay less (counted per product, checked on the server), colours with their own photos,
 * "tell me when it's back", and what the product page knows (short description, related products).
 */

uses(InteractsWithShards::class);

beforeEach(function () {
    $this->createShards(1);
    $this->shop = $this->createTenant('kasi-threads', name: 'Kasi Threads');
    $this->in = fn (callable $fn) => app(TenantContext::class)->run($this->shop, $fn);
    $p = app(PackageCatalog::class)->create([
        'key' => 'growth', 'name' => 'Growth', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 59900, 'yearly_price_cents' => 599000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 5,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 0, 'referral_max_levels' => 7,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'shop'],
    ], null);
    app(Catalog::class)->subscribe($this->shop->id, $p->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    [$this->black, $this->brown, $this->cap] = ($this->in)(function () {
        ShopSettings::query()->create(['tenant_id' => app(TenantContext::class)->id(), 'collection_address' => '12 Vilakazi St, Soweto']);
        app(BusinessPayments::class)->setUpEft('FNB Kasi Threads, 6200 0000 000');
        $comb = Product::query()->create(['name' => 'Barber comb', 'slug' => 'barber-comb', 'status' => 'published', 'options' => ['Colour'],
            'photos' => ['/files/comb-black.webp', '/files/comb-brown.webp'], 'summary' => 'Strong, smooth teeth.', 'price_breaks' => [['min' => 5, 'percent' => 10]]]);
        $cap = Product::query()->create(['name' => 'Cap', 'slug' => 'cap', 'status' => 'published', 'options' => []]);

        return [
            Variant::query()->create(['product_id' => $comb->id, 'values' => ['Colour' => 'Black'], 'label' => 'Black', 'price_cents' => 6500, 'stock' => 20, 'photo' => '/files/comb-black.webp']),
            Variant::query()->create(['product_id' => $comb->id, 'values' => ['Colour' => 'Brown'], 'label' => 'Brown', 'price_cents' => 6500, 'stock' => 0, 'photo' => '/files/comb-brown.webp']),
            Variant::query()->create(['product_id' => $cap->id, 'price_cents' => 12000, 'stock' => null]),
        ];
    });
    $this->site = 'http://kasi-threads.'.config('wurk.domains.root');
});

it('works out buy more pay less from the best break that applies', function () {
    $breaks = [['min' => 10, 'percent' => 20], ['min' => 5, 'percent' => 10], ['min' => 1, 'percent' => 50], ['min' => 5, 'percent' => 95]];
    expect(PriceBreaks::clean($breaks))->toBe([['min' => 5, 'percent' => 10], ['min' => 10, 'percent' => 20]])
        ->and(PriceBreaks::unit(6500, $breaks, 4))->toBe(6500)
        ->and(PriceBreaks::unit(6500, $breaks, 5))->toBe(5850)
        ->and(PriceBreaks::unit(6500, $breaks, 12))->toBe(5200);
});

it('takes the break off in the cart and on the order, counting every colour of the product', function () {
    ($this->in)(fn () => $this->brown->update(['stock' => 10]));
    $lines = [['variant' => $this->black->id, 'quantity' => 3], ['variant' => $this->brown->id, 'quantity' => 2], ['variant' => $this->cap->id, 'quantity' => 1]];

    $this->postJson("{$this->site}/cart/price", ['lines' => $lines])->assertOk()
        ->assertJsonPath('lines.0.unit_cents', 5850)->assertJsonPath('lines.0.was_cents', 6500)->assertJsonPath('lines.0.break_percent', 10)
        ->assertJsonPath('lines.1.photo', '/files/comb-brown.webp')
        ->assertJsonPath('lines.2.unit_cents', 12000) // other products aren't counted
        ->assertJsonPath('subtotal_cents', 5 * 5850 + 12000);
    $order = [['variant' => $this->black->id, 'quantity' => 5], ['variant' => $this->cap->id, 'quantity' => 1]];
    $this->postJson("{$this->site}/cart/checkout", ['lines' => $order, 'name' => 'Sipho', 'phone' => '082 555 0101', 'fulfilment' => 'collection', 'consent' => '1'])
        ->assertCreated()->assertJson(['total_cents' => 5 * 5850 + 12000]);
});

it('tells a shopper once, by email, when the sold-out colour is back', function () {
    Mail::fake();
    $this->postJson("{$this->site}/shop/back-in-stock", ['variant' => $this->brown->id, 'contact' => 'Thandi@Example.com'])->assertOk();
    $this->postJson("{$this->site}/shop/back-in-stock", ['variant' => $this->brown->id, 'contact' => 'thandi@example.com'])->assertOk(); // once
    $this->postJson("{$this->site}/shop/back-in-stock", ['variant' => $this->brown->id, 'contact' => '082 555 0101'])->assertOk();
    $this->postJson("{$this->site}/shop/back-in-stock", ['variant' => $this->brown->id, 'contact' => 'not a contact'])->assertStatus(422);
    ($this->in)(fn () => expect(StockAlert::query()->count())->toBe(2)
        ->and(StockAlert::query()->whereNotNull('phone')->value('phone'))->toBe('+27825550101'));

    ($this->in)(fn () => $this->brown->update(['stock' => 4]));
    Mail::assertSent(BackInStockMail::class, fn (BackInStockMail $m) => $m->hasTo('thandi@example.com') && $m->product === 'Barber comb (Brown)'
        && str_ends_with($m->link, '/shop/barber-comb'));
    ($this->in)(fn () => expect(StockAlert::query()->whereNull('notified_at')->whereNotNull('email')->count())->toBe(0));

    Mail::fake(); // sold out and back again: nobody is told twice
    ($this->in)(fn () => $this->brown->update(['stock' => 0]));
    ($this->in)(fn () => $this->brown->update(['stock' => 3]));
    Mail::assertNothingSent();
});

it('gives the product page its short description, breaks, colour values, photos per colour and related products', function () {
    $page = collect(($this->in)(fn () => app(ShopCatalog::class)->pages()))->firstWhere('slug', 'barber-comb');

    expect($page['summary'])->toBe('Strong, smooth teeth.')
        ->and($page['price_breaks'])->toBe([['min' => 5, 'percent' => 10]])
        ->and($page['variants'][0])->toMatchArray(['values' => ['Colour' => 'Black'], 'photo' => '/files/comb-black.webp', 'left' => null])
        ->and($page['variants'][1]['in_stock'])->toBeFalse()
        ->and(array_column($page['related'], 'slug'))->toBe(['cap']);
});
