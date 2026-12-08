<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Marketing\Models\Listing;
use Wurk\Marketing\Support\Directory;
use Wurk\Marketing\Support\TrustScore;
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

        public function template(): ?string
        {
            return null;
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

/* Sprint 70: Shop Local — the WURK Trust Score orders the directory; each card says why to trust a business. */

it('scores trust out of 100 from what a customer would want to know', function () {
    $none = ['verified' => false, 'registered' => false, 'google_connected' => false, 'google_verified' => false, 'rating' => null, 'reviews' => 0,
        'google_rating' => null, 'google_reviews' => 0, 'logo' => false, 'photo' => false, 'hours' => false, 'prices' => false];
    expect(TrustScore::compute($none)['score'])->toBe(0);
    $best = ['verified' => true, 'registered' => true, 'google_connected' => true, 'google_verified' => true, 'rating' => 5.0, 'reviews' => 300,
        'google_rating' => 5.0, 'google_reviews' => 300, 'logo' => true, 'photo' => true, 'hours' => true, 'prices' => true];
    expect(TrustScore::compute($best)['score'])->toBe(100);
    // Two 5-star reviews don't beat two hundred 4.8-star ones.
    $few = TrustScore::compute([...$none, 'rating' => 5.0, 'reviews' => 2]);
    $many = TrustScore::compute([...$none, 'rating' => 4.8, 'reviews' => 200]);
    expect($many['score'])->toBeGreaterThan($few['score'])
        ->and(collect($few['parts'])->firstWhere('key', 'verified')['tip'])->toContain('Verified business');
});

it('puts the most trusted first and shows why on every card', function () {
    app(Directory::class)->refreshAll();
    Listing::query()->whereKey($this->glow->id)->update(['trust_score' => 80, 'verified' => true, 'registered' => true,
        'google_rating' => 4.7, 'google_reviews' => 31, 'google_url' => 'https://search.google.com/local/reviews?placeid=x',
        'hours' => array_fill(0, 7, ['opens' => '00:00', 'closes' => '23:59'])]);
    Listing::query()->whereKey($this->braids->id)->update(['trust_score' => 20, 'reviews' => 40, 'rating' => 5.0]);
    expect(app(Directory::class)->search('braids', null, null)['results']->pluck('handle')->all())->toBe(['glow-salon', 'braids-by-zee']);

    $root = 'https://'.config('wurk.domains.root');
    $this->get($root.'/find?q=braids')->assertInertia(fn (Assert $p) => $p->where('results.0.trust', 80)->where('results.0.verified', true)
        ->where('results.0.registered', true)->where('results.0.google.rating', 4.7)->where('results.0.google.count', 31)
        ->where('results.0.whatsapp', 'https://wa.me/27825550101')->where('results.0.sample', false)->where('results.0.open.open', true));
    $this->get($root.'/b/glow-salon')->assertInertia(fn (Assert $p) => $p->has('listing.trustParts')->where('listing.hours.0.opens', '00:00')
        ->where('listing.map', fn ($m) => str_contains((string) $m, 'google.com/maps')));
});
