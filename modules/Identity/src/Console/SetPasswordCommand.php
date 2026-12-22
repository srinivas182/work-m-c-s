<?php

declare(strict_types=1);

namespace Wurk\Identity\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Wurk\Identity\Models\Identity;
use Wurk\Identity\Support\Destination;
use Wurk\Identity\Support\PasswordPolicy;

/**
 * 122.6: set (or reset) someone's password from the server — the first super admin, or anyone locked out while email
 * isn't set up yet. Asked for twice and never shown, so it stays out of the shell's history.
 */
final class SetPasswordCommand extends Command
{
    protected $signature = 'identities:password {email : Their email address}';

    protected $description = 'Set or reset the password of a WURK ID (asked for, never shown)';

    public function handle(): int
    {
        $email = Destination::parse((string) $this->argument('email'), 'email')->value;
        $identity = Identity::query()->where('email', $email)->first();
        if ($identity === null) {
            $this->components->error("No WURK ID for {$email}. Create it first: php artisan identities:create {$email} --staff");

            return self::FAILURE;
        }

        $password = (string) $this->secret('New password (at least '.(int) config('wurk.identity.password.min_length', 10).' characters)');
        $validator = Validator::make(['password' => $password], ['password' => PasswordPolicy::rules()]);
        if ($validator->fails()) {
            $this->components->error($validator->errors()->first('password'));

            return self::FAILURE;
        }
        if ((string) $this->secret('The same password again') !== $password) {
            $this->components->error('The two passwords don’t match. Nothing changed.');

            return self::FAILURE;
        }

        $identity->forceFill(['password' => $password])->save();
        $this->components->info("Password set for {$email}. Sign in with it at the sign-in page.");

        return self::SUCCESS;
    }
}
