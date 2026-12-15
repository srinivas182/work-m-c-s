<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Ai\Contracts\Ai;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Shop\Models\ShopCategory;
use Wurk\Tenancy\Contracts\TenantContext;

/*
 * Sprint 117.2: a product from its photo — WURK AI suggests the name, a description and the category from the owner's
 * own photo (one AI action). Never a price: the owner adds that.
 */

uses(InteractsWithIdentity::class, InteractsWithShards::class);

beforeEach(function () {
    Storage::fake((string) config('wurk.site_assets_disk'));
    $this->createShards(1);
    $this->shop = $this->createTenant('kasi-threads');
    $p = app(PackageCatalog::class)->create([
        'key' => 'sell', 'name' => 'Package', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 29900, 'yearly_price_cents' => 299000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 5,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 100, 'referral_max_levels' => 7,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'shop', 'money', 'ai-assistant'],
    ], null);
    app(Catalog::class)->subscribe($this->shop->id, $p->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $this->owner = $this->person();
    $this->member($this->owner, $this->shop);
    app(TenantContext::class)->run($this->shop, function () {
        app(Team::class)->add($this->owner->id, 'Thabo', 'owner');
        ShopCategory::query()->create(['name' => 'Caps', 'slug' => 'caps', 'position' => 1]);
    });
    $this->base = $this->app('/kasi-threads/shop');
    $this->ai = Mockery::mock(Ai::class);
    app()->instance(Ai::class, $this->ai);
});

it('fills in the name, description and category from the product’s photo — never a price', function () {
    $this->ai->shouldReceive('see')->with('photos', Mockery::on(fn ($s) => str_contains($s, 'placed on its website')), Mockery::any(), Mockery::any(), Mockery::any(), Mockery::any(), Mockery::any())
        ->andReturn('A black cap.'); // the library describes each upload
    $photo = $this->actingAs($this->owner)->post("{$this->base}/photos", ['photo' => UploadedFile::fake()->image('cap.jpg', 1200, 1200)], ['Accept' => 'application/json'])->json('src');
    $this->ai->shouldReceive('see')->once()->withArgs(fn ($task, $system) => $task === 'photos' && str_contains($system, '"Caps"') && str_contains($system, 'no prices'))
        ->andReturn('Here you go: {"name": "Black snapback cap", "description": "A black cap with a flat brim and an adjustable strap.", "category": "Caps", "price": 199}');

    $this->actingAs($this->owner)->get("{$this->base}/products")->assertInertia(fn (Assert $p) => $p->where('describeCost.allowed', true)->where('describeCost.credits', 1));
    $this->actingAs($this->owner)->postJson("{$this->base}/products/describe", ['photo' => $photo])->assertOk()
        ->assertExactJson(['name' => 'Black snapback cap', 'description' => 'A black cap with a flat brim and an adjustable strap.',
            'category_id' => app(TenantContext::class)->run($this->shop, fn () => ShopCategory::query()->value('id'))]);
});

it('only looks at photos in the business’s own library', function () {
    $this->ai->shouldNotReceive('see');
    $this->actingAs($this->owner)->postJson("{$this->base}/products/describe", ['photo' => 'https://example.com/someone-elses.jpg'])
        ->assertStatus(422)->assertJsonValidationErrors(['photo' => 'Choose a photo from your library first.']);
});
