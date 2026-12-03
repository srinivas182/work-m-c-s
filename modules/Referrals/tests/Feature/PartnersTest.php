<?php

declare(strict_types=1);

use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Crm\Contracts\ContactBook;
use Wurk\Crm\Contracts\PurchaseMade;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Referrals\Models\ReferralMember;
use Wurk\Referrals\Models\ReferralProgramme;
use Wurk\Referrals\Support\Attribution;
use Wurk\Referrals\Support\Commissions;
use Wurk\Referrals\Support\Partners;
use Wurk\Tenancy\Contracts\TenantContext;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 68: partners — customers, staff, affiliates and influencers, partner businesses — on one commission engine. */

beforeEach(function () {
    $this->createShards(1);
    $this->ctx = app(TenantContext::class);
    $this->in = fn (callable $fn) => $this->ctx->run($this->glow, $fn);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $p = app(PackageCatalog::class)->create([
        'key' => 'grow', 'name' => 'Grow', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 60783, 'yearly_price_cents' => 607826, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 0,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => true, 'monthly_credits' => 0, 'referral_max_levels' => 3,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'bookings', 'referrals', 'crm', 'customer-portal', 'marketing', 'partner-businesses'],
    ], null);
    app(Catalog::class)->subscribe($this->glow->id, $p->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    ($this->in)(fn () => ReferralProgramme::query()->create(['enabled' => true, 'self_bp' => 0, 'level_bp' => [500, 200], 'attribution' => 'first', 'link_days' => 30,
        'kind_bp' => ['affiliate' => 1000], 'source_bp' => ['booking' => 1500], 'new_customer_cents' => 5000, 'applications' => true]));
    $this->owner = $this->person();
    $this->member($this->owner, $this->glow);
    ($this->in)(fn () => app(Team::class)->add($this->owner->id, 'Owner', 'owner'));
    $this->buy = function (ReferralMember $by, string $type, int $cents, string $phone) {
        return ($this->in)(function () use ($by, $type, $cents, $phone) {
            $source = (string) Str::ulid();
            $id = app(ContactBook::class)->remember('Buyer', $phone, null, $type, $source, null, 'Test');
            app(Attribution::class)->attach($id, $by->code);
            event(new PurchaseMade($type, $source, $cents, $cents, null, now()->addDays(7)));

            return ReferralMember::query()->where('contact_id', $id)->sole();
        });
    };
    $this->balance = fn (ReferralMember $m) => ($this->in)(fn () => app(Commissions::class)->balance($m->id)['pending']);
});

it('pays an affiliate their kind’s rate and a fixed reward for each new customer — only once they’re approved', function () {
    $zee = ($this->in)(fn () => app(Partners::class)->apply('Zee Beauty', '082 111 0001', null, ['about' => 'Hair content', 'where' => 'TikTok', 'links' => []]));
    expect($zee->kind)->toBe('affiliate')->and($zee->status)->toBe('pending');

    ($this->buy)($zee, 'order', 100000, '082 222 0001');
    expect(($this->balance)($zee))->toBe(0); // waiting for approval: nothing earned

    ($this->in)(fn () => app(Partners::class)->setStatus($zee->refresh(), 'active', null));
    $zee = ($this->in)(fn () => $zee->refresh());
    $buyer = ($this->buy)($zee, 'order', 100000, '082 222 0002');
    expect(($this->balance)($zee))->toBe(10000 + 5000); // 10% (affiliates) of R1,000 + R50 for a new customer

    // The same customer buying again: the rate, but no second new-customer reward.
    ($this->in)(function () {
        $source = (string) Str::ulid();
        app(ContactBook::class)->remember('Buyer', '082 222 0002', null, 'order', $source, null, 'Test');
        event(new PurchaseMade('order', $source, 50000, 50000, null, now()->addDays(7)));
    });
    expect(($this->balance)($zee))->toBe(15000 + 5000);
});

