<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Models\Page;
use Wurk\Website\Models\Site;
use Wurk\Website\Support\ContentDocument;
use Wurk\Website\Support\Pages;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 80: Easy edit (the page as visitors see it, words to tap) and "Check my site" (what's missing, with a fix for each). */

beforeEach(function () {
    Queue::fake();
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $package = app(PackageCatalog::class)->create(['key' => 'start', 'name' => 'Start', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 26000, 'yearly_price_cents' => 260000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 0, 'multi_branch' => false, 'max_branches' => 1,
        'custom_domain' => true, 'monthly_credits' => 0, 'referral_max_levels' => 7, 'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website']], null);
    app(Catalog::class)->subscribe($this->glow->id, $package->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $this->owner = $this->person();
    $this->member($this->owner, $this->glow);
    $this->in = fn (callable $fn) => app(TenantContext::class)->run($this->glow, $fn);
    ($this->in)(fn () => app(Team::class)->add($this->owner->id, 'Owner', 'owner'));
    $this->home = ($this->in)(function () {
        app(Pages::class)->ensureSite();

        return Page::query()->where('is_home', true)->first();
    });
});

it('opens the home page in Easy edit, with what it needs to save and publish', function () {
    $this->actingAs($this->owner)->get($this->app('/glow-salon/website/easy'))->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('Website::EasyEdit')
            ->where('page.id', $this->home->id)->where('published', false)->where('unpublishedChanges', true)->where('canPublish', true)
            ->where('urls.draft', '/glow-salon/website/pages/'.$this->home->id.'/draft')
            ->where('urls.publish', '/glow-salon/website/pages/'.$this->home->id.'/publish')
            ->where('urls.advanced', '/glow-salon/website/pages/'.$this->home->id.'/edit')
            ->where('urls.check', '/glow-salon/website/check')
            ->where('content.blocks.0.type', 'Header'));
    $this->actingAs($this->owner)->get($this->app('/glow-salon/website/easy/'.$this->home->id))->assertOk();
    $this->actingAs($this->owner)->get($this->app('/glow-salon/website/easy/01J00000000000000000000000'))->assertNotFound();
});

it('checks the site: what stops it working first, each with a fix — open the place, or ask WURK to do it', function () {
    ($this->in)(function () {
        $pages = app(Pages::class);
        $prices = $pages->create('Prices', 'prices', null);
        $pages->saveDraft($prices, ContentDocument::starter(['Header',
            ['ServicesPrices', ['heading' => 'Prices', 'image' => '/storage/templates/salon/hero-1.webp', 'items' => [['name' => 'Braids', 'price' => 0], ['name' => 'Wash', 'price' => 12000]]]],
            ['ImageText', ['body' => 'Tell people when you opened and what you love about your work.']], 'Footer']), $prices->refresh()->draft_revision, null);
        $site = Site::query()->first();
        $site->update(['menus' => ['header' => [['type' => 'page', 'page_id' => $prices->id, 'label' => 'Prices']]]]);
    });
    $r = $this->actingAs($this->owner)->getJson($this->app('/glow-salon/website/check'))->assertOk();
    $issues = collect($r->json('issues'))->keyBy(fn ($i) => explode(':', $i['key'])[0]);
    expect($issues->keys()->all())->toContain('not-live', 'tips', 'menu', 'contact', 'prices', 'photos', 'logo')
        ->and($r->json('issues.0.level'))->toBe('fix')
        ->and($issues['not-live']['fix']['url'])->toBe('/glow-salon/website/easy/'.$this->home->id)
        ->and($issues['tips']['fix'])->toBe(['label' => 'Write it for me', 'ask' => 'On the “Prices” page, replace the design’s writing tips with real words about my business.'])
        ->and($issues['prices']['title'])->toBe('1 price not set on “Prices”')
        ->and($issues['prices']['fix']['url'])->toStartWith('/glow-salon/website/easy/')->toContain('#servicesprices-')
        ->and($issues['contact']['fix']['ask'])->toContain('phone number')
        ->and($r->json('score'))->toBeLessThan(50);

    // Fixed: the issues go.
    ($this->in)(function () {
        $pages = app(Pages::class);
        $home = Page::query()->where('is_home', true)->first();
        $pages->saveDraft($home, ContentDocument::starter(['Header', ['Hero', ['heading' => 'Glow Salon']], ['Contact', ['phone' => '+27 82 123 4567']], 'Footer']), $home->draft_revision, null);
        $pages->publish($home->refresh(), null, null);
        Page::query()->where('slug', 'prices')->first()?->delete();
    });
    $keys = collect($this->actingAs($this->owner)->getJson($this->app('/glow-salon/website/check'))->json('issues'))->pluck('key')->all();
    expect($keys)->not->toContain('not-live')->not->toContain('contact');
});
