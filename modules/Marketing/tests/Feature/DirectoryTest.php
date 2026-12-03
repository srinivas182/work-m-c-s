<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Marketing\Models\Listing;
use Wurk\Marketing\Support\Directory;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\BusinessFacts;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 34: the WURK Directory — every live business with a published website, free; the same ranking for everyone. */

function directoryFacts(array $facts): void
{
    app()->instance(BusinessFacts::class, new class($facts) implements BusinessFacts
    {
        public function __construct(private array $facts) {}

        public function category(): ?string
        {
            return $this->facts['category'] ?? null;
        }

        public function collect(): array
        {
            $handle = app(TenantContext::class)->current()->handle();
            $f = $this->facts[$handle] ?? null;

            return ['name' => $f['name'] ?? '', 'description' => $f['about'] ?? '', 'image' => null,
                'contact' => ['address' => $f['address'] ?? '', 'phone' => $f['phone'] ?? '', 'whatsapp' => $f['whatsapp'] ?? '', 'email' => ''],
                'hours' => null, 'services' => $f['services'] ?? [], 'pages' => $f === null ? [] : [['title' => 'Home', 'path' => '/', 'description' => null, 'lastmod' => null]]];
        }
    });
}

beforeEach(function () {
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $this->braids = $this->createTenant('braids-by-zee', name: 'Braids by Zee');
    $this->draft = $this->createTenant('not-yet', name: 'Not Yet');
    directoryFacts([
        'category' => 'salon-beauty',
        'glow-salon' => ['name' => 'Glow Salon', 'about' => 'Natural hair and knotless braids in the city centre.', 'address' => '12 Long Street, Gardens, Cape Town, 8001',
            'phone' => '021 555 0101', 'whatsapp' => '082 555 0101', 'services' => [['name' => 'Knotless braids', 'description' => '', 'price' => 65000, 'from' => true]]],
        'braids-by-zee' => ['name' => 'Braids by Zee', 'about' => 'Braids at home.', 'address' => 'Soweto, Johannesburg', 'services' => [['name' => 'Box braids', 'description' => '', 'price' => 45000, 'from' => false]]],
    ]);
});

it('reads the area from an address', function () {
    expect(Directory::area('12 Long Street, Gardens, Cape Town, 8001'))->toBe(['Gardens', 'Cape Town'])
        ->and(Directory::area('Shop 4, Maponya Mall, Soweto 1804, Gauteng'))->toBe(['Maponya Mall', 'Soweto'])
        ->and(Directory::area('Soweto, Johannesburg'))->toBe(['Soweto', 'Johannesburg'])
        ->and(Directory::area('12 Long Street, Cape Town'))->toBe([null, 'Cape Town'])
        ->and(Directory::area('Somewhere'))->toBe([null, null]);
});

it('lists every live business with a published website, from what that website says', function () {
    expect(app(Directory::class)->refreshAll())->toBe(2);
    $glow = Listing::query()->findOrFail($this->glow->id);
    expect($glow)->name->toBe('Glow Salon')->trade->toBe('salons')->suburb->toBe('Gardens')->city->toBe('Cape Town')
        ->website->toBe('https://glow-salon.'.config('wurk.domains.root').'/')
        ->and($glow->services)->toEqual([['name' => 'Knotless braids', 'price' => 65000, 'from' => true]]) // JSON: MySQL keeps keys in its own order
        ->and(Listing::query()->findOrFail($this->draft->id)->visible)->toBeFalse(); // nothing published
});

it('finds by what and where, the same way for everyone', function () {
    app(Directory::class)->refreshAll();
    Listing::query()->whereKey($this->braids->id)->update(['reviews' => 12, 'rating' => 4.8]);
    $d = app(Directory::class);
    expect($d->search('braids', null, null)['results']->pluck('handle')->all())->toBe(['braids-by-zee', 'glow-salon'])
        ->and($d->search('knotless', null, null)['results']->pluck('handle')->all())->toBe(['glow-salon'])
        ->and($d->search('', null, 'soweto')['results']->pluck('handle')->all())->toBe(['braids-by-zee'])
        ->and($d->search('', 'salons', 'Cape Town')['total'])->toBe(1)
        ->and($d->search('100%_', null, null)['total'])->toBe(0);
});

