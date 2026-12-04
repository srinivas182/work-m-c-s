<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Marketing\Jobs\AddSampleBusinesses;
use Wurk\Marketing\Models\Listing;
use Wurk\Marketing\Support\Directories;
use Wurk\Marketing\Support\DirectoryStats;
use Wurk\Marketing\Support\ProfileStrength;
use Wurk\Marketing\Support\SampleBusinesses;
use Wurk\Marketing\Support\ShopLocalResults;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Support\ReportPeriod;
use Wurk\Security\Contracts\PlatformSettings;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Contracts\SiteTemplates;
use Wurk\Website\Models\Page;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 71: a business's Shop Local page is its full profile; sample businesses show their design's whole example business. */

beforeEach(function () {
    $this->createShards(1);
    $this->artisan('website:install-templates');
    $this->root = 'https://'.config('wurk.domains.root');
});

it('shows a sample business as a full profile — photos, prices, story, team, hours, example reviews — with no contact details', function () {
    app(SampleBusinesses::class)->add();
    $l = Listing::query()->where('handle', 'sample-bright-minds-tutoring')->firstOrFail();
    expect($l->photo)->not->toBeNull()->and(count($l->gallery))->toBeGreaterThan(3)
        ->and(collect($l->services)->where('price', '>', 0)->count())->toBeGreaterThan(3)
        ->and($l->hours)->toHaveCount(7)
        ->and($l->profile['team'][0]['name'])->toBe('Nokuthula Zulu');

    $this->get($this->root.'/b/sample-bright-minds-tutoring')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Marketing::Listing')
        ->where('listing.sample', true)->where('listing.profile.address', null)->where('listing.profile.email', null)->where('listing.phone', null)
        ->where('listing.cta.label', 'Book a free assessment')->has('listing.profile.testimonials', 3)->has('listing.profile.highlights')
        ->where('listing.profile.team.0.role', 'Maths')->where('listing.open', fn ($o) => $o !== null));
    $this->get($this->root.'/find')->assertInertia(fn (Assert $p) => $p->where('results', fn ($r) => collect($r)->every(fn ($c) => $c['photo'] !== null)));
});

it('brings older samples up to date once on deploy, and never brings back samples HQ removed', function () {
    app(SampleBusinesses::class)->add();
    app(PlatformSettings::class)->set('directory.samples_version', 1, null); // made before Sprint 71
    Queue::fake();
    $this->artisan('directory:samples --upgrade')->assertSuccessful();
    Queue::assertPushed(AddSampleBusinesses::class);

    // The job refills the sites that are already live (and adds none).
    expect(app(SampleBusinesses::class)->add())->toBe(0)
        ->and(app(SampleBusinesses::class)->needsUpgrade())->toBeFalse();

    app(SampleBusinesses::class)->remove();
    app(PlatformSettings::class)->set('directory.samples_version', 1, null);
    Queue::fake();
    $this->artisan('directory:samples --upgrade')->assertSuccessful();
    Queue::assertNotPushed(AddSampleBusinesses::class);
});

it('opens the influencer directory ("Creators" in the menu) by default', function () {
    expect(app(Directories::class)->influencersOn())->toBeTrue();
    $this->get($this->root.'/')->assertInertia(fn (Assert $p) => $p->where('influencersOn', true));
});

/* Sprint 72: the owner sees how complete their profile is, edits each part where it lives on their website, or adds it. */

