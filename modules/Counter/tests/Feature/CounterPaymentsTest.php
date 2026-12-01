<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Counter\Models\CounterCharge;
use Wurk\Counter\Models\CounterSettings;
use Wurk\Money\Support\MoneyBook;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Sales\Models\Sale;
use Wurk\Tenancy\Contracts\TenantContext;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 40: SnapScan and Zapper QR codes for the exact amount at the counter, confirmed by the provider, counted in the cash-up. */

beforeEach(function () {
    Mail::fake();
    $this->travelTo(CarbonImmutable::parse('2027-05-04 10:00', 'Africa/Johannesburg'));
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $this->glow->forceFill(['timezone' => 'Africa/Johannesburg'])->save();
    $p = app(PackageCatalog::class)->create([
        'key' => 'grow', 'name' => 'Grow', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 69900, 'yearly_price_cents' => 699000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 5,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 0, 'referral_max_levels' => 7,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'crm', 'money'],
    ], null);
    app(Catalog::class)->subscribe($this->glow->id, $p->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $this->in = fn (callable $f) => app(TenantContext::class)->run($this->glow, $f);
    $this->owner = $this->person();
    $this->member($this->owner, $this->glow);
    ($this->in)(fn () => app(Team::class)->add($this->owner->id, 'Zodwa', 'owner'));
    $this->settings = $this->app('/glow-salon/settings/counter');
    $this->charges = $this->app('/glow-salon/counter/charges');
    $this->sales = $this->app('/glow-salon/sales');
    $this->sale = fn (array $extra = []) => $this->actingAs($this->owner)->post($this->sales, ['name' => 'Sipho', 'phone' => '0821234567', 'amount' => '350.00', 'method' => 'qr', ...$extra]);
});

it('keeps the business’s keys encrypted and never sends them back', function () {
    $this->actingAs($this->owner)->put($this->settings, ['snapscan_code' => 'glowsalon', 'snapscan_key' => 'snap-secret', 'tap_partner' => 'yoco'])->assertSessionHas('status');
    $raw = ($this->in)(fn () => DB::connection(app(TenantContext::class)->connectionName())->table('counter_settings')->value('snapscan_key'));
    expect($raw)->not->toContain('snap-secret')->and(($this->in)(fn () => CounterSettings::query()->sole()->snapscan_key))->toBe('snap-secret');
    $this->actingAs($this->owner)->get($this->settings)->assertInertia(fn (Assert $p) => $p->component('Counter::Settings')
        ->where('settings.has_snapscan_key', true)->missing('settings.snapscan_key')->where('ready', ['snapscan']));
    $this->actingAs($this->owner)->put($this->settings, ['snapscan_code' => 'glowsalon', 'snapscan_key' => '', 'tap_partner' => 'yoco']); // blank keeps it
    expect(($this->in)(fn () => CounterSettings::query()->sole()->snapscan_key))->toBe('snap-secret');
    $this->actingAs($this->owner)->get($this->sales)->assertInertia(fn (Assert $p) => $p->where('counter.tap', 'Yoco')->where('counter.providers.0.key', 'snapscan'));
});

