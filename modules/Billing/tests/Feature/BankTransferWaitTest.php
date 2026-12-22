<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Billing\Models\BillingAccount;
use Wurk\Billing\Support\BillingSettings;
use Wurk\Billing\Support\BillingStatus;
use Wurk\Payments\Models\PlatformPaymentAccount;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Security\Support\Settings;
use Wurk\Tenancy\Contracts\TenantContext;

/*
 * 122.5: an owner who says they've paid WURK by bank transfer keeps working for a few days (HQ sets how many) while
 * WURK checks the bank, and HQ sees every transfer waiting, with a count next to the menu item.
 */

uses(InteractsWithIdentity::class, InteractsWithShards::class);

beforeEach(function () {
    Mail::fake();
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $package = app(PackageCatalog::class)->create([
        'key' => 'starter', 'name' => 'Starter', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 29900, 'yearly_price_cents' => 299000, 'trial_days' => 0, 'storage_mb' => 1024, 'staff_limit' => 3,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 100, 'referral_max_levels' => 7,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website'],
    ], null);
    app(Catalog::class)->subscribe($this->glow->id, $package->id, 'monthly', allowTrial: false);
    $this->owner = $this->person();
    $this->member($this->owner, $this->glow);
    app(TenantContext::class)->run($this->glow, fn () => app(Team::class)->add($this->owner->id, 'Owner', 'owner'));
    $this->clerk = $this->staffWithRole('finance', 'clerk@wurk.co.za');
    app(Settings::class)->setPlatform('cash_otp_recipients', [$this->clerk->id], null);
    PlatformPaymentAccount::query()->create(['provider' => 'eft', 'mode' => 'live', 'active' => true, 'live_credentials' => ['instructions' => 'WURK (Pty) Ltd, FNB 62000000000']]);
    $this->billing = $this->app('/glow-salon/settings/billing');
});

it('keeps the business open for the days HQ sets after the owner says they paid, then locks it again', function () {
    $status = app(BillingStatus::class);
    expect($status->needsPayment($this->glow->id))->toBeTrue();

    $this->actingAs($this->owner)->post("{$this->billing}/eft-sent", ['amount' => '299']);
    expect($status->needsPayment($this->glow->id))->toBeFalse();
    $this->actingAs($this->owner)->get($this->app('/glow-salon/contacts'))->assertOk(); // not sent back to Billing

    $this->travel(2)->days();
    $this->actingAs($this->owner)->post("{$this->billing}/eft-sent", ['amount' => '299']); // saying it again…
    $this->travel(2)->days();
    expect($status->needsPayment($this->glow->id))->toBeTrue(); // …doesn't stretch the 3 days
});

it('lets HQ switch the wait off', function () {
    $settings = app(BillingSettings::class);
    $settings->setDunning([...$settings->dunning(), 'eft_grace_days' => 0], null);
    $this->actingAs($this->owner)->post("{$this->billing}/eft-sent", ['amount' => '299']);

    expect(app(BillingStatus::class)->needsPayment($this->glow->id))->toBeTrue();
});

it('lists the transfers waiting for HQ with a count in the menu, and “not received” locks the business again', function () {
    $list = $this->admin('/billing/bank-transfers');
    $this->actingAs($this->clerk)->get($list)->assertInertia(fn (Assert $p) => $p->component('Billing::Admin/BankTransfers')->where('rows', [])
        ->where('navigation', fn ($nav) => collect($nav)->firstWhere('label', 'Bank payments to confirm')['count'] === null));

    $this->actingAs($this->owner)->post("{$this->billing}/eft-sent", ['amount' => '299']);
    $this->actingAs($this->clerk)->get($list)->assertInertia(fn (Assert $p) => $p
        ->where('rows.0.name', 'Glow Salon')->where('rows.0.reference', 'glow-salon')->where('rows.0.amount_cents', 29900)->where('graceDays', 3)
        ->where('navigation', fn ($nav) => collect($nav)->firstWhere('label', 'Bank payments to confirm')['count'] === 1));

    $this->actingAs($this->clerk)->post($this->admin("/billing/bank-transfers/{$this->glow->id}/not-received"))->assertSessionHas('status');
    expect(BillingAccount::query()->find($this->glow->id)->eft_sent_at)->toBeNull()
        ->and(app(BillingStatus::class)->needsPayment($this->glow->id))->toBeTrue();
});

it('is only for staff who record payments', function () {
    $this->actingAs($this->owner)->get($this->admin('/billing/bank-transfers'))->assertForbidden();
});
