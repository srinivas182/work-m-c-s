<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithShards;
use Wurk\Marketing\Models\Listing;
use Wurk\Marketing\Support\Directory;
use Wurk\Marketing\Support\DirectoryStats;

uses(InteractsWithShards::class);

/* Sprint 74: Shop Local's filters, "near me", saved businesses, the map, and a QR code to each profile. */

beforeEach(function () {
    $this->createShards(1);
    $this->root = 'https://'.config('wurk.domains.root');
    $row = function (string $handle, array $extra) {
        $t = $this->createTenant($handle, name: ucwords(str_replace('-', ' ', $handle)));
        Listing::query()->create(['tenant_id' => $t->id, 'handle' => $handle, 'name' => ucwords(str_replace('-', ' ', $handle)), 'website' => "https://{$handle}.example/",
            'visible' => true, 'listed' => true, 'trade' => 'salon-beauty', 'services' => [], 'search' => $handle, ...$extra]);
    };
    $allWeek = array_fill(0, 7, ['opens' => '00:00', 'closes' => '23:59']);
    $row('soweto-cuts', ['lat' => -26.24, 'lng' => 27.909, 'pin_source' => 'owner', 'verified' => true, 'rating' => 4.6, 'price_from' => 8000, 'trust_score' => 70, 'hours' => $allWeek]);
    $row('sandton-spa', ['lat' => -26.107, 'lng' => 28.056, 'pin_source' => 'owner', 'google_rating' => 4.2, 'price_from' => 60000, 'trust_score' => 80]);
    $row('durban-nails', ['lat' => -29.85, 'lng' => 31.02, 'pin_source' => 'owner', 'rating' => 3.9, 'price_from' => 15000, 'trust_score' => 90, 'hours' => array_fill(0, 7, ['opens' => '', 'closes' => ''])]);
    $row('no-pin-braids', ['trust_score' => 50, 'price_from' => null]);
});

it('filters by open now, verified, rated 4+ and a highest starting price', function () {
    $handles = fn (string $q) => collect($this->get($this->root.'/find?'.$q)->assertOk()->viewData('page')['props']['results'])->pluck('handle')->all();
    expect($handles(''))->toBe(['durban-nails', 'sandton-spa', 'soweto-cuts', 'no-pin-braids']) // most trusted first
        ->and($handles('open=1'))->toBe(['soweto-cuts'])
        ->and($handles('verified=1'))->toBe(['soweto-cuts'])
        ->and($handles('rated=1'))->toBe(['sandton-spa', 'soweto-cuts']) // WURK or Google rating
        ->and($handles('max=200'))->toBe(['durban-nails', 'soweto-cuts']) // from R200 or less
        ->and($handles('saved=no-pin-braids,soweto-cuts'))->toBe(['soweto-cuts', 'no-pin-braids'])
        ->and($handles('saved=-'))->toBe([]);
    $this->get($this->root.'/find?open=1&view=map')->assertInertia(fn (Assert $p) => $p->where('filters.open', true)->where('filters.view', 'map')
        ->where('results.0.pin.lat', -26.24)->has('mapStyle'));
});

it('finds the nearest businesses that have a pin, within about 100 km, with how far each is', function () {
    // Standing in Braamfontein, Johannesburg.
    $this->get($this->root.'/find?lat=-26.19&lng=28.03')->assertInertia(fn (Assert $p) => $p->where('filters.near', true)->where('total', 2)
        ->where('results.0.handle', 'sandton-spa')->where('results.0.km', fn ($km) => $km > 8 && $km < 11)
        ->where('results.1.handle', 'soweto-cuts')->where('results.1.km', fn ($km) => $km > 12 && $km < 15)); // Durban is too far; no pin, not near
    expect(Directory::km(-26.19, 28.03, -29.85, 31.02))->toBeGreaterThan(480)->toBeLessThan(520);
    $this->get($this->root.'/find?lat=abc&lng=28')->assertInertia(fn (Assert $p) => $p->where('filters.near', false)->where('total', 4));
});

it('gives each profile a QR code and its place on the map, and lets search engines know where it is', function () {
    $r = $this->get($this->root.'/b/soweto-cuts/qr.svg')->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
    expect($r->getContent())->toContain('<svg');
    $this->get($this->root.'/b/soweto-cuts')->assertInertia(fn (Assert $p) => $p->where('listing.pin.lat', -26.24)
        ->where('listing.qr', fn ($u) => str_ends_with($u, '/b/soweto-cuts/qr.svg'))->where('listing.map', fn ($m) => str_contains($m, 'destination=-26.24,27.909')));
    expect($this->get($this->root.'/b/soweto-cuts')->getContent())->toContain('GeoCoordinates');
    $this->get($this->root.'/b/nobody-here/qr.svg')->assertNotFound();
});

it('lets the map draw: its tiles and its worker are allowed', function () {
    $csp = (string) $this->get($this->root.'/find')->headers->get('Content-Security-Policy');
    expect($csp)->toMatch('#connect-src [^;]*https://tiles\.openfreemap\.org#')->toMatch('#img-src [^;]*https://tiles\.openfreemap\.org#')->toContain("worker-src 'self' blob:");
});

/* Sprint 76: what Shop Local does for each business — counts only. */

it('counts searches, profile views and taps (never robots), and tags links to the business’s site', function () {
    $ua = ['User-Agent' => 'Mozilla/5.0 (iPhone)'];
    $this->get($this->root.'/find', $ua)->assertOk();
    $this->get($this->root.'/b/soweto-cuts', $ua)->assertInertia(fn (Assert $p) => $p->where('listing.website', 'https://soweto-cuts.example/?utm_source=shoplocal'));
    $this->get($this->root.'/b/soweto-cuts', ['User-Agent' => 'Googlebot/2.1'])->assertOk(); // not counted
    $this->post($this->root.'/b/soweto-cuts/tap', ['kind' => 'whatsapp'], $ua)->assertNoContent();
    $this->post($this->root.'/b/soweto-cuts/tap', ['kind' => 'whatsapp'], $ua)->assertNoContent();
    $this->post($this->root.'/b/soweto-cuts/tap', ['kind' => 'nonsense'], $ua)->assertNoContent();
    $this->post($this->root.'/b/nobody/tap', ['kind' => 'call'], $ua)->assertNoContent();

    $tenant = Listing::query()->where('handle', 'soweto-cuts')->value('tenant_id');
    $day = now('Africa/Johannesburg')->toDateString();
    $stats = DirectoryStats::between((string) $tenant, $day, $day)['totals'];
    expect($stats)->toMatchArray(['shown' => 1, 'views' => 1, 'whatsapp' => 2, 'call' => 0]);
    expect(DirectoryStats::between((string) Listing::query()->where('handle', 'durban-nails')->value('tenant_id'), $day, $day)['totals']['shown'])->toBe(1);
});
