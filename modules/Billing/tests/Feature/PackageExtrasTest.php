<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Billing\Mail\ClosedDataMail;
use Wurk\Billing\Models\BillingAccount;
use Wurk\Billing\Models\Payment;
use Wurk\Billing\Models\PaymentMethod;
use Wurk\Billing\Models\YearlyBonus;
use Wurk\Billing\Support\BillingSettings;
use Wurk\Billing\Support\Payments;
use Wurk\Credits\Contracts\CreditWallet;
use Wurk\Messaging\Support\ProviderSettings;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Plans\Contracts\PackageExtras;
use Wurk\Plans\Models\SubscriptionAddon;
use Wurk\Plans\Models\TenantSubscription;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Models\Tenant;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/*
 * Sprint 30b: pause instead of closing, one feature added to a package, a bonus for paying yearly, and what happens to
 * a closed business's data.
 */

beforeEach(function () {
    // A mid-month start: month-end arithmetic (a period ending on the 30th, then February) mustn't change the result.
    $this->travelTo(Carbon::create(2027, 3, 10, 9));
    app(ProviderSettings::class)->save('payments.paystack', 'paystack', ['public_key' => 'pk', 'secret_key' => 'sk_test'], [], true, null);
    app(BillingSettings::class)->setTrials(['card' => false, 'all_features' => false], null);
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $this->start = app(PackageCatalog::class)->create(['type' => 'self_managed', 'visibility' => 'public', 'key' => 'start', 'name' => 'Start', 'display_order' => 1,
        'monthly_price_cents' => 26000, 'yearly_price_cents' => 260000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 0, 'multi_branch' => false, 'max_branches' => 1,
        'custom_domain' => true, 'monthly_credits' => 50, 'referral_max_levels' => 7, 'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null,
        'modules' => ['website', 'bookings', 'chatbot', 'crm']], null);
    BillingAccount::query()->create(['tenant_id' => $this->glow->id, 'billing_email' => 'owner@glow.co.za', 'billing_name' => 'Glow Salon']);
    $id = (string) Str::ulid();
    PaymentMethod::query()->create(['id' => $id, 'tenant_id' => $this->glow->id, 'gateway' => 'paystack', 'authorization' => 'AUTH_1', 'signature' => 'SIG_1', 'brand' => 'Visa', 'last4' => '4081', 'expires' => '12/2030']);
    BillingAccount::query()->whereKey($this->glow->id)->update(['default_method_id' => $id]);
    $this->owner = $this->person();
    $this->member($this->owner, $this->glow);
    app(TenantContext::class)->run($this->glow, fn () => app(Team::class)->add($this->owner->id, 'Owner', 'owner'));
    // Paystack charges whatever it's asked for.
    Http::fake(['api.paystack.co/transaction/charge_authorization' => fn (HttpRequest $r) => Http::response(['status' => true, 'data' => [
        'id' => random_int(1, 99999), 'status' => 'success', 'amount' => $r['amount'], 'currency' => 'ZAR', 'reference' => $r['reference'],
        'authorization' => ['authorization_code' => 'AUTH_1', 'reusable' => true, 'signature' => 'SIG_1', 'brand' => 'visa', 'last4' => '4081', 'exp_month' => '12', 'exp_year' => '2030']]], 200)]);
    $this->onMonthly = function (string $period = 'monthly'): void {
        app(Catalog::class)->subscribe($this->glow->id, $this->start->id, $period, allowTrial: false);
        app(Catalog::class)->markPaid($this->glow->id, now(), $period === 'yearly' ? now()->addYear() : now()->addMonth());
    };
    $this->charged = fn (): array => Payment::query()->orderBy('created_at')->orderBy('id')->get()->map(fn (Payment $p) => [$p->purpose, $p->total_cents])->all();
});

