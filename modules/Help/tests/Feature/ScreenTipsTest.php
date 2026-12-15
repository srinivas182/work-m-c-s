<?php

declare(strict_types=1);

use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Help\Support\Screens;
use Wurk\Tenancy\Contracts\TenantContext;

/* Sprint 122.1: "?" says how each key screen works, even before an article is written. */

uses(InteractsWithIdentity::class, InteractsWithShards::class);

it('has tips only for screens that exist', function () {
    $screens = app(Screens::class)->all();
    foreach (array_keys((array) config('help.screen_tips')) as $screen) {
        expect($screens)->toContain($screen);
    }
});

it('gives a screen’s tips with its help, and none for a search', function () {
    $this->createShards(1);
    $glow = $this->createTenant('glow-salon');
    $owner = $this->person();
    $this->member($owner, $glow);
    app(TenantContext::class)->run($glow, fn () => app(Team::class)->add($owner->id, 'Owner', 'owner'));
    $this->actingAs($owner)->getJson($this->app('/_help?screen=Shop::Orders'))->assertOk()
        ->assertJsonPath('tips.0', fn ($t) => str_starts_with((string) $t, 'The board shows every open order.'));
    $this->actingAs($owner)->getJson($this->app('/_help?q=orders'))->assertJsonPath('tips', []);
});
