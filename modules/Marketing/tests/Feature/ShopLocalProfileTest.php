<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithShards;
use Wurk\Marketing\Jobs\AddSampleBusinesses;
use Wurk\Marketing\Models\Listing;
use Wurk\Marketing\Support\Directories;
use Wurk\Marketing\Support\SampleBusinesses;
use Wurk\Security\Contracts\PlatformSettings;

uses(InteractsWithShards::class);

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
