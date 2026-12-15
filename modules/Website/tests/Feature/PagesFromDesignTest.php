<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Models\Page;
use Wurk\Website\Support\Pages;
use Wurk\Website\Support\SiteBuilder;

/* Sprint 121.3: pages that came with the design and were never changed are pointed out — the services on them may not be the business's. */

uses(InteractsWithIdentity::class, InteractsWithShards::class);

it('points out the design’s pages the owner never changed', function () {
    $this->artisan('website:install-templates', ['--only' => ['salon-hair-braids']]);
    $this->createShards(1);
    $glow = $this->createTenant('glow-salon');
    $package = app(PackageCatalog::class)->create([
        'key' => 'starter', 'name' => 'Starter', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 29900, 'yearly_price_cents' => 299000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 3,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 0, 'referral_max_levels' => 7,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website'],
    ], null);
    app(Catalog::class)->subscribe($glow->id, $package->id, 'monthly', allowTrial: true);
    $owner = $this->person();
    $this->member($owner, $glow);
    $edited = app(TenantContext::class)->run($glow, function () use ($owner) {
        app(Team::class)->add($owner->id, 'Owner', 'owner');
        app(SiteBuilder::class)->apply('salon-hair-braids');
        $page = Page::query()->where('is_home', false)->orderBy('position')->firstOrFail();
        app(Pages::class)->saveDraft($page, json_decode((string) $page->draft, true), $page->draft_revision, (string) $owner->id); // the owner made it theirs

        return $page->title;
    });

    $this->actingAs($owner)->get($this->app('/glow-salon/website/pages'))->assertInertia(function (Assert $p) use ($edited) {
        $pages = collect($p->toArray()['props']['pages']);
        expect($pages->firstWhere('is_home', true)['from_design'])->toBeFalse()
            ->and($pages->firstWhere('title', $edited)['from_design'])->toBeFalse()
            ->and($pages->where('from_design', true)->count())->toBeGreaterThan(0);
    });
});
