<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\FakeOtpChannel;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Identity\Models\Identity;
use Wurk\Identity\Otp\OtpManager;

/* 122.6: a password first everywhere, a fixed code on test servers, and a password set from the server. */

uses(InteractsWithIdentity::class, InteractsWithShards::class);

beforeEach(fn () => $this->useFakeOtpChannel());

it('asks for a password first, with a code one tap away', function () {
    config(['wurk.identity.sign_in_first' => 'password']);

    $this->get($this->app('/sign-in'))->assertInertia(fn (Assert $p) => $p->component('Identity::Password'));
    $this->get($this->admin('/sign-in'))->assertInertia(fn (Assert $p) => $p->component('Identity::Password'));
    $this->get($this->app('/sign-in?with=code'))->assertInertia(fn (Assert $p) => $p->component('Identity::SignIn'));
});

it('uses the test code on a test server, and says so', function () {
    config(['wurk.identity.otp.test_code' => '123456']);
    $person = $this->person(['email' => 'thandi@glow.co.za']);

    $this->post($this->app('/sign-in/code'), ['identifier' => 'thandi@glow.co.za'])->assertRedirect();
    expect(FakeOtpChannel::$codes['thandi@glow.co.za'])->toBe('123456');
    $this->get($this->app('/sign-in/code'))->assertInertia(fn (Assert $p) => $p->where('testCode', '123456'));
    $this->post($this->app('/sign-in/code/verify'), ['code' => '123456']);
    $this->assertAuthenticatedAs($person);
});

it('never uses a test code in production', function () {
    config(['wurk.identity.otp.test_code' => '123456']);
    expect(OtpManager::testCode())->toBe('123456');
    app()->detectEnvironment(fn () => 'production');
    expect(OtpManager::testCode())->toBeNull();
    config(['wurk.identity.otp.test_code' => 'abc']);
    app()->detectEnvironment(fn () => 'staging');
    expect(OtpManager::testCode())->toBeNull(); // only digits
});

it('sets a super admin’s password from the server, asked twice and never shown', function () {
    $this->staffWithRole('super-admin', 'hq@wurk.co.za');

    $this->artisan('identities:password', ['email' => 'hq@wurk.co.za'])
        ->expectsQuestion('New password (at least 10 characters)', 'hq password for testing')
        ->expectsQuestion('The same password again', 'hq password for testing')
        ->assertSuccessful();
    expect(Hash::check('hq password for testing', Identity::query()->where('email', 'hq@wurk.co.za')->value('password')))->toBeTrue();

    $this->artisan('identities:password', ['email' => 'hq@wurk.co.za'])
        ->expectsQuestion('New password (at least 10 characters)', 'another long password')
        ->expectsQuestion('The same password again', 'not the same one')
        ->assertFailed();
    $this->artisan('identities:password', ['email' => 'nobody@wurk.co.za'])->assertFailed();
});
