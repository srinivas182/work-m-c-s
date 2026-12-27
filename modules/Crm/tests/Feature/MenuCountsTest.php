<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Crm\Contracts\ContactBook;
use Wurk\Crm\Contracts\LeadBook;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Models\Enquiry;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 129: new leads and new customers show as a small number in the menu until the person opens them. */

beforeEach(function () {
    Cache::flush();
    $this->createShards(1);
    $this->biz = $this->createTenant('glow-salon');
    $this->owner = $this->person();
    $this->member($this->owner, $this->biz);
    $this->in = fn (callable $f) => app(TenantContext::class)->run($this->biz, $f);
    ($this->in)(fn () => app(Team::class)->add($this->owner->id, 'Thandi', 'owner'));
    $this->count = fn (string $label, string $page = '') => collect($this->actingAs($this->owner)->get($this->app('/glow-salon'.$page))
        ->viewData('page')['props']['navigation'])->firstWhere('label', $label)['count'] ?? null;
});

it('counts new leads and customers until they are opened', function () {
    ($this->in)(function () {
        $c = app(ContactBook::class)->remember('Sipho', '082 555 0101', null, 'booking', 'b1', null, 'Braids');
        app(LeadBook::class)->open($c, 'Wedding hair', 'chat');
    });
    expect(($this->count)('Leads'))->toBe(1)->and(($this->count)('All customers'))->toBe(1);

    expect(($this->count)('Leads', '/leads'))->toBeNull(); // opening Leads clears its number…
    expect(($this->count)('Leads'))->toBeNull()->and(($this->count)('All customers'))->toBe(1); // …and only its own

    $this->travel(1)->minutes();
    ($this->in)(function () {
        $c = app(ContactBook::class)->remember('Lerato', '083 000 0000', null, 'booking', 'b2', null, 'Nails');
        app(LeadBook::class)->open($c, 'Matric dance', 'chat');
    });
    expect(($this->count)('Leads'))->toBe(1)->and(($this->count)('All customers'))->toBe(2);
});

it('shows what needs doing beside other menu items too — unread enquiries clear once read (131)', function () {
    $package = app(PackageCatalog::class)->create(['key' => 'start', 'name' => 'Start', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 26000, 'yearly_price_cents' => 260000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 0, 'multi_branch' => false, 'max_branches' => 1,
        'custom_domain' => true, 'monthly_credits' => 0, 'referral_max_levels' => 7, 'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'crm']], null);
    app(Catalog::class)->subscribe($this->biz->id, $package->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $add = fn (string $status) => ($this->in)(fn () => Enquiry::query()->create(['form' => 'quote', 'name' => 'Sipho', 'message' => 'A quote please',
        'consented_at' => now(), 'ip_hash' => str_repeat('a', 64), 'status' => $status, 'created_at' => now()]));
    $add('new');
    $add('new');
    $add('read');
    expect(($this->count)('Enquiries'))->toBe(2);

    ($this->in)(fn () => Enquiry::query()->where('status', 'new')->update(['status' => 'read']));
    expect(($this->count)('Enquiries'))->toBeNull();
});
