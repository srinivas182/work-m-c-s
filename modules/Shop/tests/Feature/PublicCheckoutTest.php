<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Support\InteractsWithShards;
use Wurk\Payments\Contracts\BusinessPaymentReceived;
use Wurk\Payments\Contracts\BusinessPayments;
use Wurk\Payments\Models\PaymentAccount;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Shop\Mail\OrderPlacedMail;
use Wurk\Shop\Models\Order;
use Wurk\Shop\Models\Product;
use Wurk\Shop\Models\ShopSettings;
use Wurk\Shop\Models\Variant;
use Wurk\Tenancy\Contracts\TenantContext;

uses(InteractsWithShards::class);

beforeEach(function () {
    $this->createShards(1);
    $this->shop = $this->createTenant('kasi-threads', name: 'Kasi Threads');
    $this->ctx = app(TenantContext::class);
    $this->in = fn (callable $fn) => $this->ctx->run($this->shop, $fn);
    $this->entitle = function () {
        $p = app(PackageCatalog::class)->create([
            'key' => 'growth', 'name' => 'Growth', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
            'monthly_price_cents' => 59900, 'yearly_price_cents' => 599000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 5,
            'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 0, 'referral_max_levels' => 7,
            'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'shop', 'chatbot', 'loyalty', 'reviews', 'money', 'shifts', 'customer-portal', 'reports'],
        ], null);
        app(Catalog::class)->subscribe($this->shop->id, $p->id, 'monthly', allowTrial: true);
        app(Entitlements::class)->flush();
    };
    [$this->tee, $this->cap] = ($this->in)(function () {
        ShopSettings::query()->create(['tenant_id' => app(TenantContext::class)->id(), 'collection_address' => '12 Vilakazi St, Soweto']);
        app(BusinessPayments::class)->setUpEft("FNB Kasi Threads\nAccount 6200 0000 000, branch 250655");
        $tee = Product::query()->create(['name' => 'Kasi T-shirt', 'slug' => 'kasi-t-shirt', 'status' => 'published', 'options' => []]);
        $cap = Product::query()->create(['name' => 'Cap', 'slug' => 'cap', 'status' => 'published', 'options' => []]);

        return [Variant::query()->create(['product_id' => $tee->id, 'price_cents' => 25000, 'stock' => 1]), Variant::query()->create(['product_id' => $cap->id, 'price_cents' => 12000, 'stock' => null])];
    });
    $this->site = 'http://kasi-threads.'.config('wurk.domains.root');
    $this->order = ['lines' => [['variant' => $this->tee->id, 'quantity' => 1]], 'name' => 'Sipho', 'phone' => '082 555 0101', 'fulfilment' => 'collection', 'consent' => '1'];
});

it('isn’t there without the shop', function () {
    $this->postJson("{$this->site}/cart/price", ['lines' => []])->assertNotFound();
});

it('re-prices the cart with today’s prices, dropping what’s no longer for sale', function () {
    ($this->entitle)();
    ($this->in)(function () {
        $this->tee->update(['price_cents' => 22000]);
        Product::query()->where('slug', 'cap')->update(['status' => 'draft']);
    });
    $this->postJson("{$this->site}/cart/price", ['lines' => [['variant' => $this->tee->id, 'quantity' => 1], ['variant' => $this->cap->id, 'quantity' => 2]]])
        ->assertOk()->assertJsonCount(1, 'lines')->assertJsonPath('lines.0.unit_cents', 22000)->assertJsonPath('subtotal_cents', 22000)
        ->assertJsonPath('checkout.available', true)->assertJsonPath('checkout.collection_address', '12 Vilakazi St, Soweto');
});

it('places the order, and its signed page says what was ordered and how to pay', function () {
    ($this->entitle)();
    $res = $this->postJson("{$this->site}/cart/checkout", $this->order)->assertCreated()->assertJson(['number' => 1001, 'total_cents' => 25000]);
    $this->get($res->json('order_url'))->assertOk()->assertSee('Order #1001')->assertSee('Waiting for payment')
        ->assertSee('1 × Kasi T-shirt')->assertSee('R250.00')->assertSee('Account 6200 0000 000', false)->assertSee('as your reference', false)->assertSee('12 Vilakazi St, Soweto');
    $this->get($res->json('order_url').'x')->assertForbidden();
    // Sprint 113 (P-11): back from Paystack, which adds its own details to the address — still the order, not a 403.
    $this->get($res->json('order_url').'&trxref=T123&reference=T123')->assertOk()->assertSee('Order #1001');

    $this->postJson("{$this->site}/cart/checkout", $this->order)->assertStatus(409)->assertJson(['message' => 'Kasi T-shirt has just sold out.']);
});

