<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Billing\Contracts\ServiceStatus;
use Wurk\Billing\Gateways\GatewayResult;
use Wurk\Billing\Mail\TrialNoticeMail;
use Wurk\Billing\Models\BillingAccount;
use Wurk\Billing\Support\BillingSettings;
use Wurk\Billing\Support\Payments;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Tenancy\Contracts\TenantContext;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/*
 * Sprint 66: after a free trial that isn't paid for — a countdown in the last 3 days, the back office opens only
 * Billing when it ends, the website is paused a week later (name and "temporarily unavailable", nothing else), the
 * business closes after 30 days; the owner is told once at each step; paying brings everything back at once.
 */

beforeEach(function () {
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $base = ['type' => 'self_managed', 'visibility' => 'public', 'yearly_price_cents' => 260000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 0,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => true, 'monthly_credits' => 50, 'referral_max_levels' => 7, 'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null];
    $start = app(PackageCatalog::class)->create([...$base, 'key' => 'start', 'name' => 'Start', 'display_order' => 1, 'monthly_price_cents' => 26000, 'modules' => ['website', 'bookings']], null);
    app(BillingSettings::class)->setTrials(['card' => false, 'all_features' => false], null);
    app(Catalog::class)->subscribe($this->glow->id, $start->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    BillingAccount::query()->create(['tenant_id' => $this->glow->id, 'billing_email' => 'owner@glow.co.za', 'billing_name' => 'Glow Salon']);
    $this->owner = $this->person();
    $this->member($this->owner, $this->glow);
    app(TenantContext::class)->run($this->glow, fn () => app(Team::class)->add($this->owner->id, 'Owner', 'owner'));
    $this->site = 'http://glow-salon.'.config('wurk.domains.root').'/';
    $this->onHold = fn (): bool => app(ServiceStatus::class)->websiteOnHold($this->glow->id);
});

it('counts down the last 3 days on every page, then opens only Billing, with when the website pauses', function () {
    $this->actingAs($this->owner)->get($this->app('/glow-salon'))->assertOk()->assertInertia(fn (Assert $p) => $p->where('banner', null));

    $this->travel(12)->days();
    $this->actingAs($this->owner)->get($this->app('/glow-salon'))->assertOk()
        ->assertInertia(fn (Assert $p) => $p->where('banner.tone', 'warning')->where('banner.message', fn ($m) => str_starts_with($m, 'Your free trial ends in 2 days.')));

    $this->travel(3)->days();
    $this->actingAs($this->owner)->get($this->app('/glow-salon'))->assertRedirect(route('tenant.billing', ['tenant' => 'glow-salon']))->assertSessionHas('warning');
    $this->actingAs($this->owner)->get($this->app('/glow-salon/settings/billing'))->assertInertia(fn (Assert $p) => $p->where('reason', 'trial_ended')
        ->where('website.paused', false)->where('website.pauses_at', fn ($at) => now()->addDays(6)->isSameDay($at)));
    expect(($this->onHold)())->toBeFalse();
});

it('pauses the website a week after the trial: only the name and “temporarily unavailable”, then it comes back when paid', function () {
    $this->get($this->site)->assertOk(); // "coming soon" until something is published: live, not paused

    $this->travel(14 + 7)->days();
    $this->travel(1)->hours();
    $page = $this->get($this->site)->assertStatus(503)->assertHeader('Retry-After', '86400')->assertHeader('Cache-Control', 'no-store, private');
    $page->assertSee('Glow Salon')->assertSee('This website is temporarily unavailable')->assertDontSee('tel:')->assertDontSee('wa.me')
        ->assertDontSee('trial')->assertDontSee('pay', false);
    $this->get($this->site.'services')->assertStatus(503); // every address

    $this->actingAs($this->owner)->get($this->app('/glow-salon/settings/billing'))->assertInertia(fn (Assert $p) => $p->where('website.paused', true)->where('website.missed', 1)); // the visit just above, counted

    // Paid: back on the next visit.
    $payments = app(Payments::class);
    $payment = $payments->create($this->glow->id, 'subscription', 26000, ['package' => 'start', 'period' => 'monthly'], 'paystack');
    $payments->settle($payment->reference, new GatewayResult('succeeded', $payment->total_cents, 'ZAR', 'g1'));
    $this->get($this->site)->assertOk();
});

it('tells the owner once on the last day, when the website pauses and when the business closes after 30 days', function () {
    Mail::fake();
    $this->travel(13)->days();
    $this->travel(1)->hours();
    $this->artisan('billing:trials')->assertSuccessful();
    $this->artisan('billing:trials')->assertSuccessful();
    Mail::assertSent(TrialNoticeMail::class, fn (TrialNoticeMail $m) => $m->kind === 'last_day' && $m->hasTo('owner@glow.co.za') && $m->amount === 'R299');
    Mail::assertSent(TrialNoticeMail::class, 1);

    $this->travel(8)->days();
    $this->artisan('billing:trials')->assertSuccessful();
    $this->artisan('billing:trials')->assertSuccessful();
    Mail::assertSent(TrialNoticeMail::class, fn (TrialNoticeMail $m) => $m->kind === 'held' && str_contains($m->render(), "can't book, order or find your number"));
    Mail::assertSent(TrialNoticeMail::class, 2);
    expect(app(Catalog::class)->subscriptionOf($this->glow->id)['status'])->toBe('trial');

    $this->travel(23)->days();
    $this->artisan('billing:trials')->assertSuccessful();
    Mail::assertSent(TrialNoticeMail::class, fn (TrialNoticeMail $m) => $m->kind === 'closed');
    Mail::assertSent(TrialNoticeMail::class, 3);
    expect(app(Catalog::class)->subscriptionOf($this->glow->id)['status'])->toBe('cancelled')
        ->and(app(Catalog::class)->closedBusinesses()[0]['closed_at'])->toStartWith(now()->toDateString()); // kept from today, not the trial's end
    $this->get($this->site)->assertStatus(503);
});

it('never pauses or closes a business whose card pays when the trial ends', function () {
    Mail::fake();
    app(Catalog::class)->markPaid($this->glow->id, now()->addDays(14), now()->addDays(14)->addMonth());
    $this->travel(40)->days();
    $this->artisan('billing:trials')->assertSuccessful();
    Mail::assertNotSent(TrialNoticeMail::class);
    expect(($this->onHold)())->toBeFalse();
});