it('pauses from the end of the paid month at R99, keeps the website, and carries on at the full price after', function () {
    ($this->onMonthly)();
    $end = TenantSubscription::query()->find($this->glow->id)->current_period_end;
    $this->actingAs($this->owner)->post($this->app('/glow-salon/settings/billing/pause'), ['months' => 2])->assertSessionHasNoErrors()->assertSessionHas('status');
    expect(app(Entitlements::class)->entitled($this->glow->id, 'bookings'))->toBeTrue(); // paid month still running

    $this->travelTo($end->copy()->subMinutes(10));
    $this->artisan('billing:renew')->assertSuccessful();
    $this->travelTo($end->copy()->addMinute());
    app(Entitlements::class)->flush();
    expect(($this->charged)())->toBe([['subscription', 9900]])
        ->and(app(Entitlements::class)->entitled($this->glow->id, 'bookings'))->toBeFalse()
        ->and(app(Entitlements::class)->entitled($this->glow->id, 'website'))->toBeTrue()
        ->and(app(Entitlements::class)->entitled($this->glow->id, 'chatbot'))->toBeTrue()
        ->and(app(TenantContext::class)->run($this->glow, fn () => app(CreditWallet::class)->balance()['allowance_milli']))->toBe(0); // no allowance in a paused month
    $this->flushSession(); // a month later: a fresh sign-in
    $this->actingAs($this->owner)->get($this->app('/glow-salon/settings/billing'))->assertInertia(fn (Assert $p) => $p->where('pause.on', true)->where('subscription.charge_total_cents', 9900));

    // Month 2: paused again; month 3: the package.
    foreach ([1, 2] as $m) {
        $this->travelTo($end->copy()->addMonthsNoOverflow($m)->subMinutes(10));
        $this->artisan('billing:renew')->assertSuccessful();
    }
    expect(array_column(($this->charged)(), 1))->toBe([9900, 9900, 29900])
        ->and(TenantSubscription::query()->find($this->glow->id)->current_period_end->isSameDay($end->copy()->addMonthsNoOverflow(3)))->toBeTrue();
    $this->travelTo($end->copy()->addMonthsNoOverflow(2)->addMinute());
    app(Entitlements::class)->flush();
    expect(app(Entitlements::class)->entitled($this->glow->id, 'bookings'))->toBeTrue();
});

it('resumes a pause early and charges the package straight away', function () {
    ($this->onMonthly)();
    $end = TenantSubscription::query()->find($this->glow->id)->current_period_end;
    app(Catalog::class)->pause($this->glow->id, 3, null);
    $this->travelTo($end->copy()->subMinutes(10));
    $this->artisan('billing:renew');
    $this->travelTo($end->copy()->addDays(5));

    $this->actingAs($this->owner)->get($this->app('/glow-salon'))->assertOk(); // the banner says how to resume
    $this->actingAs($this->owner)->post($this->app('/glow-salon/settings/billing/resume'))->assertSessionHas('status');
    $this->artisan('billing:renew');
    app(Entitlements::class)->flush();
    expect(array_column(($this->charged)(), 1))->toBe([9900, 29900])
        ->and(app(Entitlements::class)->entitled($this->glow->id, 'bookings'))->toBeTrue()
        ->and(TenantSubscription::query()->find($this->glow->id)->current_period_end->isSameDay(now()->addMonth()))->toBeTrue();
});

it('calls off a pause that hasn’t started, and refuses one a business can’t take', function () {
    ($this->onMonthly)();
    app(Catalog::class)->pause($this->glow->id, 1, null);
    $this->actingAs($this->owner)->post($this->app('/glow-salon/settings/billing/resume'));
    expect(TenantSubscription::query()->find($this->glow->id)->paused_from)->toBeNull();

    $this->actingAs($this->owner)->post($this->app('/glow-salon/settings/billing/pause'), ['months' => 4])->assertSessionHasErrors('months');
    TenantSubscription::query()->whereKey($this->glow->id)->update(['billing_period' => 'yearly']);
    $this->actingAs($this->owner)->post($this->app('/glow-salon/settings/billing/pause'), ['months' => 1])->assertSessionHasErrors(['months' => 'A yearly or pay-as-you-go package can’t be paused.']);
    TenantSubscription::query()->whereKey($this->glow->id)->update(['billing_period' => 'monthly', 'status' => 'trial']);
    $this->actingAs($this->owner)->post($this->app('/glow-salon/settings/billing/pause'), ['months' => 1])->assertSessionHasErrors('months');
    app(PackageExtras::class)->save([...app(PackageExtras::class)->all(), 'pause' => ['on' => false, 'monthly_cents' => 8609]], null);
    TenantSubscription::query()->whereKey($this->glow->id)->update(['status' => 'active']);
    $this->actingAs($this->owner)->post($this->app('/glow-salon/settings/billing/pause'), ['months' => 1])->assertSessionHasErrors(['months' => 'Pausing isn’t available at the moment.']);
});

