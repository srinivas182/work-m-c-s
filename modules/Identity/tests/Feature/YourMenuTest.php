<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Tenancy\Contracts\TenantContext;

/*
 * Sprint 115.2: "Your menu" — the owner shows only what the business uses. Taking an item out of the menu takes it out
 * of the whole team's menu, but switches nothing off: its page still opens and Plan & usage still lists it.
 */

uses(InteractsWithIdentity::class, InteractsWithShards::class);

beforeEach(function () {
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $pkg = app(PackageCatalog::class)->create([
        'key' => 'growth', 'name' => 'Growth', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 59900, 'yearly_price_cents' => 599000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 5,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 0, 'referral_max_levels' => 7,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'bookings', 'shop', 'money', 'reports'],
    ], null);
    app(Catalog::class)->subscribe($this->glow->id, $pkg->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $this->owner = $this->person(['phone' => '+27831000000', 'email' => 'owner@glow.co.za']);
    $this->stylist = $this->person(['phone' => '+27831000002', 'email' => 'lindiwe@glow.co.za']);
    $this->member($this->owner, $this->glow);
    $this->member($this->stylist, $this->glow);
    app(TenantContext::class)->run($this->glow, function () {
        app(Team::class)->add($this->owner->id, 'Zodwa', 'owner');
        app(Team::class)->add($this->stylist->id, 'Lindiwe', 'staff');
    });
    $this->menu = $this->app('/glow-salon/menu');
    $this->labels = fn ($who) => collect($this->actingAs($who)->get($this->app('/glow-salon'))->inertiaProps('navigation'))->pluck('label')->all();
});

it('lists what the package includes, grouped as in the menu, with the start, billing and help always in', function () {
    $this->actingAs($this->owner)->get($this->menu)->assertOk()->assertInertia(function (Assert $p) {
        $groups = collect($p->toArray()['props']['groups'])->keyBy('title');
        expect($groups->keys()->first())->toBe('Dashboard')
            ->and(collect($groups['Shop']['items'])->pluck('label')->all())->toContain('Products')
            ->and(collect($groups['Account']['items'])->firstWhere('route', 'tenant.menu'))->toMatchArray(['shown' => true, 'locked' => true]);
    });
    expect(($this->labels)($this->owner))->toContain('Your menu');
});

it('takes an item out of everyone’s menu without switching it off, and puts it back', function () {
    expect(($this->labels)($this->stylist))->toContain('Ideas for WURK');

    $this->actingAs($this->owner)->put($this->menu, ['route' => 'tenant.ideas', 'shown' => false])
        ->assertSessionHas('status', 'Taken out of your menu. Its page still works — put it back here any time.');
    expect(($this->labels)($this->owner))->not->toContain('Ideas for WURK')
        ->and(($this->labels)($this->stylist))->not->toContain('Ideas for WURK'); // the whole team's menu
    $this->actingAs($this->owner)->get($this->app('/glow-salon/ideas'))->assertOk(); // still works
    $this->actingAs($this->owner)->get($this->app('/glow-salon/settings/credits'))
        ->assertInertia(fn (Assert $p) => expect(collect($p->toArray()['props']['extras'])->pluck('label')->all())->toContain('Ideas for WURK')); // Plan & usage lists it

    $this->actingAs($this->owner)->put($this->menu, ['route' => 'tenant.ideas', 'shown' => true])->assertSessionHas('status', 'Back in your menu.');
    expect(($this->labels)($this->stylist))->toContain('Ideas for WURK');
});

it('keeps the start, billing and help in, refuses unknown items, and is the owner’s choice', function () {
    $this->actingAs($this->owner)->put($this->menu, ['route' => 'tenant.billing', 'shown' => false])->assertStatus(422);
    $this->actingAs($this->owner)->put($this->menu, ['route' => 'admin.home', 'shown' => false])->assertNotFound();
    $this->actingAs($this->stylist)->get($this->menu)->assertNotFound(); // not theirs to choose
    $this->actingAs($this->stylist)->put($this->menu, ['route' => 'tenant.shop.products', 'shown' => false])->assertNotFound();
});

it('offers “Just the basics” and “Show everything”', function () {
    $this->actingAs($this->owner)->post($this->menu.'/basics')->assertSessionHas('status');
    $after = ($this->labels)($this->owner);
    expect($after)->not->toContain('Who did what')->toContain('Products')->toContain('Today');
    $this->actingAs($this->owner)->get($this->menu)->assertInertia(fn (Assert $p) => $p->where('basics', 0));
    $this->actingAs($this->owner)->post($this->menu.'/basics')->assertSessionHas('status', 'Your menu already shows just the basics.');

    $this->actingAs($this->owner)->post($this->menu.'/everything')->assertSessionHas('status', 'Everything your package includes is back in your menu.');
    expect(($this->labels)($this->owner))->toContain('Who did what');
});
