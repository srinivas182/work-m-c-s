<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Bookings\Models\BookingService;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\ReadySteps;
use Wurk\Tenancy\Contracts\TenantContext;

/*
 * Sprint 115.1: "Get your business ready" — one list, on Home and Today, of what a new business needs before customers
 * can find, book and pay it: only the steps for what its package includes, each with why it matters to customers and
 * the button that does it. Optional steps ("Not for me") can be skipped; the card goes once everything is done.
 */

uses(InteractsWithIdentity::class, InteractsWithShards::class);

beforeEach(function () {
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $pkg = app(PackageCatalog::class)->create([
        'key' => 'starter', 'name' => 'Starter', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 29900, 'yearly_price_cents' => 299000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 5,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 0, 'referral_max_levels' => 7,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'bookings', 'money', 'reports'], // no shop, no jobs
    ], null);
    app(Catalog::class)->subscribe($this->glow->id, $pkg->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $this->in = fn (callable $f) => app(TenantContext::class)->run($this->glow, $f);
    $this->owner = $this->person(['phone' => '+27831000000', 'email' => 'owner@glow.co.za']);
    $this->stylist = $this->person(['phone' => '+27831000002', 'email' => 'lindiwe@glow.co.za']);
    $this->member($this->owner, $this->glow);
    $this->member($this->stylist, $this->glow);
    ($this->in)(function () {
        app(Team::class)->add($this->owner->id, 'Zodwa', 'owner');
        app(Team::class)->add($this->stylist->id, 'Lindiwe', 'staff');
    });
    $this->steps = fn () => ($this->in)(fn () => collect(app(ReadySteps::class)->steps())->keyBy('key')->all());
});

it('lists only the steps for what the package includes, in order, each with why it matters', function () {
    $steps = ($this->steps)();
    expect(array_keys($steps))->toBe(['site_contact', 'site_hours', 'site_photos', 'site_publish', 'services', 'work_hours', 'payments', 'sell_online', 'team'])
        ->not->toContain('first_product')->not->toContain('first_job'); // no shop, no jobs in this package — but selling can be switched on (116.1)
    expect($steps['services']['done'])->toBeFalse()
        ->and($steps['services']['why'])->not->toBe('')
        ->and($steps['services']['url'])->toEndWith('/glow-salon/bookings/settings')
        ->and($steps['team']['done'])->toBeTrue() // Lindiwe is already in
        ->and($steps['payments']['optional'])->toBeTrue()
        ->and($steps['site_publish']['optional'])->toBeFalse()
        ->and($steps['site_photos']['ask'])->toBe('Put my own photos on my home page instead of the design photos.'); // "Do it with WURK"

    ($this->in)(fn () => BookingService::query()->create(['name' => 'Knotless braids', 'duration_minutes' => 60, 'price_cents' => 45000]));
    expect(($this->steps)()['services']['done'])->toBeTrue();
});

it('lets the owner skip an optional step, but not one customers need', function () {
    $this->actingAs($this->owner)->post($this->app('/glow-salon/today/ready/payments/skip'))
        ->assertSessionHas('status', 'Taken off your list. You’ll find it in its menu if you change your mind.');
    expect(($this->steps)()['payments'])->toMatchArray(['done' => true, 'skipped' => true]);

    $this->actingAs($this->owner)->post($this->app('/glow-salon/today/ready/site_publish/skip'))->assertNotFound(); // not optional
    $this->actingAs($this->owner)->post($this->app('/glow-salon/today/ready/first_product/skip'))->assertNotFound(); // not in this package
    $this->actingAs($this->stylist)->post($this->app('/glow-salon/today/ready/team/skip'))->assertNotFound(); // not theirs to decide
});

it('shows the owner progress on Home and Today; staff see neither', function () {
    $this->actingAs($this->owner)->get($this->app('/glow-salon'))->assertInertia(function (Assert $p) {
        $ready = collect($p->toArray()['props']['ready']);
        expect($ready->pluck('key')->first())->toBe('site_contact')
            ->and($ready->where('done', true)->pluck('key')->all())->toContain('team');
    });
    $this->actingAs($this->owner)->get($this->app('/glow-salon/today'))->assertInertia(function (Assert $p) {
        $section = collect($p->toArray()['props']['sections'])->keyBy('key')['ready'];
        expect($section['title'])->toMatch('/^Get your business ready: \d of 9 done$/');
        $payments = collect($section['items'])->firstWhere('id', 'ready:payments');
        expect(collect($payments['actions'])->pluck('label')->all())->toBe(['Do it now', 'Not for me'])
            ->and($payments['badge'])->toBe('Getting paid');
        expect(collect($section['items'])->pluck('id')->all())->not->toContain('ready:team'); // done: not listed
    });

    $this->actingAs($this->stylist)->get($this->app('/glow-salon'))->assertInertia(fn (Assert $p) => $p->where('ready', []));
    $this->actingAs($this->stylist)->get($this->app('/glow-salon/today'))->assertInertia(fn (Assert $p) => expect(collect($p->toArray()['props']['sections'])->pluck('key')->all())->not->toContain('ready'));
});
