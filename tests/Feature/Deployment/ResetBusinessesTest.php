<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Identity\Models\Identity;
use Wurk\Plans\Models\Package;
use Wurk\Tenancy\Models\Tenant;

/* 122.6: a test server starts again from nothing — every business and non-staff person goes; HQ stays. */

uses(InteractsWithIdentity::class, InteractsWithShards::class);

beforeEach(function () {
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $this->wash = $this->createTenant('srini-car-wash', name: 'Srini Car Wash');
    $this->owner = $this->person(['email' => 'owner@glow.co.za']);
    $this->member($this->owner, $this->glow);
    $this->staff = $this->staffWithRole('super-admin', 'hq@wurk.co.za');
    DB::table('trial_claims')->insert(['fingerprint' => str_repeat('a', 64), 'tenant_id' => $this->glow->id, 'claimed_at' => now()]);
});

it('removes every business and every person who isn’t staff, and keeps HQ', function () {
    $this->artisan('wurk:reset-businesses', ['--confirm' => config('wurk.domains.root')])->assertSuccessful();

    expect(Tenant::query()->count())->toBe(0)
        ->and(Identity::query()->pluck('email')->all())->toBe(['hq@wurk.co.za'])
        ->and(DB::table('memberships')->count())->toBe(0)
        ->and(DB::table('trial_claims')->count())->toBe(0)
        ->and(DB::table('platform_staff')->count())->toBe(1)
        ->and(Package::query()->where('key', 'start')->firstOrFail()->currentVersion->modules)->toContain('website');

    $this->createTenant('glow-salon', name: 'Glow Salon'); // the address is free again
});

it('does nothing without the domain typed', function () {
    $this->artisan('wurk:reset-businesses', ['--confirm' => 'nope'])->assertFailed();
    expect(Tenant::query()->count())->toBe(2);
});

it('is never run in production', function () {
    app()->detectEnvironment(fn () => 'production');
    $this->artisan('wurk:reset-businesses', ['--confirm' => config('wurk.domains.root')])->assertFailed();
    expect(Tenant::query()->count())->toBe(2);
});