it('adds one feature mid-month for the rest of the month, renews it with the package, and removes it at the end', function () {
    ($this->onMonthly)();
    $end = TenantSubscription::query()->find($this->glow->id)->current_period_end;
    $this->travelTo(now()->addDays(15));
    $this->actingAs($this->owner)->get($this->app('/glow-salon/settings/billing'))->assertInertia(fn (Assert $p) => $p
        ->where('addons', fn ($a) => collect($a)->firstWhere('module', 'shop')['monthly_total_cents'] === 13900 && ! collect($a)->contains('module', 'website')));

    $this->actingAs($this->owner)->post($this->app('/glow-salon/settings/billing/addons'), ['module' => 'shop'])->assertSessionHas('status');
    [$purpose, $total] = ($this->charged)()[0];
    expect($purpose)->toBe('addon')->and($total)->toBeGreaterThan(5500)->toBeLessThan(8500) // about half of R139
        ->and(app(Entitlements::class)->entitled($this->glow->id, 'shop'))->toBeTrue();

    $this->travelTo($end->copy()->subMinutes(10));
    $this->artisan('billing:renew');
    expect(($this->charged)()[1])->toBe(['subscription', 29900 + 13900]);

    $this->actingAs($this->owner)->delete($this->app('/glow-salon/settings/billing/addons/shop'))->assertSessionHas('status');
    expect(app(Entitlements::class)->entitled($this->glow->id, 'shop'))->toBeTrue(); // paid until the period ends
    $next = TenantSubscription::query()->find($this->glow->id)->current_period_end;
    $this->travelTo($next->copy()->subMinutes(10));
    $this->artisan('billing:renew');
    $this->travelTo($next->copy()->addMinute());
    app(Entitlements::class)->flush();
    expect(($this->charged)()[2])->toBe(['subscription', 29900])
        ->and(app(Entitlements::class)->entitled($this->glow->id, 'shop'))->toBeFalse();
});

it('adds a feature free during a trial and includes it in the first payment; never one the package has', function () {
    app(Catalog::class)->subscribe($this->glow->id, $this->start->id, 'monthly', allowTrial: true);
    $this->actingAs($this->owner)->post($this->app('/glow-salon/settings/billing/addons'), ['module' => 'loyalty'])->assertSessionHas('status');
    $this->actingAs($this->owner)->post($this->app('/glow-salon/settings/billing/addons'), ['module' => 'website'])->assertSessionHasErrors('module');
    expect(($this->charged)())->toBe([]);

    $this->travelTo(TenantSubscription::query()->find($this->glow->id)->trial_ends_at->copy()->subMinutes(30));
    $this->artisan('billing:trials');
    expect(($this->charged)())->toBe([['subscription', 29900 + 6900]]);
});

it('earns a free .co.za domain and a WURK-built website with every yearly payment; the owner claims it and WURK delivers it', function () {
    ($this->onMonthly)('yearly');
    app(Payments::class)->chargeSaved($this->glow->id, 'subscription', 260000, ['package' => 'start', 'period' => 'yearly']);
    app(Payments::class)->chargeSaved($this->glow->id, 'subscription', 260000, ['package' => 'start', 'period' => 'yearly']);
    expect(YearlyBonus::query()->count())->toBe(2); // one per yearly period
    YearlyBonus::query()->orderBy('period_start')->first()->update(['status' => 'done']);

    $this->actingAs($this->owner)->get($this->app('/glow-salon/settings/billing'))->assertInertia(fn (Assert $p) => $p->where('bonus.status', 'waiting')->where('yearlyBonusSite', true));
    $this->actingAs($this->owner)->post($this->app('/glow-salon/settings/billing/bonus'), ['domain' => 'glow salon.com', 'wants_build' => true])->assertSessionHasErrors('domain');
    $this->actingAs($this->owner)->post($this->app('/glow-salon/settings/billing/bonus'), ['domain' => 'GlowSalon.co.za', 'wants_build' => true])->assertSessionHas('status');

    $staff = $this->staffWithRole('finance', 'money@wurk.co.za');
    $this->actingAs($staff)->get($this->admin('/billing/bonuses'))->assertInertia(fn (Assert $p) => $p->where('bonuses.0.domain', 'glowsalon.co.za')->where('bonuses.0.status', 'requested'));
    $id = YearlyBonus::query()->where('status', 'requested')->value('id');
    $this->actingAs($staff)->put($this->admin('/billing/bonuses/'.$id.'/done'))->assertSessionHas('status');
    expect(YearlyBonus::query()->where('status', '!=', 'done')->count())->toBe(0);

    // Bonus AI credits too, when WURK offers them (none by default).
    $balance = fn () => app(TenantContext::class)->run($this->glow, fn () => app(CreditWallet::class)->balance());
    expect($balance()['balance_milli'] - $balance()['allowance_milli'])->toBe(0);
    app(PackageExtras::class)->save([...app(PackageExtras::class)->all(), 'yearly_bonus_credits' => 500], null);
    app(Payments::class)->chargeSaved($this->glow->id, 'subscription', 260000, ['package' => 'start', 'period' => 'yearly']);
    expect($balance()['balance_milli'] - $balance()['allowance_milli'])->toBe(500 * 1000);
});

