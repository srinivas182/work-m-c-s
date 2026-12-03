<?php

declare(strict_types=1);

namespace Wurk\Plans\Console;

use Illuminate\Console\Command;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Models\Package;
use Wurk\Plans\Support\StandardPackages;

/**
 * Development and testing only: three example packages so signup and pricing
 * have something to show until WURK sets the real line-up in the admin.
 */
final class SeedPlaceholderPackagesCommand extends Command
{
    protected $signature = 'packages:seed-placeholders {--replace : Retire the old example packages (Starter, Growth) and bring Pro up to date (test servers)}';

    protected $description = 'Create the three packages (Start, Grow, Pro) if none exist — not for production; WURK sets the real ones in the admin';

    public function handle(PackageCatalog $catalog): int
    {
        if (app()->environment('production')) {
            $this->components->error('Placeholder packages are for development and testing only.');

            return self::FAILURE;
        }
        $replace = (bool) $this->option('replace');
        if (! $replace && Package::query()->exists()) {
            $this->components->info('Packages already exist; nothing to do.');

            return self::SUCCESS;
        }

        app(StandardPackages::class)->install(null);
        if ($replace) {
            foreach (Package::query()->whereIn('key', ['starter', 'growth'])->where('status', 'active')->get() as $old) {
                $catalog->archive($old, true);
            }
        }

        $this->components->info('Created Start (R299), Grow (R699) and Pro (R1,499) a month including VAT — change them in Admin → Packages.');

        return self::SUCCESS;
    }
}
