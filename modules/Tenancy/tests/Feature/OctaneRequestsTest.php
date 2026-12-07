<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Tests\Support\InteractsWithShards;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Sharding\ShardConnections;

uses(InteractsWithShards::class);

/*
 * Octane keeps one application per worker but gives every request its own copy of the configuration. Shard
 * connections must land in the copy the request's database layer reads, or every business page fails with
 * "Database connection [shard_…] not configured". The test server hit this; CI doesn't run Octane, so this test
 * acts out what Octane does.
 */

function nextOctaneRequest(): void
{
    app()->instance('config', clone app('config')); // what Octane's CreateConfigurationSandbox does per request
}

function withoutConnection(string $name): void
{
    config(['database.connections' => array_diff_key((array) config('database.connections'), [$name => true])]);
    DB::purge($name); // and has made no connection to it yet
}

it('registers a shard in the configuration of the request that needs it', function () {
    [$shard] = $this->createShards(1);
    $glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    app(ShardConnections::class)->ensure($shard->id); // the worker's first request, kept by the singleton

    nextOctaneRequest();
    $name = ShardConnections::nameFor($shard->id);
    withoutConnection($name); // the new request's copy doesn't have it yet

    $count = app(TenantContext::class)->run($glow, fn () => DB::connection(app(TenantContext::class)->connectionName())->table('contacts')->count());

    expect($count)->toBe(0)->and(config("database.connections.{$name}"))->toBeArray();
});

it('re-registers the shard when the same business is entered again in a later request', function () {
    $this->createShards(1);
    $glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $context = app(TenantContext::class);
    $context->enter($glow);
    $name = $context->connectionName();

    nextOctaneRequest();
    withoutConnection($name);
    $context->enter($glow); // same business: used to return early, leaving this request without the connection

    expect(config("database.connections.{$name}"))->toBeArray()
        ->and(DB::connection($name)->table('contacts')->count())->toBe(0);
});
