<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Payments\Contracts\BusinessPayments;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Security\Contracts\PlatformSettings;
use Wurk\Shop\Mail\CartReminderMail;
use Wurk\Shop\Models\Cart;
use Wurk\Shop\Models\Order;
use Wurk\Shop\Models\Product;
use Wurk\Shop\Models\ShopSettings;
use Wurk\Shop\Models\Variant;
use Wurk\Shop\Support\ShopNumbers;
use Wurk\Tenancy\Contracts\TenantContext;

/*
 * Sprint 124: carts saved at checkout, up to three reminders for shoppers who agreed (the last with a one-off coupon,
 * 5% unless HQ or the owner says otherwise), "stop", the order that brings them back, and the shop's own numbers.
 */

uses(InteractsWithIdentity::class, InteractsWithShards::class);

beforeEach(function () {
    Mail::fake();
    $this->createShards(1);
    $this->shop = $this->createTenant('kasi-threads', name: 'Kasi Threads');
    $this->in = fn (callable $fn) => app(TenantContext::class)->run($this->shop, $fn);
    $p = app(PackageCatalog::class)->create([
        'key' => 'growth', 'name' => 'Growth', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 59900, 'yearly_price_cents' => 599000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 5,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 0, 'referral_max_levels' => 7,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'shop', 'marketing'],
    ], null);
    app(Catalog::class)->subscribe($this->shop->id, $p->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $this->owner = $this->person();
    $this->member($this->owner, $this->shop);
    ($this->in)(fn () => app(Team::class)->add($this->owner->id, 'Thabo', 'owner'));
    $this->tee = ($this->in)(function () {
        ShopSettings::query()->create(['tenant_id' => app(TenantContext::class)->id(), 'collection_address' => '12 Vilakazi St, Soweto']);
        app(BusinessPayments::class)->setUpEft('FNB Kasi Threads, 6200 0000 000');
        $tee = Product::query()->create(['name' => 'Kasi T-shirt', 'slug' => 'kasi-t-shirt', 'status' => 'published', 'options' => []]);

        return Variant::query()->create(['product_id' => $tee->id, 'price_cents' => 25000, 'stock' => 10]);
    });
    $this->site = 'http://kasi-threads.'.config('wurk.domains.root');
    $this->save = fn (array $extra = []) => $this->postJson("{$this->site}/cart/save", ['lines' => [['variant' => $this->tee->id, 'quantity' => 2]],
        'name' => 'Sipho', 'email' => 'sipho@example.com', 'phone' => '082 555 0101', 'remind' => true, 'source' => 'whatsapp', ...$extra])->assertOk()->json('token');
});

it('saves the cart once the shopper gives their details, and puts it back from the link on any device', function () {
    $token = ($this->save)();
    $again = ($this->save)(['token' => $token, 'lines' => [['variant' => $this->tee->id, 'quantity' => 3]]]);
    expect($again)->toBe($token);
    ($this->in)(fn () => expect(Cart::query()->sole())->subtotal_cents->toBe(75000)->source->toBe('whatsapp'));

    $this->getJson("{$this->site}/cart/saved/{$token}")->assertOk()->assertJsonPath('lines.0.quantity', 3);
    $this->getJson("{$this->site}/cart/saved/nope")->assertNotFound();
});

it('reminds after an hour, a day, and with a 5% one-off coupon after two days — then stops', function () {
    $token = ($this->save)();
    $this->artisan('shop:cart-reminders')->assertSuccessful();
    Mail::assertNothingSent(); // not yet

    $this->travel(61)->minutes();
    $this->artisan('shop:cart-reminders');
    Mail::assertSent(CartReminderMail::class, fn (CartReminderMail $m) => $m->hasTo('sipho@example.com') && $m->step === 1 && $m->code === null
        && str_contains($m->link, "/cart?resume={$token}") && str_contains($m->stop, "/cart/stop/{$token}") && $m->item === 'Kasi T-shirt');

    $this->travel(1)->days();
    $this->artisan('shop:cart-reminders');
    $this->travel(1)->days();
    $this->artisan('shop:cart-reminders');
    Mail::assertSent(CartReminderMail::class, 3);
    Mail::assertSent(CartReminderMail::class, fn (CartReminderMail $m) => $m->step === 3 && $m->percent === 5 && $m->code !== null
        && str_contains($m->link, "coupon={$m->code}"));
    $coupon = ($this->in)(fn () => DB::connection(app(TenantContext::class)->connectionName())->table('coupons')->where('tenant_id', $this->shop->id)->sole());
    expect((int) $coupon->value)->toBe(500)->and((int) $coupon->max_uses)->toBe(1);

    $this->travel(5)->days();
    $this->artisan('shop:cart-reminders');
    Mail::assertSent(CartReminderMail::class, 3); // never a fourth
});

