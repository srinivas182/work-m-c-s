<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Bookings\Models\BookingHours;
use Wurk\Bookings\Models\BookingService;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\StarterBookings;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Contracts\SiteTemplates;
use Wurk\Website\Http\Controllers\TemplatePreviewBookingController;
use Wurk\Website\Models\SiteTemplate;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 70: a template preview can be tried as a customer would — its buttons open its own pages, and booking runs. */

beforeEach(function () {
    $this->artisan('website:install-templates', ['--only' => ['barbershop-classic']]);
    $this->base = 'http://'.config('wurk.domains.app').'/templates/barbershop-classic/preview';
});

it('tells the preview which page each link opens, and where its booking steps get times', function () {
    $this->get($this->base)->assertOk()->assertInertia(fn (Assert $p) => $p->component('Website::TemplatePreview')
        ->where('slugs.booking', 'booking')->where('bookApi', '/templates/barbershop-classic/preview/book'));
});

it('books on sample services and times, storing and sending nothing', function () {
    $services = $this->getJson($this->base.'/book/services')->assertOk()->json('services');
    expect($services[0]['name'])->toBe('Classic cut')->and($services[0]['duration'])->toBe(40)->and($services[0]['price_cents'])->toBe(18000)
        ->and($services[0]['members'][0]['name'])->toBe('Oom Piet');

    $monday = now('Africa/Johannesburg')->next('Monday')->format('Y-m-d');
    $times = $this->getJson($this->base.'/book/times?service=s1&date='.$monday)->assertOk()->json('times');
    expect($times)->not->toBeEmpty();
    $sunday = now('Africa/Johannesburg')->next('Sunday')->format('Y-m-d');
    expect($this->getJson($this->base.'/book/times?service=s1&date='.$sunday)->json('times'))->toBe([]);

    $this->postJson($this->base.'/book', ['service' => 's1', 'starts_at' => $times[0]['starts_at'], 'name' => 'Thandi', 'phone' => '082 555 0101', 'consent' => '1'])
        ->assertCreated()->assertJsonPath('preview', true)->assertJsonPath('service', 'Classic cut')
        ->assertJson(fn ($j) => $j->where('when', fn ($w) => str_contains($w, 'no booking was made'))->etc());
    $this->postJson($this->base.'/book', ['service' => 's1', 'starts_at' => $times[0]['starts_at'], 'name' => 'Thandi', 'phone' => '082 555 0101'])
        ->assertUnprocessable();

    $this->getJson($this->base.'/book/tables/times?date='.$monday.'&party=2')->assertOk()->assertJsonPath('max_party', 8);
    $this->getJson($this->base.'/book/classes')->assertOk()->assertJsonCount(4, 'classes');
    $this->getJson('http://'.config('wurk.domains.app').'/templates/no-such-design/preview/book/services')->assertNotFound();
});

it('reads how long a service takes', function (string $text, int $minutes) {
    expect(TemplatePreviewBookingController::minutes($text))->toBe($minutes);
})->with([['40 min', 40], ['1 hr', 60], ['1 hr 30 min', 90], ['1½ hrs', 90], ['2 hours', 120], ['', 45]]);

