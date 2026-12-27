<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeOtpChannel;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test case binding
|--------------------------------------------------------------------------
| Feature tests (platform-level and every module's tests/Feature) boot the
| full Laravel application. Unit tests run without it.
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', '../modules/*/tests/Feature');

/*
| Sign-up helpers (Sprint 131: sign-up asks for an email and a mobile number, each confirmed with its own code).
*/

/** A made-up South African mobile number for this email, the same every time ("7xxxxxxxx", without the leading 0). */
function signupPhone(string $email): string
{
    return '7'.str_pad((string) (crc32(strtolower($email)) % 100000000), 8, '0', STR_PAD_LEFT);
}

/** @return array{code: string, phone_code: string} the codes just sent to this sign-up's email and mobile */
function signupCodes(string $email): array
{
    return ['code' => FakeOtpChannel::$codes[strtolower($email)], 'phone_code' => FakeOtpChannel::$codes['+27'.signupPhone($email)]];
}