it('uses a partner’s own rate first, then their kind’s, then the kind of sale’s, then the first level', function () {
    ($this->in)(function () {
        $rules = ['kind_bp' => ['affiliate' => 1000], 'source_bp' => ['booking' => 1500]];
        $m = new ReferralMember(['kind' => 'customer', 'rate_bp' => null]);
        expect(Commissions::partnerRate($m, 'booking', $rules, 500))->toBe(1500)
            ->and(Commissions::partnerRate($m, 'order', $rules, 500))->toBe(500);
        $m->kind = 'affiliate';
        expect(Commissions::partnerRate($m, 'booking', $rules, 500))->toBe(1000);
        $m->rate_bp = 2000;
        expect(Commissions::partnerRate($m, 'booking', $rules, 500))->toBe(2000);
    });
});

it('lets the owner add, approve, pause and set terms for partners, and lists who’s waiting', function () {
    $url = $this->app('/glow-salon/referrals');
    $this->actingAs($this->owner)->post($url, ['kind' => 'partner', 'name' => 'Lerato', 'phone' => '083 444 0001', 'business_name' => 'Lens & Light'])->assertRedirect()->assertSessionHas('status');
    ($this->in)(fn () => app(Partners::class)->apply('Thabo', '083 444 0002', null, ['about' => 'Barber', 'where' => 'Instagram', 'links' => []]));

    $this->actingAs($this->owner)->get($url.'?tab=pending')->assertInertia(fn (Assert $p) => $p->component('Referrals::Members')
        ->where('counts.pending', 1)->where('members.0.status', 'pending')->where('members.0.application.where', 'Instagram'));
    $thabo = ($this->in)(fn () => ReferralMember::query()->where('status', 'pending')->sole());
    $this->actingAs($this->owner)->post("{$url}/{$thabo->id}/status", ['status' => 'active'])->assertSessionHas('status');
    $this->actingAs($this->owner)->put("{$url}/{$thabo->id}", ['kind' => 'affiliate', 'rate_bp' => 1200, 'new_customer_cents' => null])->assertSessionHas('status');
    $this->actingAs($this->owner)->put("{$url}/{$thabo->id}", ['kind' => 'affiliate', 'rate_bp' => 9000])->assertSessionHasErrors('rate_bp'); // over the package's cap
    expect(($this->in)(fn () => $thabo->refresh()->only(['status', 'rate_bp'])))->toBe(['status' => 'active', 'rate_bp' => 1200]);

    $this->actingAs($this->owner)->get($url.'?tab=partner')->assertInertia(fn (Assert $p) => $p->where('members.0.business_name', 'Lens & Light')->where('partnerBusinesses', true));
});

it('takes applications on the business’s website, and closes them when the owner switches them off', function () {
    $earn = 'http://glow-salon.'.config('wurk.domains.root').'/earn';
    $this->get($earn)->assertOk()->assertSee('Earn with Glow Salon')->assertSee('10%')->assertSee('R50');
    $this->post($earn, ['name' => 'Naledi', 'phone' => '084 555 0001', 'about' => 'I run a hair page', 'where' => 'Instagram', 'links' => 'https://instagram.com/naledi', 'consent' => '1'])
        ->assertOk()->assertSee('your application was sent');
    $this->post($earn, ['name' => 'Bot', 'about' => 'x', 'website' => 'spam'])->assertOk(); // the hidden field: pretend
    $this->post($earn, ['name' => 'Naledi', 'about' => ''])->assertStatus(422)->assertSee('Give a phone number or an email');
    expect(($this->in)(fn () => ReferralMember::query()->where('status', 'pending')->count()))->toBe(1);

    ($this->in)(fn () => ReferralProgramme::query()->update(['applications' => false]));
    $this->get($earn)->assertOk()->assertSee('taking new partners right now', false); // closed: the link explains
    $this->post($earn, ['name' => 'Late', 'phone' => '084 555 0002', 'about' => 'Too late', 'consent' => '1'])->assertOk()->assertSee('taking new partners right now', false);
    expect(($this->in)(fn () => ReferralMember::query()->where('status', 'pending')->count()))->toBe(1);
});