it('shows a SnapScan code for the exact amount, records the sale once SnapScan confirms it, and counts it in the cash-up', function () {
    $this->actingAs($this->owner)->put($this->settings, ['snapscan_code' => 'glowsalon', 'snapscan_key' => 'snap-secret']);
    $paid = false;
    Http::fake(['pos.snapscan.io/merchant/api/v1/payments*' => function (HttpRequest $r) use (&$paid) {
        expect($r->hasHeader('Authorization', 'Basic '.base64_encode('snap-secret:')))->toBeTrue();
        parse_str((string) parse_url($r->url(), PHP_URL_QUERY), $q);

        return Http::response($paid ? [['id' => 7, 'status' => 'completed', 'totalAmount' => 36000, 'tipAmount' => 1000, 'requiredAmount' => 35000, 'merchantReference' => $q['merchantReference']]] : []);
    }]);

    ($this->sale)()->assertSessionHasErrors('method'); // set up: the provider has to confirm it
    $c = $this->actingAs($this->owner)->postJson($this->charges, ['provider' => 'snapscan', 'amount' => '350.00'])->assertCreated()
        ->assertJsonPath('confirms', true)->json();
    $charge = ($this->in)(fn () => CounterCharge::query()->findOrFail($c['id']));
    expect($charge->code)->toBe('https://pos.snapscan.io/qr/glowsalon?id='.$charge->reference.'&amount=35000&strict=true')->and($c['qr'])->toStartWith('data:image/svg+xml;base64,');

    $this->actingAs($this->owner)->getJson($this->charges.'/'.$c['id'])->assertJsonPath('status', 'pending');
    ($this->sale)(['charge_id' => $c['id']])->assertSessionHasErrors('charge_id');
    $this->actingAs($this->owner)->postJson($this->charges.'/'.$c['id'].'/confirm')->assertUnprocessable(); // SnapScan confirms, not staff
    $paid = true;
    $this->actingAs($this->owner)->getJson($this->charges.'/'.$c['id'])->assertJsonPath('status', 'paid');

    ($this->sale)(['charge_id' => $c['id'], 'amount' => '300.00'])->assertSessionHasErrors('amount');
    ($this->sale)(['charge_id' => $c['id']])->assertSessionHas('status', 'Sale recorded.');
    ($this->sale)(['charge_id' => $c['id']])->assertSessionHasErrors('charge_id'); // once
    $sale = ($this->in)(fn () => Sale::query()->sole());
    expect($sale->method)->toBe('qr')->and(($this->in)(fn () => CounterCharge::query()->sole()->claimed_id))->toBe($sale->id)
        ->and(($this->in)(fn () => app(MoneyBook::class)->expected('2027-05-04'))['qr'])->toBe(35000);
});

it('lets staff confirm from the customer’s phone when there is no API key', function () {
    $this->actingAs($this->owner)->put($this->settings, ['snapscan_code' => 'glowsalon']);
    Http::fake();
    $c = $this->actingAs($this->owner)->postJson($this->charges, ['provider' => 'snapscan', 'amount' => '350'])->assertJsonPath('confirms', false)->json();
    $this->actingAs($this->owner)->postJson($this->charges.'/'.$c['id'].'/confirm')->assertJsonPath('status', 'paid');
    ($this->sale)(['charge_id' => $c['id']])->assertSessionHas('status');
    Http::assertNothingSent();
});

it('makes a Zapper invoice code and confirms it from Zapper’s payments', function () {
    $this->actingAs($this->owner)->put($this->settings, ['zapper_merchant_id' => 1234, 'zapper_site_id' => 56, 'zapper_token' => 'zap-token']);
    $paid = false;
    Http::fake([
        'api.zapper.com/business/api/v1/merchants/1234/sites/56/invoices' => Http::response('https://zapper.com/lc?tcv=abc', 200, ['reference' => 'inv-9']),
        'apps.zapper.com/api/v1/merchants/1234/payments*' => function () use (&$paid) {
            $ref = CounterCharge::query()->withoutGlobalScopes()->value('reference');

            return Http::response($paid ? [['paymentStatus' => 'Success', 'invoiceExternalReference' => $ref, 'invoicedAmount' => 35000]] : []);
        },
    ]);
    $c = $this->actingAs($this->owner)->postJson($this->charges, ['provider' => 'zapper', 'amount' => '350'])->assertCreated()->json();
    Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), '/invoices') && $r['amount'] === 35000 && $r['currencyISOCode'] === 'ZAR' && $r->hasHeader('Authorization', 'Bearer zap-token'));
    expect(($this->in)(fn () => CounterCharge::query()->sole()->only(['code', 'provider_ref'])))->toBe(['code' => 'https://zapper.com/lc?tcv=abc', 'provider_ref' => 'inv-9']);
    $this->actingAs($this->owner)->getJson($this->charges.'/'.$c['id'])->assertJsonPath('status', 'pending');
    $paid = true;
    $this->actingAs($this->owner)->getJson($this->charges.'/'.$c['id'])->assertJsonPath('status', 'paid');
});

it('says when a provider isn’t set up, and records a QR sale on staff’s word when none is', function () {
    $this->actingAs($this->owner)->postJson($this->charges, ['provider' => 'zapper', 'amount' => '350'])->assertJsonValidationErrors('provider');
    ($this->sale)()->assertSessionHas('status', 'Sale recorded.');
});