it('shows search, town pages and business pages to consumers, with structured data and in the sitemap', function () {
    app(Directory::class)->refreshAll();
    $root = 'https://'.config('wurk.domains.root');
    $this->get($root.'/find?q=braids&area=cape')->assertInertia(fn (Assert $p) => $p->component('Marketing::Find')->where('total', 1)
        ->where('results.0.handle', 'glow-salon')->where('results.0.whatsapp', 'https://wa.me/27825550101')->where('results.0.from', 65000));
    $this->get($root.'/find/salons/cape-town')->assertInertia(fn (Assert $p) => $p->where('title', 'Salons in Cape Town')->where('total', 1));
    $this->get($root.'/find/barbers/cape-town')->assertNotFound();
    $page = $this->get($root.'/b/glow-salon');
    $page->assertInertia(fn (Assert $p) => $p->component('Marketing::Listing')->where('listing.services.0.name', 'Knotless braids'));
    expect($page->getContent())->toContain('"@type":"LocalBusiness"');
    $this->get($root.'/b/not-yet')->assertNotFound();
    expect($this->get($root.'/sitemap.xml')->getContent())->toContain('/b/glow-salon')->toContain('/find/salons/cape-town');
});

it('lets the owner set their area or leave the directory', function () {
    $owner = $this->person();
    $this->member($owner, $this->glow);
    $package = app(PackageCatalog::class)->create(['key' => 'start', 'name' => 'Start', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 26000, 'yearly_price_cents' => 260000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 0, 'multi_branch' => false, 'max_branches' => 1,
        'custom_domain' => true, 'monthly_credits' => 0, 'referral_max_levels' => 7, 'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website']], null);
    app(Catalog::class)->subscribe($this->glow->id, $package->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    app(TenantContext::class)->run($this->glow, fn () => app(Team::class)->add($owner->id, 'Owner', 'owner'));
    $this->actingAs($owner)->get($this->app('/glow-salon/directory'))->assertInertia(fn (Assert $p) => $p->component('Marketing::Tenant/Listing')->where('listing.visible', true)
        ->where('url', 'https://'.config('wurk.domains.root').'/b/glow-salon'));
    $this->actingAs($owner)->put($this->app('/glow-salon/directory'), ['listed' => true, 'suburb' => 'Tamboerskloof', 'city' => 'Cape Town'])->assertSessionHas('status');
    app(Directory::class)->refresh(app(TenantDirectory::class)->find($this->glow->id));
    expect(Listing::query()->findOrFail($this->glow->id)->suburb)->toBe('Tamboerskloof'); // the owner's choice stays

    $this->actingAs($owner)->put($this->app('/glow-salon/directory'), ['listed' => false, 'suburb' => '', 'city' => ''])->assertSessionHas('status');
    expect(Listing::query()->findOrFail($this->glow->id)->visible)->toBeFalse();
    $this->get('https://'.config('wurk.domains.root').'/b/glow-salon')->assertNotFound();
});

it('closes the whole directory with HQ’s switch: pages, menu link and sitemap — listings are kept', function () {
    app(Directory::class)->refreshAll();
    $root = 'http://'.config('wurk.domains.root');
    $this->get($root.'/find')->assertOk()->assertInertia(fn (Assert $p) => $p->where('directoryOn', true));
    $admin = $this->staffWithRole('super-admin');
    $this->actingAs($admin)->get($this->admin('/directory'))->assertOk()->assertInertia(fn (Assert $p) => $p->component('Marketing::Admin/Directory')->where('on', true)->where('listed', 2));

    $this->actingAs($admin)->put($this->admin('/directory'), ['on' => false])->assertSessionHas('status');
    auth()->logout();
    $this->get($root.'/find')->assertNotFound();
    $this->get($root.'/b/glow-salon')->assertNotFound();
    $this->get($root.'/pricing')->assertInertia(fn (Assert $p) => $p->where('directoryOn', false));
    $this->get($root.'/sitemap.xml')->assertDontSee('/find')->assertSee('/guides');
    expect(Listing::query()->where('visible', true)->count())->toBe(2);
});

it('marks a sample business as one: no phone numbers, no structured data, not indexed, not in the sitemap', function () {
    $sample = $this->createTenant('sample-corner-shop', name: 'Corner Fresh Spaza');
    directoryFacts(['category' => 'spaza-grocery', 'sample-corner-shop' => ['name' => 'Corner Fresh Spaza', 'about' => 'Fresh bread every morning.',
        'address' => 'Tembisa', 'phone' => '011 000 0000', 'whatsapp' => '082 000 0000', 'services' => []]]);
    app(Directory::class)->refresh(app(TenantDirectory::class)->findByHandle('sample-corner-shop'));
    $root = 'http://'.config('wurk.domains.root');

    $this->get($root.'/b/sample-corner-shop')->assertOk()->assertHeader('X-Robots-Tag', 'noindex')
        ->assertInertia(fn (Assert $p) => $p->where('listing.sample', true)->where('listing.phone', null)->where('listing.whatsapp', null));
    $this->get($root.'/sitemap.xml')->assertDontSee('sample-corner-shop');
    expect($sample)->not->toBeNull();
});
