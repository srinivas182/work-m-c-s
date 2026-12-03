<?php

declare(strict_types=1);

namespace Wurk\Plans\Console;

use Illuminate\Console\Command;
use Wurk\Plans\Models\Package;
use Wurk\Plans\Support\StandardPackages;

/**
 * Every deploy (config/release.php): a new installation starts with Start, Grow and Pro on sale, so sign-up works from
 * the first day. Only when there are no packages at all — once WURK has any (on sale or archived), they're left alone,
 * and staff change prices and contents in Admin → Packages.
 */
final class InstallDefaultPackagesCommand extends Command
{
    protected $signature = 'packages:install-defaults';

    protected $description = 'Put Start, Grow and Pro on sale on a new installation (does nothing once any package exists)';

    public function handle(StandardPackages $standard): int
    {
        if (Package::query()->exists()) {
            $this->components->info('Packages already exist; nothing to do.');

            return self::SUCCESS;
        }
        $standard->install(null);
        $this->components->info('Start, Grow and Pro are on sale (R299, R699 and R1,499 a month including VAT) — change them in Admin → Packages.');

        return self::SUCCESS;
    }
}
