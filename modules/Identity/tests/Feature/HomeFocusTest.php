<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\BusinessFacts;
use Wurk\Tenancy\Contracts\TenantContext;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 128.4: a home that suits the kind of business — bookings for a salon, orders for a shop, jobs for a trade. */

function homeAs(string $category): void
{
    app()->instance(BusinessFacts::class, new class($category) implements BusinessFacts
    {
        public function __construct(private string $c) {}

        public function collect(): array
        {
            return ['name' => '', 'description' => '', 'image' => null, 'contact' => ['address' => '', 'phone' => '', 'whatsapp' => '', 'email' => ''], 'hours' => null, 'services' => [], 'pages' => []];
        }

        public function category(): ?string
        {
            return $this->c;
        }

        public function template(): ?string
        {
            return null;
        }
    });
}

beforeEach(function () {
    $this->createShards(1);
    $this->biz = $this->createTenant('glow-salon', name: 'Glow Salon');
    $this->owner = $this->person();
    $this->stylist = $this->person(['email' => 'zinhle@glow.co.za', 'phone' => '+27820000078']);
    foreach ([$this->owner, $this->stylist] as $p) {
        $this->member($p, $this->biz);
    }
    $pkg = app(PackageCatalog::class)->create([
        'key' => 'all', 'name' => 'All', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 26000, 'yearly_price_cents' => 260000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 5,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 0, 'referral_max_levels' => 1,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['crm', 'money', 'bookings', 'shop', 'jobs', 'website'],
    ], null);
    app(Catalog::class)->subscribe($this->biz->id, $pkg->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    app(TenantContext::class)->run($this->biz, function () {
        app(Team::class)->add($this->owner->id, 'Thandi', 'owner');
        app(Team::class)->add($this->stylist->id, 'Zinhle', 'staff');
    });
});

it('opens a salon on bookings, a shop on orders and a mechanic on jobs', function () {
    homeAs('salon-beauty');
    $this->actingAs($this->owner)->get($this->app('/glow-salon'))->assertInertia(fn (Assert $p) => $p
        ->where('focus.focus', 'bookings')->where('focus.actions.0.label', 'Add a booking')->where('focus.actions.0.href', '/glow-salon/bookings#add-booking')
        ->where('trends.0.key', 'bookings.count'));
    homeAs('spaza-grocery');
    $this->actingAs($this->owner)->get($this->app('/glow-salon'))->assertInertia(fn (Assert $p) => $p
        ->where('focus.focus', 'shop')->where('focus.actions.0.href', '/glow-salon/shop/orders?show=todo')->where('trends.0.key', 'money.took'));
    homeAs('car-mechanics');
    $this->actingAs($this->owner)->get($this->app('/glow-salon'))->assertInertia(fn (Assert $p) => $p
        ->where('focus.focus', 'jobs')->where('focus.actions.0.label', 'New job'));
    homeAs('church-ngo');
    $this->actingAs($this->owner)->get($this->app('/glow-salon'))->assertInertia(fn (Assert $p) => $p->where('focus.focus', 'sales'));
});

it('falls back to what this person can do', function () {
    homeAs('car-mechanics'); // staff can't open jobs for others…
    $this->actingAs($this->stylist)->get($this->app('/glow-salon'))->assertInertia(fn (Assert $p) => $p
        ->where('focus.focus', fn ($f) => $f !== 'jobs'));
});

it('shows the business its website address on home, to open or copy (129)', function () {
    homeAs('salon-beauty');
    $this->actingAs($this->owner)->get($this->app('/glow-salon'))->assertInertia(fn (Assert $p) => $p
        ->where('website', fn ($u) => str_ends_with((string) $u, '://glow-salon.'.config('wurk.domains.root'))));
});