it('lets HQ set a design’s sample booking, which the preview books against', function () {
    $admin = $this->staffWithRole('super-admin');
    $admin_ = 'http://'.config('wurk.domains.admin').'/templates/barbershop-classic';
    $this->actingAs($admin)->get($admin_)->assertInertia(fn (Assert $p) => $p->where('booking.edited', false)->where('booking.services.0.name', 'Classic cut'));
    $hours = array_fill(0, 7, ['opens' => '', 'closes' => '']);
    $hours[0] = ['opens' => '10:00', 'closes' => '12:00']; // Mondays only
    $this->actingAs($admin)->put($admin_.'/booking', ['mode' => 'appointments', 'hours' => $hours,
        'services' => [['name' => 'Signature fade', 'minutes' => 50, 'price_cents' => 25000]]])->assertSessionHas('status');
    expect(SiteTemplate::query()->where('key', 'barbershop-classic')->value('booking'))->not->toBeNull();
    auth()->logout();

    expect($this->getJson($this->base.'/book/services')->json('services.0.name'))->toBe('Signature fade');
    $monday = now('Africa/Johannesburg')->next('Monday')->format('Y-m-d');
    $tuesday = now('Africa/Johannesburg')->next('Tuesday')->format('Y-m-d');
    $labels = array_column($this->getJson($this->base.'/book/times?service=s1&date='.$monday)->json('times'), 'label');
    expect($labels)->not->toBeEmpty()->and(array_diff($labels, ['10:00', '11:00']))->toBe([]) // within its hours (a few shown as taken)
        ->and($this->getJson($this->base.'/book/times?service=s1&date='.$tuesday)->json('times'))->toBe([]);

    $this->actingAs($admin)->put($admin_.'/booking', ['reset' => true]);
    expect($this->getJson($this->base.'/book/services')->json('services.0.name'))->toBe('Classic cut');
});

it('gives a business that signs up with a design its sample services and hours, with the owner, never over its own', function () {
    $this->createShards(1);
    $shop = $this->createTenant('fresh-cuts', name: 'Fresh Cuts');
    $p = app(PackageCatalog::class)->create(['key' => 'start', 'name' => 'Start', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 30000, 'yearly_price_cents' => 300000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 0, 'multi_branch' => false,
        'max_branches' => 1, 'custom_domain' => true, 'monthly_credits' => 0, 'managed_fee_cents' => null, 'modules' => ['website', 'bookings']], null);
    app(Catalog::class)->subscribe($shop->id, $p->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $owner = $this->person();
    $this->member($owner, $shop);
    app(TenantContext::class)->run($shop, function () use ($owner) {
        $member = app(Team::class)->add($owner->id, 'Owner', 'owner')->id;
        app(SiteTemplates::class)->apply('barbershop-classic');
        expect(BookingService::query()->count())->toBe(6)
            ->and(BookingService::query()->where('name', 'Classic cut')->value('price_cents'))->toBe(18000)
            ->and(BookingHours::query()->where('member_id', $member)->count())->toBe(6); // Monday to Saturday

        BookingService::query()->where('name', 'Classic cut')->update(['price_cents' => 20000]); // the owner's own price
        $again = app(StarterBookings::class)->seed(['mode' => 'appointments', 'services' => [['name' => 'Other', 'minutes' => 30, 'price_cents' => 100]], 'hours' => []]);
        expect($again)->toBe(0); // a business with its own services is never touched
        expect(BookingService::query()->count())->toBe(6)->and(BookingService::query()->where('name', 'Classic cut')->value('price_cents'))->toBe(20000);
    });
});

it('adds the design’s services switched off when the website goes live at sign-up, so no example price is shown (Sprint 97)', function () {
    $this->createShards(1);
    $shop = $this->createTenant('fresh-cuts', name: 'Fresh Cuts');
    $p = app(PackageCatalog::class)->create(['key' => 'start', 'name' => 'Start', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 30000, 'yearly_price_cents' => 300000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 0, 'multi_branch' => false,
        'max_branches' => 1, 'custom_domain' => true, 'monthly_credits' => 0, 'managed_fee_cents' => null, 'modules' => ['website', 'bookings']], null);
    app(Catalog::class)->subscribe($shop->id, $p->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $owner = $this->person();
    $this->member($owner, $shop);
    app(TenantContext::class)->run($shop, function () use ($owner) {
        app(Team::class)->add($owner->id, 'Owner', 'owner');
        app(SiteTemplates::class)->apply('barbershop-classic', servicesOn: false);
        expect(BookingService::query()->count())->toBe(6)
            ->and(BookingService::query()->where('active', true)->count())->toBe(0);
    });
});
