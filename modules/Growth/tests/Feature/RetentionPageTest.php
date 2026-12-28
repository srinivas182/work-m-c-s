<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Campaigns\Support\Journeys;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Reviews\Support\Reviews;
use Wurk\Tenancy\Contracts\TenantContext;

/* Sprint 121.1: "Bring customers back" — every way to keep customers coming, on one page, for what the package includes. */

uses(InteractsWithIdentity::class, InteractsWithShards::class);

beforeEach(function () {
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $p = app(PackageCatalog::class)->create([
        'key' => 'growth', 'name' => 'Growth', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 59900, 'yearly_price_cents' => 599000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 5,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 0, 'referral_max_levels' => 7,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'bookings', 'marketing', 'loyalty', 'reviews', 'money'],
    ], null);
    app(Catalog::class)->subscribe($this->glow->id, $p->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $this->owner = $this->person();
    $this->staff = $this->person(['phone' => '+27831000002', 'email' => 'staff@glow.co.za']);
    $this->member($this->owner, $this->glow);
    $this->member($this->staff, $this->glow);
    app(TenantContext::class)->run($this->glow, function () {
        app(Team::class)->add($this->owner->id, 'Thandi', 'owner');
        app(Team::class)->add($this->staff->id, 'Lindiwe', 'staff');
    });
    $this->page = $this->app('/glow-salon/bring-customers-back');
});

it('lists what the package includes — what’s on and where to switch the rest on', function () {
    $this->actingAs($this->owner)->get($this->page)->assertOk()->assertInertia(function (Assert $p) {
        $tools = collect($p->toArray()['props']['tools'])->keyBy('key');
        expect($tools->keys()->all())->toBe(['journeys', 'loyalty', 'reviews']) // no memberships or referrals in this package
            ->and($tools['reviews']['on'])->toBeTrue() // review requests are on unless switched off
            ->and($tools['loyalty']['on'])->toBeFalse()
            ->and($tools['journeys']['url'])->toEndWith('/glow-salon/campaigns');
    });
    $this->actingAs($this->staff)->get($this->page)->assertNotFound();
});

it('shows the after-visit journey and switches the whole of it on in one tap (Sprint 145)', function () {
    app(TenantContext::class)->run($this->glow, fn () => app(Reviews::class)->saveSettings(false, null, null));
    $this->actingAs($this->owner)->get($this->page)->assertInertia(function (Assert $p) {
        $tools = collect($p->toArray()['props']['tools'])->keyBy('key');
        expect($tools['reviews']['step'])->toContain('How was it?')->and($tools['reviews']['canEnable'])->toBeTrue()
            ->and($tools['journeys']['step'])->toContain('Time to rebook')->and($tools['journeys']['canEnable'])->toBeTrue()
            ->and($tools['loyalty']['step'])->toBeNull();
    });

    $this->actingAs($this->owner)->post($this->page, ['key' => 'journey'])->assertSessionHas('status', 'Your after-visit journey is on.');
    app(TenantContext::class)->run($this->glow, function () {
        expect(app(Reviews::class)->settings()['requests_on'])->toBeTrue()
            ->and(collect(app(Journeys::class)->all())->pluck('on')->unique()->all())->toBe([true]);
    });
    $this->actingAs($this->owner)->get($this->page)->assertInertia(fn (Assert $p) => expect(collect($p->toArray()['props']['tools'])->where('canEnable', true)->count())->toBe(0)); // loyalty is switched on from its own page

    $this->actingAs($this->owner)->post($this->page, ['key' => 'journey'])->assertSessionHas('warning');
    $this->actingAs($this->staff)->post($this->page, ['key' => 'journey'])->assertNotFound();
});
