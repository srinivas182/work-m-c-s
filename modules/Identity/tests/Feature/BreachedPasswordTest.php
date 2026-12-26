<?php

declare(strict_types=1);

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Wurk\Identity\Support\PasswordPolicy;

/* Sprint 130: passwords from known data breaches are refused; only a 5-character hash prefix leaves WURK. */

beforeEach(fn () => config(['wurk.identity.password.breach_check' => true]));

it('refuses a password found in a breach, sending only the first five characters of its hash', function () {
    $hash = strtoupper(sha1('correct horse battery'));
    Http::fake(['api.pwnedpasswords.com/range/*' => Http::response("0018A45C4D1DEF81644B54AB7F969B88D65:0\r\n".substr($hash, 5).":42\r\nFFFFF00000000000000000000000000000000:3")]);

    $v = Validator::make(['password' => 'correct horse battery'], ['password' => PasswordPolicy::rules()]);
    expect($v->fails())->toBeTrue()->and($v->errors()->first('password'))->toContain('appeared in a data breach');
    Http::assertSent(fn ($r) => $r->url() === 'https://api.pwnedpasswords.com/range/'.substr($hash, 0, 5) && $r->hasHeader('Add-Padding', 'true')
        && ! str_contains($r->url(), 'correct') && ! str_contains($r->url(), substr($hash, 5)));
});

it('allows a password not in any breach, a padding line with count 0, and keeps working when the service is down', function () {
    $hash = strtoupper(sha1('a long phrase only I know'));
    Http::fake(['api.pwnedpasswords.com/range/*' => Http::response(substr($hash, 5).":0\r\nABCDEF0000000000000000000000000000000:7")]);
    expect(Validator::make(['password' => 'a long phrase only I know'], ['password' => PasswordPolicy::rules()])->fails())->toBeFalse();

    Http::fake(['api.pwnedpasswords.com/range/*' => Http::response('', 503)]);
    expect(Validator::make(['password' => 'a long phrase only I know'], ['password' => PasswordPolicy::rules()])->fails())->toBeFalse();

    Http::fake(fn () => throw new ConnectionException('timed out'));
    expect(Validator::make(['password' => 'a long phrase only I know'], ['password' => PasswordPolicy::rules()])->fails())->toBeFalse();
});
