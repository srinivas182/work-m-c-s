<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Shop\Models\ShopCategory;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Contracts\ProductCatalog;

/*
 * Sprint 117.1: sub-categories (Women › Dresses) — one level deep, named in full in the product form, and passed to
 * the website so "Women" also finds the dresses and a Shop page can filter by both.
 */

uses(InteractsWithIdentity::class, InteractsWithShards::class);

beforeEach(function () {
    $this->createShards(1);
    $this->shop = $this->createTenant('kasi-threads');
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
    $this->base = $this->app('/kasi-threads/shop');
});

it('adds sub-categories inside a main category, one level deep', function () {
    $this->actingAs($this->owner)->post($this->base.'/categories', ['name' => 'Women'])->assertSessionHas('status', 'Category added.');
    $this->actingAs($this->owner)->post($this->base.'/categories', ['name' => 'Men'])->assertSessionHasNoErrors();
    $women = ($this->in)(fn () => ShopCategory::query()->where('name', 'Women')->value('id'));
    $men = ($this->in)(fn () => ShopCategory::query()->where('name', 'Men')->value('id'));
    $this->actingAs($this->owner)->post($this->base.'/categories', ['name' => 'Shirts', 'parent_id' => $women])->assertSessionHas('status', 'Sub-category added to Women.');
    $this->actingAs($this->owner)->post($this->base.'/categories', ['name' => 'Shirts', 'parent_id' => $men])->assertSessionHasNoErrors(); // the same name in another category
    $this->actingAs($this->owner)->post($this->base.'/categories', ['name' => 'shirts', 'parent_id' => $men])->assertSessionHasErrors(['name' => 'That sub-category is already in Men.']);
    $shirts = ($this->in)(fn () => ShopCategory::query()->where('slug', 'women-shirts')->value('id'));
    $this->actingAs($this->owner)->post($this->base.'/categories', ['name' => 'Long sleeve', 'parent_id' => $shirts])->assertSessionHasErrors('parent_id'); // one level only

    $this->actingAs($this->owner)->get($this->base.'/products')->assertInertia(fn (Assert $p) => $p
        ->where('categories', fn ($c) => collect($c)->pluck('label')->all() === ['Women', 'Women › Shirts', 'Men', 'Men › Shirts']));
});

it('tells the website a product’s category and the category holding it', function () {
    $this->actingAs($this->owner)->post($this->base.'/categories', ['name' => 'Women']);
    $women = ($this->in)(fn () => ShopCategory::query()->where('name', 'Women')->value('id'));
    $this->actingAs($this->owner)->post($this->base.'/categories', ['name' => 'Dresses', 'parent_id' => $women]);
    $dresses = ($this->in)(fn () => ShopCategory::query()->where('name', 'Dresses')->value('id'));
    $this->actingAs($this->owner)->post($this->base.'/products', ['name' => 'Summer dress', 'description' => '', 'category_id' => $dresses, 'status' => 'published',
        'options' => [], 'photos' => [], 'variants' => [['values' => [], 'sku' => null, 'price_cents' => 45000, 'compare_at_cents' => null, 'stock' => 3]]])->assertSessionHasNoErrors();

    $product = ($this->in)(fn () => app(ProductCatalog::class)->published()[0]);
    expect($product['category'])->toBe('Dresses')->and($product['categories'])->toBe(['Dresses', 'Women']);
});

it('tells the website the sizes still in stock, for the product cards (134a)', function () {
    $this->actingAs($this->owner)->post($this->base.'/products', ['name' => 'Linen shirt', 'description' => '', 'category_id' => null, 'status' => 'published',
        'options' => ['Size', 'Colour'], 'photos' => [], 'variants' => [
            ['values' => ['Size' => 'S', 'Colour' => 'White'], 'sku' => null, 'price_cents' => 62000, 'compare_at_cents' => null, 'stock' => 2],
            ['values' => ['Size' => 'M', 'Colour' => 'White'], 'sku' => null, 'price_cents' => 62000, 'compare_at_cents' => null, 'stock' => 0], // sold out
            ['values' => ['Size' => 'L', 'Colour' => 'Navy'], 'sku' => null, 'price_cents' => 62000, 'compare_at_cents' => null, 'stock' => null],
            ['values' => ['Size' => 'S', 'Colour' => 'Navy'], 'sku' => null, 'price_cents' => 62000, 'compare_at_cents' => null, 'stock' => 4],
        ]])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->post($this->base.'/products', ['name' => 'Tote', 'description' => '', 'category_id' => null, 'status' => 'published',
        'options' => [], 'photos' => [], 'variants' => [['values' => [], 'sku' => null, 'price_cents' => 45000, 'compare_at_cents' => null, 'stock' => 3]]])->assertSessionHasNoErrors();

    $products = collect(($this->in)(fn () => app(ProductCatalog::class)->published()))->keyBy('name');
    expect($products['Linen shirt']['sizes'])->toBe(['S', 'L'])->and($products['Tote']['sizes'])->toBe([]);
});
