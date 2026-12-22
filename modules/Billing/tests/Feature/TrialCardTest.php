<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Billing\Mail\TrialEndingMail;
use Wurk\Billing\Models\BillingAccount;
use Wurk\Billing\Models\Payment;
use Wurk\Billing\Models\PaymentMethod;
use Wurk\Billing\Support\BillingSettings;
use Wurk\Messaging\Support\ProviderSettings;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Plans\Models\TenantSubscription;
use Wurk\Tenancy\Contracts\TenantContext;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/*
 * Sprint 30: a card when the trial starts (Admin switch), the first charge's date and amount, a reminder 3 days before,
 * the first period charged when the trial ends, every feature during the trial, and cancelling before paying.
 */

beforeEach(function () {
    app(ProviderSettings::class)->save('payments.paystack', 'paystack', ['public_key' => 'pk', 'secret_key' => 'sk_test'], [], true, null);
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $base = ['type' => 'self_managed', 'visibility' => 'public', 'yearly_price_cents' => 260000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 0,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => true, 'monthly_credits' => 50, 'referral_max_levels' => 7, 'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null];
    $this->start = app(PackageCatalog::class)->create([...$base, 'key' => 'start', 'name' => 'Start', 'display_order' => 1, 'monthly_price_cents' => 26000, 'modules' => ['website', 'bookings']], null);
    app(PackageCatalog::class)->create([...$base, 'key' => 'pro', 'name' => 'Pro', 'display_order' => 3, 'monthly_price_cents' => 130348, 'modules' => ['website', 'bookings', 'shop', 'loyalty', 'multi-branch']], null);
    app(BillingSettings::class)->setTrials(['card' => true, 'all_features' => true], null);
    app(Catalog::class)->subscribe($this->glow->id, $this->start->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    BillingAccount::query()->create(['tenant_id' => $this->glow->id, 'billing_email' => 'owner@glow.co.za', 'billing_name' => 'Glow Salon']);
    $this->owner = $this->person();
    $this->member($this->owner, $this->glow);
    app(TenantContext::class)->run($this->glow, fn () => app(Team::class)->add($this->owner->id, 'Owner', 'owner'));
    $this->saveCard = function (): void {
        $id = (string) Str::ulid();
        PaymentMethod::query()->create(['id' => $id, 'tenant_id' => $this->glow->id, 'gateway' => 'paystack', 'authorization' => 'AUTH_1', 'signature' => 'SIG_1', 'brand' => 'Visa', 'last4' => '4081', 'expires' => '12/2030']);
        BillingAccount::query()->whereKey($this->glow->id)->update(['default_method_id' => $id]);
    };
});

it('starts the trial with a card when WURK asks for one: only Billing opens until it’s added, with the date and amount', function () {
    $this->actingAs($this->owner)->get($this->app('/glow-salon'))->assertRedirect(route('tenant.billing', ['tenant' => 'glow-salon']));
    $this->actingAs($this->owner)->get($this->app('/glow-salon/settings/billing'))->assertInertia(fn (Assert $p) => $p->component('Billing::Billing')
        ->where('reason', 'card')->where('trial.first_charge_cents', 29900)->where('trial.every_feature', true)
        ->where('trial.ends_at', fn ($at) => now()->addDays(14)->isSameDay($at)));

    ($this->saveCard)();
    $this->actingAs($this->owner)->get($this->app('/glow-salon'))->assertOk();

    // Switched off, or card payments not set up: as before.
    app(BillingSettings::class)->setTrials(['card' => false, 'all_features' => true], null);
    PaymentMethod::query()->delete();
    BillingAccount::query()->whereKey($this->glow->id)->update(['default_method_id' => null]);
    $this->actingAs($this->owner)->get($this->app('/glow-salon'))->assertOk();
});

it('lets a trial try every feature of the most complete package, then the chosen package decides', function () {
    $e = app(Entitlements::class);
    expect($e->entitled($this->glow->id, 'shop'))->toBeTrue()->and($e->entitled($this->glow->id, 'loyalty'))->toBeTrue();

    app(BillingSettings::class)->setTrials(['card' => true, 'all_features' => false], null);
    $e->flush();
    expect($e->entitled($this->glow->id, 'shop'))->toBeFalse();

    app(BillingSettings::class)->setTrials(['card' => true, 'all_features' => true], null);
    app(Catalog::class)->markPaid($this->glow->id, now(), now()->addMonth());
    $e->flush();
    expect($e->entitled($this->glow->id, 'shop'))->toBeFalse()->and($e->entitled($this->glow->id, 'bookings'))->toBeTrue();
});

it('reminds the owner 3 days before, once, with the date, amount and card', function () {
    Mail::fake();
    ($this->saveCard)();
    $this->artisan('billing:trials')->assertSuccessful();
    Mail::assertNothingSent(); // 14 days to go

    $this->travel(11)->days();
    $this->travel(1)->hours();
    $this->artisan('billing:trials')->assertSuccessful();
    $this->artisan('billing:trials')->assertSuccessful();
    Mail::assertSent(TrialEndingMail::class, 1);
    Mail::assertSent(TrialEndingMail::class, fn (TrialEndingMail $m) => $m->hasTo('owner@glow.co.za') && $m->amount === 'R299' && $m->card === 'Visa ending 4081'
        && str_contains($m->render(), 'Change or cancel before'));
});

it('charges the first period when the trial ends, once, and carries on from the trial’s last day', function () {
    ($this->saveCard)();
    Http::fake(['api.paystack.co/transaction/charge_authorization' => Http::response(['status' => true, 'data' => ['id' => 1, 'status' => 'success', 'amount' => 29900, 'currency' => 'ZAR',
        'authorization' => ['authorization_code' => 'AUTH_1', 'reusable' => true, 'signature' => 'SIG_1', 'brand' => 'visa', 'last4' => '4081', 'exp_month' => '12', 'exp_year' => '2030']]], 200)]);
    $ends = TenantSubscription::query()->find($this->glow->id)->trial_ends_at;

    $this->travelTo($ends->copy()->subMinutes(30));
    $this->artisan('billing:trials')->assertSuccessful();
    $this->artisan('billing:trials')->assertSuccessful();

    $sub = TenantSubscription::query()->find($this->glow->id);
    expect(Payment::query()->where('purpose', 'subscription')->count())->toBe(1)
        ->and(Payment::query()->value('total_cents'))->toBe(29900)
        ->and($sub->status)->toBe('active')
        ->and($sub->current_period_start->equalTo($ends))->toBeTrue()
        ->and($sub->current_period_end->isSameDay($ends->copy()->addMonth()))->toBeTrue();
});

it('leaves a trial without a card to "pay to carry on" when it ends', function () {
    app(BillingSettings::class)->setTrials(['card' => false, 'all_features' => true], null);
    $this->travelTo(TenantSubscription::query()->find($this->glow->id)->trial_ends_at->copy()->addMinute());
    $this->artisan('billing:trials')->assertSuccessful();

    expect(Payment::query()->count())->toBe(0);
    $this->actingAs($this->owner)->get($this->app('/glow-salon/settings/billing'))->assertInertia(fn (Assert $p) => $p->where('reason', 'trial_ended'));
});

it('cancels a trial before it’s paid: nothing charged, closes when the trial ends; keeping it undoes that', function () {
    ($this->saveCard)();
    Http::fake();
    $this->actingAs($this->owner)->post($this->app('/glow-salon/settings/billing/cancel'))->assertSessionHas('status', fn ($s) => str_contains($s, 'you won’t be charged again'));
    expect(TenantSubscription::query()->find($this->glow->id)->cancel_at)->not->toBeNull();

    $this->actingAs($this->owner)->post($this->app('/glow-salon/settings/billing/keep'));
    expect(TenantSubscription::query()->find($this->glow->id)->cancel_at)->toBeNull();
    $this->actingAs($this->owner)->post($this->app('/glow-salon/settings/billing/cancel'));

    $this->travelTo(TenantSubscription::query()->find($this->glow->id)->trial_ends_at->copy()->addMinutes(5));
    $this->artisan('billing:trials')->assertSuccessful();

    Http::assertNothingSent();
    expect(TenantSubscription::query()->find($this->glow->id)->status)->toBe('cancelled')
        ->and(app(Entitlements::class)->entitled($this->glow->id, 'website'))->toBeFalse();
    $this->actingAs($this->owner)->get($this->app('/glow-salon'))->assertRedirect(route('tenant.billing', ['tenant' => 'glow-salon']));
    $this->actingAs($this->owner)->get($this->app('/glow-salon/settings/billing'))->assertInertia(fn (Assert $p) => $p->where('reason', 'closed'));
});

it('lets WURK’s staff switch trial cards and every-feature trials', function () {
    $staff = $this->staffWithRole('finance', 'money@wurk.co.za');
    $this->actingAs($staff)->get($this->admin('/billing/settings'))->assertInertia(fn (Assert $p) => $p->where('trials', ['card' => true, 'all_features' => true, 'one_per_person' => true]));
    $this->actingAs($staff)->put($this->admin('/billing/trials'), ['card' => false, 'all_features' => false])->assertSessionHasNoErrors();
    expect(app(BillingSettings::class)->trials())->toBe(['card' => false, 'all_features' => false, 'one_per_person' => true]);
    $this->actingAs($staff)->put($this->admin('/billing/trials'), ['card' => false, 'all_features' => false, 'one_per_person' => false])->assertSessionHasNoErrors();
    expect(app(BillingSettings::class)->trials()['one_per_person'])->toBeFalse(); // 122.5: test servers
});