it('shows the owner their profile strength, where to edit each part on their website, and adds a missing section', function () {
    $shop = $this->createTenant('fresh-cuts', name: 'Fresh Cuts');
    $p = app(PackageCatalog::class)->create(['key' => 'start', 'name' => 'Start', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 30000, 'yearly_price_cents' => 300000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 0, 'multi_branch' => false,
        'max_branches' => 1, 'custom_domain' => true, 'monthly_credits' => 0, 'managed_fee_cents' => null, 'modules' => ['website']], null);
    app(Catalog::class)->subscribe($shop->id, $p->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $owner = $this->person();
    $this->member($owner, $shop);
    app(TenantContext::class)->run($shop, function () use ($owner) {
        app(Team::class)->add($owner->id, 'Owner', 'owner');
        app(SiteTemplates::class)->apply('barbershop-classic');
    });
    $url = 'http://'.config('wurk.domains.app').'/fresh-cuts/directory';

    $this->actingAs($owner)->get($url)->assertOk()->assertInertia(fn (Assert $p) => $p->component('Marketing::Tenant/Listing')
        ->where('strength.percent', fn ($n) => $n >= 0 && $n < 100)->has('strength.parts', 13)
        ->where('links.logo', fn ($l) => str_contains((string) $l, '/website/branding'))
        ->where('links.cover', fn ($l) => str_contains((string) $l, '/website/pages/'))
        ->where('links.accreditations', null)); // this design has no accreditations section

    $this->actingAs($owner)->post($url.'/sections', ['section' => 'accreditations'])->assertRedirectContains('/website/pages/')->assertSessionHas('status');
    $has = app(TenantContext::class)->run($shop, fn () => Page::query()->get()->contains(fn ($pg) => str_contains((string) $pg->draft, '"Accreditations"')));
    expect($has)->toBeTrue();
    $this->actingAs($owner)->get($url)->assertInertia(fn (Assert $p) => $p->where('links.accreditations', fn ($l) => $l !== null));
    $this->actingAs($owner)->post($url.'/sections', ['section' => 'nonsense'])->assertSessionHasErrors('section');
    $this->actingAs($owner)->post($url.'/refresh')->assertSessionHas('status');

    // 76: what Shop Local did for them (nothing yet), and Shop Local in their reports
    $this->actingAs($owner)->get($url)->assertInertia(fn (Assert $p) => $p->where('results.totals.views', 0)->where('results.site.bookings', 0)->has('results.daily'));
    $listing = Listing::query()->where('handle', 'fresh-cuts')->firstOrFail();
    $listing->update(['visible' => true]);
    DirectoryStats::add([(string) $listing->tenant_id], 'views');
    DirectoryStats::add([(string) $listing->tenant_id], 'book');
    $section = app(TenantContext::class)->run($shop, fn () => app(ShopLocalResults::class)->section(ReportPeriod::named('this-week', 'Africa/Johannesburg')));
    expect($section['title'])->toBe('Shop Local')->and($section['metrics'][1]['value'])->toBe(1)->and($section['metrics'][2]['value'])->toBe(1);

    // 74: their place on the map
    $this->actingAs($owner)->put($url.'/pin', ['lat' => -26.2401, 'lng' => 27.9089])->assertSessionHas('status');
    expect(Listing::query()->where('handle', 'fresh-cuts')->first()?->only(['lat', 'lng', 'pin_source']))->toBe(['lat' => -26.2401, 'lng' => 27.9089, 'pin_source' => 'owner']);
    $this->actingAs($owner)->get($url)->assertInertia(fn (Assert $p) => $p->where('listing.pin.lat', -26.2401)->has('mapStyle'));
    $this->actingAs($owner)->put($url.'/pin', ['lat' => 120, 'lng' => 27])->assertSessionHasErrors('lat');
    $this->actingAs($owner)->put($url.'/pin', ['lat' => null, 'lng' => null])->assertSessionHas('status');
    expect(Listing::query()->where('handle', 'fresh-cuts')->value('lat'))->toBeNull();
});

it('scores a complete profile at 100% and an empty one at 0%', function () {
    $full = new Listing(['logo' => '/storage/logo.png', 'summary' => str_repeat('Fresh fades and beard trims in Soweto. ', 2), 'phone' => '011 000 0000',
        'services' => [['name' => 'a', 'price' => 100, 'from' => false], ['name' => 'b', 'price' => 100, 'from' => false], ['name' => 'c', 'price' => 100, 'from' => false]],
        'hours' => array_fill(0, 7, ['opens' => '08:00', 'closes' => '17:00']),
        'lat' => -26.2, 'lng' => 28.0, 'profile' => ['own_cover' => true, 'own_photos' => 8, 'highlights' => ['x', 'y'], 'about' => [['t']], 'team' => [['n']], 'faqs' => [1, 2, 3], 'accreditations' => [1]]]);
    expect(ProfileStrength::of($full)['percent'])->toBe(100)
        ->and(ProfileStrength::of(new Listing(['services' => [], 'profile' => []]))['percent'])->toBe(0);
});