it('emails the customer their order, how to pay and the link', function () {
    Mail::fake();
    ($this->entitle)();
    $url = $this->postJson("{$this->site}/cart/checkout", [...$this->order, 'email' => 'sipho@example.com'])->assertCreated()->json('order_url');
    Mail::assertSent(OrderPlacedMail::class, fn ($m) => $m->hasTo('sipho@example.com') && $m->number === 1001
        && $m->lines === ['1 × Kasi T-shirt — R250.00'] && $m->total === 'R250.00' && str_contains((string) $m->howToPay, '6200 0000 000') && $m->link === $url);
});

describe('paying by card', function () {
    beforeEach(function () {
        ($this->entitle)();
        ($this->in)(fn () => PaymentAccount::query()->create(['provider' => 'yoco', 'mode' => 'test', 'test_credentials' => ['secret_key' => 'sk_test_x'], 'webhook_secret' => 'whsec_eA==']));
        // One set of stubs that read the current state (stubs added later never win).
        $this->yocoState = ['status' => 200, 'state' => 'completed'];
        Http::fake([
            'payments.yoco.com/api/checkouts' => fn () => Http::response(['id' => 'ch_9', 'redirectUrl' => 'https://c.yoco.com/checkout/ch_9'], $this->yocoState['status']),
            'payments.yoco.com/api/checkouts/ch_9' => fn () => Http::response(['id' => 'ch_9', 'status' => $this->yocoState['state'], 'amount' => 25000]),
            'payments.yoco.com/api/checkouts/ch_9/refund' => Http::response(['status' => 'succeeded']),
        ]);
        $this->yoco = function (int $status = 200, string $state = 'completed') {
            $this->yocoState = ['status' => $status, 'state' => $state];
        };
        $this->stock = fn () => ($this->in)(fn () => $this->tee->refresh()->stock);
    });

    it('offers card and EFT, and takes the stock while the customer pays', function () {
        ($this->yoco)(state: 'created');
        $this->postJson("{$this->site}/cart/price", ['lines' => []])->assertJsonPath('checkout.card', true)->assertJsonPath('checkout.offline', true);
        $res = $this->postJson("{$this->site}/cart/checkout", [...$this->order, 'payment' => 'card'])->assertCreated()->assertJson(['pay_url' => 'https://c.yoco.com/checkout/ch_9']);
        expect(($this->stock)())->toBe(0);
        ($this->in)(fn () => expect(Order::query()->sole()->hold_expires_at->diffInMinutes(now(), true))->toBeLessThanOrEqual(15.0));
        $this->get($res->json('order_url'))->assertSee('Waiting for payment'); // Yoco says not paid yet
    });

    it('confirms the order when the customer comes back paid', function () {
        ($this->yoco)();
        $url = $this->postJson("{$this->site}/cart/checkout", [...$this->order, 'payment' => 'card'])->json('order_url');
        $this->get($url)->assertOk()->assertSee('Paid — thank you');
        ($this->in)(fn () => expect(Order::query()->sole()->status)->toBe('paid'));
        expect(DB::table('shop_holds')->count())->toBe(0);
    });

    it('gives the stock straight back if card payment can’t start', function () {
        ($this->yoco)(status: 500);
        $this->postJson("{$this->site}/cart/checkout", [...$this->order, 'payment' => 'card'])->assertStatus(503)
            ->assertJson(['message' => 'Card payment isn’t available right now. Please try again shortly, or contact us.']);
        expect(($this->stock)())->toBe(1);
    });

    it('refunds a payment that arrives after the stock hold expired', function () {
        ($this->yoco)(state: 'created');
        $this->postJson("{$this->site}/cart/checkout", [...$this->order, 'payment' => 'card']);
        $this->travel(16)->minutes();
        $this->artisan('shop:expire-orders')->expectsOutput('1 order(s) expired.');
        ($this->yoco)(); // now Yoco says it was paid
        $id = ($this->in)(fn () => Order::query()->sole()->id);
        event(new BusinessPaymentReceived($this->shop->id, 'shop-'.$id));
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/ch_9/refund'));
        ($this->in)(fn () => expect(Order::query()->sole()->status)->toBe('expired'));
    });
});
