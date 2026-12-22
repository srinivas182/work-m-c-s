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
use Wurk\Website\Models\Page;
use Wurk\Website\Models\Site;
use Wurk\Website\Support\Pages;

/*
 * Sprint 116.1: start selling online in three steps — a product, a way to get paid, the Shop page on the website. The
 * Shop page (/shop: every product, in the website's menu) is made with one tap, or by itself when the first product
 * goes on sale while the website is live; once removed by the owner, it isn't made again by itself.
 */

uses(InteractsWithIdentity::class, InteractsWithShards::class);

beforeEach(function () {
    $this->createShards(1);
    $this->shop = $this->createTenant('kasi-threads', name: 'Kasi Threads');
    $p = app(PackageCatalog::class)->create([
        'key' => 'sell', 'name' => 'Package', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 29900, 'yearly_price_cents' => 299000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 5,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 0, 'referral_max_levels' => 7,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'shop', 'money'],
    ], null);
    app(Catalog::class)->subscribe($this->shop->id, $p->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $this->owner = $this->person();
    $this->member($this->owner, $this->shop);
    $this->in = fn (callable $fn) => app(TenantContext::class)->run($this->shop, $fn);
    ($this->in)(fn () => app(Team::class)->add($this->owner->id, 'Thabo', 'owner'));
    $this->products = $this->app('/kasi-threads/shop/products');
    $this->tee = ['name' => 'Kasi T-shirt', 'description' => 'Soft cotton.', 'category_id' => null, 'status' => 'published', 'options' => [], 'photos' => [],
        'variants' => [['values' => [], 'sku' => null, 'price_cents' => 25000, 'compare_at_cents' => null, 'stock' => 5]]];
    $this->publishHome = fn () => ($this->in)(function () {
        app(Pages::class)->ensureSite();
        app(Pages::class)->publish(Page::query()->where('is_home', true)->firstOrFail(), null, null);
    });
    $this->header = fn () => ($this->in)(fn () => collect(Site::query()->firstOrFail()->menus['header'] ?? [])->pluck('label')->all());
});

it('shows the three steps, and makes the Shop page with one tap', function () {
    $this->actingAs($this->owner)->get($this->products)->assertInertia(fn (Assert $p) => $p
        ->where('selling.products', 0)->where('selling.paid', false)->where('selling.website', true)->where('selling.shop_url', null));

    $this->actingAs($this->owner)->post($this->app('/kasi-threads/shop/start'))
        ->assertSessionHas('status', 'Your Shop page is live at http://kasi-threads.'.config('wurk.domains.root').'/shop and in your website’s menu.');
    ($this->in)(function () {
        $page = Page::query()->where('slug', 'shop')->firstOrFail();
        expect($page->published_version_id)->not->toBeNull()
            ->and((string) $page->draft)->toContain('"type":"ProductGrid"')->toContain('"limit":"all"');
    });
    expect(($this->header)())->toBe(['Shop']);

    $this->actingAs($this->owner)->post($this->app('/kasi-threads/shop/start'))->assertSessionHas('status'); // again: nothing doubled
    expect(($this->header)())->toBe(['Shop'])
        ->and(($this->in)(fn () => Page::query()->where('slug', 'shop')->count()))->toBe(1);
    $this->actingAs($this->owner)->get($this->products)->assertInertia(fn (Assert $p) => $p->where('selling.shop_url', fn ($u) => str_ends_with((string) $u, '/shop')));
});

it('makes the Shop page by itself when the first product goes on sale on a live website — once', function () {
    $this->actingAs($this->owner)->post($this->products, $this->tee)->assertSessionHasNoErrors(); // the website isn't live yet
    expect(($this->in)(fn () => Page::query()->where('slug', 'shop')->exists()))->toBeFalse();

    ($this->publishHome)();
    $this->actingAs($this->owner)->post($this->products, [...$this->tee, 'name' => 'Kasi cap'])->assertSessionHasNoErrors();
    expect(($this->in)(fn () => Page::query()->where('slug', 'shop')->whereNotNull('published_version_id')->exists()))->toBeTrue()
        ->and(($this->header)())->toContain('Shop');

    ($this->in)(fn () => app(Pages::class)->delete(Page::query()->where('slug', 'shop')->firstOrFail())); // the owner doesn't want it
    $this->actingAs($this->owner)->post($this->products, [...$this->tee, 'name' => 'Kasi socks'])->assertSessionHasNoErrors();
    expect(($this->in)(fn () => Page::query()->where('slug', 'shop')->exists()))->toBeFalse(); // not made again by itself
});

it('needs the website in the package for a Shop page', function () {
    $p = app(PackageCatalog::class)->create([
        'key' => 'shop-only', 'name' => 'Shop only', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 2,
        'monthly_price_cents' => 19900, 'yearly_price_cents' => 199000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 5,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 0, 'referral_max_levels' => 7,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['shop', 'money'],
    ], null);
    $spaza = $this->createTenant('mama-spaza', name: 'Mama Spaza');
    app(Catalog::class)->subscribe($spaza->id, $p->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $owner = $this->person(['phone' => '+27831000009', 'email' => 'mama@spaza.co.za']);
    $this->member($owner, $spaza);
    app(TenantContext::class)->run($spaza, fn () => app(Team::class)->add($owner->id, 'Mama', 'owner'));
    $this->actingAs($owner)->get($this->app('/mama-spaza/shop/products'))->assertInertia(fn (Assert $p) => $p->where('selling.website', false));
    $this->actingAs($owner)->post($this->app('/mama-spaza/shop/start'))->assertNotFound();
});

it('gives the Shop page the template’s own header button and footer', function () {
    ($this->in)(function () {
        app(Pages::class)->ensureSite();
        $home = Page::query()->where('is_home', true)->firstOrFail();
        $doc = json_decode($home->draft, true);
        foreach ($doc['blocks'] as &$b) {
            if ($b['type'] === 'Header') {
                $b['props'] = [...$b['props'], 'buttonLabel' => 'Book a cut', 'layout' => 'overlay'];
            }
        }
        app(Pages::class)->saveDraft($home, $doc, $home->draft_revision, null);
    });

    $this->actingAs($this->owner)->post($this->app('/kasi-threads/shop/start'))->assertSessionHas('status');
    ($this->in)(function () {
        $blocks = collect(json_decode(Page::query()->where('slug', 'shop')->firstOrFail()->draft, true)['blocks']);
        expect($blocks->firstWhere('type', 'Header')['props'])->toMatchArray(['buttonLabel' => 'Book a cut', 'layout' => 'overlay'])
            ->and($blocks->pluck('type')->all())->toBe(['Header', 'ProductGrid', 'Footer']);
    });
});

it('opens coupons for a business that sells, even without marketing', function () {
    $this->actingAs($this->owner)->get($this->app('/kasi-threads/coupons'))->assertOk();
});
