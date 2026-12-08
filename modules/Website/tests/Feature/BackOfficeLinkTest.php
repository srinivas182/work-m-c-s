<?php

declare(strict_types=1);

use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/** Sprint 96: {website}/admin takes owners to their back office, so the website's address is the only one to remember. */
beforeEach(function () {
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $this->site = 'http://glow-salon.'.config('wurk.domains.root');
});

it('sends /admin on the website to the business’s back office, where signing in happens', function () {
    $this->get($this->site.'/admin')->assertRedirect(route('tenant.home', ['tenant' => 'glow-salon']));
    expect(route('tenant.home', ['tenant' => 'glow-salon']))->toBe('http://'.config('wurk.domains.app').'/glow-salon');

    $this->get(route('tenant.home', ['tenant' => 'glow-salon']))->assertRedirect(); // signed out: off to sign in first
});

it('knows no back office for a business that doesn’t exist, and keeps /admin and /account from becoming page addresses', function () {
    $this->get('http://no-such-biz.'.config('wurk.domains.root').'/admin')->assertNotFound();
    expect(config('website.reserved_slugs'))->toContain('admin', 'account');
});