it('keeps a closed business’s data 30 days, warns a week before, then removes it — unless WURK has switched that off', function () {
    Mail::fake();
    ($this->onMonthly)();
    app(Catalog::class)->cancel($this->glow->id, null);
    $this->travelTo(now()->addMonth()->addHour());
    $this->artisan('billing:trials'); // closes it
    $closedAt = TenantSubscription::query()->find($this->glow->id)->cancel_at;

    $this->actingAs($this->owner)->get($this->app('/glow-salon/settings/billing'))->assertInertia(fn (Assert $p) => $p->where('reason', 'closed')
        ->where('closed.keep_until', fn ($d) => $closedAt->copy()->addDays(30)->isSameDay($d)));
    $this->actingAs($this->owner)->get($this->app('/glow-salon/settings/your-data'))->assertOk(); // download it any time

    $this->travelTo($closedAt->copy()->addDays(22));
    $this->artisan('billing:closed-data');
    Mail::assertNothingSent();
    $this->travelTo($closedAt->copy()->addDays(24));
    $this->artisan('billing:closed-data');
    $this->artisan('billing:closed-data');
    Mail::assertSent(ClosedDataMail::class, 1);

    $this->travelTo($closedAt->copy()->addDays(31));
    app(PackageExtras::class)->save([...app(PackageExtras::class)->all(), 'closed' => ['keep_days' => 30, 'delete' => false]], null);
    $this->artisan('billing:closed-data');
    expect(Tenant::query()->find($this->glow->id)->status)->toBe('active'); // WURK switched removal off

    app(PackageExtras::class)->save([...app(PackageExtras::class)->all(), 'closed' => ['keep_days' => 30, 'delete' => true]], null);
    $this->artisan('billing:closed-data');
    expect(Tenant::query()->find($this->glow->id))->status->toBe('deleted')->purged_at->not->toBeNull();
});

it('lets WURK’s staff set the extras in rand including VAT', function () {
    $staff = $this->staffWithRole('finance', 'money@wurk.co.za');
    $this->actingAs($staff)->get($this->admin('/billing/settings'))->assertInertia(fn (Assert $p) => $p->where('extras.pause_rand', 99)->where('extras.addons.shop', 139));
    $this->actingAs($staff)->put($this->admin('/billing/extras'), ['pause_on' => true, 'pause_rand' => 99, 'addons' => ['shop' => 149],
        'yearly_bonus_site' => true, 'yearly_bonus_credits' => 1000, 'keep_days' => 60, 'delete' => true])->assertSessionHasErrors(['addons.shop' => 'R149 can’t be charged exactly once VAT is added. Try R147 or R151.']);
    $this->actingAs($staff)->put($this->admin('/billing/extras'), ['pause_on' => true, 'pause_rand' => 69, 'addons' => ['shop' => 199, 'loyalty' => null],
        'yearly_bonus_site' => false, 'yearly_bonus_credits' => 1000, 'keep_days' => 60, 'delete' => true])->assertSessionHasNoErrors();
    $e = app(PackageExtras::class)->all();
    expect($e['pause']['monthly_cents'])->toBe(6000)->and($e['addons'])->toBe(['shop' => 17304])
        ->and($e['yearly_bonus_credits'])->toBe(1000)->and($e['yearly_bonus_site'])->toBeFalse()->and($e['closed'])->toBe(['keep_days' => 60, 'delete' => true]);
});

it('moves add-ons already bought to HQ’s new price, from their next payment', function () {
    ($this->onMonthly)();
    $this->actingAs($this->owner)->post($this->app('/glow-salon/settings/billing/addons'), ['module' => 'shop'])->assertSessionHas('status');
    $staff = $this->staffWithRole('finance', 'money@wurk.co.za');
    $this->actingAs($staff)->put($this->admin('/billing/extras'), ['pause_on' => true, 'pause_rand' => 99, 'addons' => ['shop' => 99],
        'yearly_bonus_site' => true, 'yearly_bonus_credits' => 0, 'keep_days' => 60, 'delete' => true])
        ->assertSessionHas('status', 'Package extras saved. 1 add-on(s) already bought move to the new price from their next payment.');
    expect(SubscriptionAddon::query()->where('tenant_id', $this->glow->id)->sole()->monthly_cents)->toBe(8609);
});
