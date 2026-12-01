<?php

declare(strict_types=1);

// The bare admin. and app. addresses go to where people work, not the placeholder page.

it('sends the bare admin address to the staff dashboard', function () {
    $this->get('http://'.config('wurk.domains.admin').'/')->assertRedirect(route('admin.home'));
});

it('sends the bare app address to your businesses', function () {
    $this->get('http://'.config('wurk.domains.app').'/')->assertRedirect(route('identity.businesses'));
});

it('leaves the root domain to the marketing site', function () {
    $this->get('http://'.config('wurk.domains.root').'/')->assertOk();
});
