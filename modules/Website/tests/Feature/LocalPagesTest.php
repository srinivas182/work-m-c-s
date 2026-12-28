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
use Wurk\Website\Models\PageVersion;
use Wurk\Website\Support\ContentDocument;
use Wurk\Website\Support\Pages;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 141: local pages — a page for each chosen service in each area served, built from the business's own facts. */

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
    ($this->in)(function () {
        app(Team::class)->add($this->owner->id, 'Owner', 'owner');
        $pages = app(Pages::class);
        $pages->ensureSite();
        $home = Page::query()->where('is_home', true)->first();
        $pages->saveDraft($home, ContentDocument::starter(['Header',
            ['ServicesPrices', ['heading' => 'Prices', 'items' => [
                ['name' => 'Box braids', 'description' => 'Neat, light and long-lasting', 'price' => 65000, 'from' => true],
                ['name' => 'Cornrows', 'description' => '', 'price' => 25000],
                ['name' => 'Wash & style', 'description' => '', 'price' => 0]]]],
            ['ServiceAreas', ['heading' => 'Areas we cover', 'areas' => [['name' => 'Soweto'], ['name' => 'Lenasia'], ['name' => 'Protea Glen']]]],
            ['BookOnline', ['heading' => 'Book']], 'Footer']), $home->draft_revision, null);
        $pages->publish($home->refresh(), null, null);
    });
    $this->base = $this->app('/glow-salon/website/local');
});

it('offers the business’s own services and the areas it says it serves', function () {
    $this->actingAs($this->owner)->get($this->base)->assertOk()->assertInertia(fn (Assert $p) => $p->component('Website::LocalPages')
        ->where('services.0', ['name' => 'Box braids', 'price' => 65000, 'from' => true])
        ->where('areas', ['Soweto', 'Lenasia', 'Protea Glen'])->where('pages', [])->where('maxServices', 6)->where('maxAreas', 10));
});

it('makes a real page for each service in each area — from the business’s own facts — and publishes it outside the menu', function () {
    $this->actingAs($this->owner)->post($this->base, ['services' => ['Box braids', 'Cornrows'], 'areas' => ['Soweto', 'Lenasia']])
        ->assertSessionHas('status', 'Your 4 local pages are live.');

    ($this->in)(function () {
        $page = Page::query()->where('slug', 'box-braids-soweto')->firstOrFail();
        expect($page->title)->toBe('Box braids in Soweto')->and($page->seo_title)->toBe('Box braids in Soweto | Glow Salon')
            ->and($page->seo_description)->toContain('from R650')->and($page->published_version_id)->not->toBeNull();
        $blocks = collect(json_decode((string) PageVersion::query()->whereKey($page->published_version_id)->value('content'), true)['blocks'])->keyBy('type');
        expect($blocks['Hero']['props']['heading'])->toBe('Box braids in Soweto')
            ->and($blocks['Hero']['props']['text'])->toContain('Neat, light and long-lasting')->toContain('from R650')
            ->and($blocks['Hero']['props']['primaryHref'])->toBe('/#book')
            ->and($blocks['ServicesPrices']['props']['items'][0]['name'])->toBe('Box braids')
            ->and($blocks['Faq']['props']['items'][1]['answer'])->toBe('Yes. Glow Salon serves Soweto and nearby: Lenasia.')
            ->and(collect($blocks['ServiceAreas']['props']['areas'])->pluck('name')->all())->toBe(['Soweto', 'Lenasia']);
        expect(Page::query()->where('slug', 'like', '%-lenasia')->count())->toBe(2);
    });

    // Choosing again updates them: a service dropped takes its pages with it.
    $this->actingAs($this->owner)->post($this->base, ['services' => ['Box braids'], 'areas' => ['Soweto', 'Lenasia', 'Protea Glen']])
        ->assertSessionHas('status', 'Your 3 local pages are live.');
    ($this->in)(fn () => expect(Page::query()->where('slug', 'like', 'cornrows-%')->count())->toBe(0)
        ->and(Page::query()->where('slug', 'box-braids-protea-glen')->exists())->toBeTrue());
    $this->actingAs($this->owner)->get($this->base)->assertInertia(fn (Assert $p) => $p->has('pages', 3)
        ->where('chosen.services', ['Box braids'])->where('areas', ['Soweto', 'Lenasia', 'Protea Glen']));

    $this->actingAs($this->owner)->delete($this->base)->assertSessionHas('status');
    ($this->in)(fn () => expect(Page::query()->where('slug', 'like', 'box-braids-%')->count())->toBe(0));
});

it('keeps it honest: only the business’s services, and a few strong pages rather than many thin ones', function () {
    $this->actingAs($this->owner)->post($this->base, ['services' => ['Laser hair removal'], 'areas' => ['Soweto']])->assertSessionHasErrors('services');
    $this->actingAs($this->owner)->post($this->base, ['services' => ['Box braids'], 'areas' => array_map(fn ($i) => "Area {$i}", range(1, 11))])->assertSessionHasErrors('areas');
    $this->actingAs($this->owner)->post($this->base, ['services' => [], 'areas' => ['Soweto']])->assertSessionHasErrors('services');
    ($this->in)(fn () => expect(Page::query()->count())->toBe(1));
});