it('uses HQ’s default coupon, the owner’s own, or none', function () {
    app(PlatformSettings::class)->set('shop_cart_coupon_percent', 8, null);
    $this->actingAs($this->owner)->get($this->app('/kasi-threads/shop/left-carts'))->assertInertia(fn (Assert $p) => $p->component('Shop::LeftCarts')
        ->where('reminders.default_percent', 8)->where('reminders.coupon_percent', null)->where('reminders.on', true));
    $this->actingAs($this->owner)->put($this->app('/kasi-threads/shop/left-carts/reminders'), ['on' => true, 'coupon_percent' => 0])->assertSessionHas('status');
    ($this->save)();
    $this->travel(3)->days();
    foreach (range(1, 3) as $_) {
        $this->artisan('shop:cart-reminders');
        $this->travel(1)->days();
    }
    Mail::assertNotSent(CartReminderMail::class, fn (CartReminderMail $m) => $m->code !== null);
});

it('never reminds without permission, after “stop”, or once they ordered — and counts the order as brought back', function () {
    ($this->save)(['remind' => false]);
    $token = ($this->save)(['token' => null, 'email' => 'thandi@example.com', 'remind' => true]);
    $stopped = ($this->save)(['token' => null, 'email' => 'zola@example.com']);
    $this->get("{$this->site}/cart/stop/{$stopped}")->assertOk()->assertSee('no more cart reminders');

    $this->travel(61)->minutes();
    $this->artisan('shop:cart-reminders');
    Mail::assertSent(CartReminderMail::class, 1);
    Mail::assertSent(CartReminderMail::class, fn ($m) => $m->hasTo('thandi@example.com'));

    $this->postJson("{$this->site}/cart/checkout", ['lines' => [['variant' => $this->tee->id, 'quantity' => 2]], 'name' => 'Thandi', 'phone' => '082 555 0102',
        'fulfilment' => 'collection', 'consent' => '1', 'cart' => $token])->assertCreated();
    ($this->in)(function () use ($token) {
        $cart = Cart::query()->where('token', $token)->sole();
        expect($cart->recovered)->toBeTrue()->and(Order::query()->sole())->cart_id->toBe($cart->id)->source->toBe('whatsapp');
    });
    $this->travel(1)->days();
    $this->artisan('shop:cart-reminders');
    Mail::assertSent(CartReminderMail::class, 1); // ordered: no more

    $this->actingAs($this->owner)->get($this->app('/kasi-threads/shop/left-carts'))->assertInertia(fn (Assert $p) => $p
        ->where('summary.recovered', 1)->where('summary.left', 2)
        ->where('carts', fn ($c) => collect($c)->firstWhere('recovered', true)['items'] === ['2 × Kasi T-shirt']));
});

it('counts views, adds, checkouts, orders, sales and sources for the shop’s numbers', function () {
    $this->postJson("{$this->site}/shop/event", ['type' => 'visit', 'source' => 'whatsapp'])->assertNoContent();
    $this->postJson("{$this->site}/shop/event", ['type' => 'visit', 'source' => 'made-up'])->assertNoContent();
    foreach (['view', 'view', 'add'] as $type) {
        $this->postJson("{$this->site}/shop/event", ['type' => $type, 'slug' => 'kasi-t-shirt'])->assertNoContent();
    }
    $token = ($this->save)();
    $this->postJson("{$this->site}/cart/checkout", ['lines' => [['variant' => $this->tee->id, 'quantity' => 1]], 'name' => 'Sipho', 'phone' => '082 555 0101',
        'fulfilment' => 'collection', 'consent' => '1', 'cart' => $token])->assertCreated();
    ($this->in)(fn () => Order::query()->sole()->update(['status' => 'paid', 'paid_at' => now()]));

    $report = ($this->in)(fn () => app(ShopNumbers::class)->report(30));
    expect($report['now'])->toMatchArray(['views' => 2, 'adds' => 1, 'checkouts' => 1, 'orders' => 1, 'paid' => 1, 'revenue_cents' => 25000])
        ->and(collect($report['sources'])->pluck('visits', 'source')->all())->toMatchArray(['whatsapp' => 1, 'other' => 1])
        ->and(collect($report['sources'])->firstWhere('source', 'whatsapp'))->toMatchArray(['orders' => 1, 'revenue_cents' => 25000])
        ->and($report['products'][0])->toMatchArray(['views' => 2, 'adds' => 1, 'orders' => 1]);

    $this->actingAs($this->owner)->get($this->app('/kasi-threads/shop/numbers'))->assertInertia(fn (Assert $p) => $p->component('Shop::ShopNumbers')
        ->where('report.now.paid', 1)->where('report.products.0.name', 'Kasi T-shirt'));
});

it('shows HQ every business that sells', function () {
    ($this->in)(fn () => app(ShopNumbers::class)->bump('views', null, 3));
    $hq = $this->staffWithRole('super-admin', 'hq@wurk.co.za');
    $this->actingAs($hq)->get($this->admin('/shops'))->assertInertia(fn (Assert $p) => $p->component('Shop::Admin/ShopsOverview')
        ->where('totals.shops', 1)->where('rows.0.name', 'Kasi Threads')->where('rows.0.views', 3));
});
