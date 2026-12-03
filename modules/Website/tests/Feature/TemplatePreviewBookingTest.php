<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithShards;
use Wurk\Website\Http\Controllers\TemplatePreviewBookingController;

uses(InteractsWithShards::class);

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
