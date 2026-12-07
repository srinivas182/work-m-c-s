<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Billing\Mail\CashApprovalCodeMail;
use Wurk\Billing\Mail\CashReceiptMail;
use Wurk\Billing\Mail\EftSentMail;
use Wurk\Billing\Models\BillingAccount;
use Wurk\Billing\Models\CashPayment;
use Wurk\Billing\Models\Payment;
use Wurk\Payments\Models\PlatformPaymentAccount;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Models\TenantSubscription;
use Wurk\Security\Support\Settings;
use Wurk\Tenancy\Contracts\TenantContext;

/*
 * Sprint 90: until the payment gateways are live, businesses pay WURK by bank transfer. The owner sees WURK's bank
 * details and their reference, and says when they've paid. Finance records the transfer once it's in the account,
 * and a second approver confirms it, as for cash. Then the business is up to date.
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
    $this->approver = $this->staffWithRole('finance', 'approver@wurk.co.za');
    app(Settings::class)->setPlatform('cash_otp_recipients', [$this->clerk->id, $this->approver->id], null);
    $this->billing = $this->app('/glow-salon/settings/billing');
    $this->finance = $this->admin("/businesses/{$this->glow->id}/cash");
});

function wurkBankDetails(): void
{
    PlatformPaymentAccount::query()->create(['provider' => 'eft', 'mode' => 'live', 'active' => true, 'live_credentials' => ['instructions' => "WURK (Pty) Ltd\nFNB 62000000000, branch 250655"]]);
}

it('shows owners WURK’s bank details and their reference only once finance has saved them', function () {
    $this->actingAs($this->owner)->get($this->billing)->assertInertia(fn (Assert $p) => $p->where('wurkEft', null)->where('eftSent', null));
    $this->actingAs($this->owner)->post("{$this->billing}/eft-sent", ['amount' => '343.85'])->assertNotFound();

    wurkBankDetails();
    $this->actingAs($this->owner)->get($this->billing)->assertInertia(fn (Assert $p) => $p
        ->where('wurkEft', "WURK (Pty) Ltd\nFNB 62000000000, branch 250655")->where('reference', 'glow-salon')->where('payMethods', []));
});

it('tells finance when an owner says they’ve paid, and shows it until the transfer is approved', function () {
    wurkBankDetails();

    $this->actingAs($this->owner)->post("{$this->billing}/eft-sent", ['amount' => '343.85'])->assertSessionHas('status');
    Mail::assertSent(EftSentMail::class, fn (EftSentMail $m) => $m->hasTo('approver@wurk.co.za') && $m->amount === 'R343.85' && $m->reference === 'glow-salon');
    expect(BillingAccount::query()->find($this->glow->id)->billing_email)->not->toBe('') // created from the owner's details
        ->and(TenantSubscription::query()->find($this->glow->id)->status)->toBe('pending_payment'); // saying isn't paying
    $this->actingAs($this->owner)->get($this->billing)->assertInertia(fn (Assert $p) => $p->where('eftSent.total_cents', 34385));
    $this->actingAs($this->clerk)->get($this->finance)->assertInertia(fn (Assert $p) => $p->component('Billing::Admin/CashPayments')
        ->where('eftSent.total_cents', 34385)->where('reference', 'glow-salon')->where('eftReady', true));

    $this->actingAs($this->owner)->post("{$this->billing}/eft-sent", ['amount' => 'lots'])->assertSessionHasErrors('amount');
});

it('records a bank transfer, approves it with the other approver’s code, and brings the business up to date', function () {
    wurkBankDetails();
    $this->actingAs($this->owner)->post("{$this->billing}/eft-sent", ['amount' => '343.85']);

    $this->actingAs($this->clerk)->post($this->finance, ['method' => 'eft', 'purpose' => 'subscription', 'payer_name' => 'Glow Salon', 'receipt_number' => 'glow-salon'])->assertSessionHasNoErrors();
    $cash = CashPayment::query()->sole();
    expect($cash->method)->toBe('eft')->and(Payment::query()->sole()->gateway)->toBe('eft');
    $code = null;
    Mail::assertSent(CashApprovalCodeMail::class, function (CashApprovalCodeMail $m) use (&$code) {
        $code = $m->code;

        return $m->hasTo('approver@wurk.co.za') && $m->method === 'eft' && str_starts_with($m->envelope()->subject, 'Approve bank transfer');
    });
    Mail::assertNotSent(CashApprovalCodeMail::class, fn ($m) => $m->hasTo('clerk@wurk.co.za'));

    $this->actingAs($this->clerk)->post("{$this->finance}/{$cash->id}/approve", ['code' => $code])->assertSessionHas('status');
    expect(TenantSubscription::query()->find($this->glow->id)->status)->toBe('active')
        ->and(Payment::query()->sole()->status)->toBe('succeeded')
        ->and(BillingAccount::query()->find($this->glow->id)->eft_sent_at)->toBeNull();
    Mail::assertSent(CashReceiptMail::class, fn (CashReceiptMail $m) => $m->method === 'eft' && str_contains($m->render(), 'Paid by bank transfer, reference: glow-salon'));
});

it('still records cash at an office as before', function () {
    $this->actingAs($this->clerk)->post($this->finance, ['purpose' => 'subscription', 'payer_name' => 'Thandi', 'receipt_number' => 'RB-1'])->assertSessionHasNoErrors();
    expect(CashPayment::query()->sole()->method)->toBe('cash')->and(Payment::query()->sole()->gateway)->toBe('cash');
    $this->actingAs($this->clerk)->post($this->finance, ['method' => 'cheque', 'purpose' => 'subscription', 'payer_name' => 'T', 'receipt_number' => 'X'])->assertSessionHasErrors('method');
});
