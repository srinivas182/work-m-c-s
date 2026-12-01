<?php

declare(strict_types=1);

namespace Wurk\Marketing\Console;

use Illuminate\Console\Command;
use Wurk\Marketing\Support\Directory;

/** Nightly (Sprint 34): every listing in step with its business's website. */
final class RefreshDirectoryCommand extends Command
{
    protected $signature = 'marketing:directory-refresh';

    protected $description = 'Bring the WURK Directory in step with businesses’ websites';

    public function handle(Directory $directory): int
    {
        $this->info($directory->refreshAll().' business(es) listed.');

        return self::SUCCESS;
    }
}
