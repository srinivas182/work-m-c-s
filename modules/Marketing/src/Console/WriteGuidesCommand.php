<?php

declare(strict_types=1);

namespace Wurk\Marketing\Console;

use Illuminate\Console\Command;
use Wurk\Marketing\Support\Guides;

/** Daily (Sprint 32): WURK AI writes the day's guide drafts for WURK's site (Admin sets how many, and whether they publish themselves). */
final class WriteGuidesCommand extends Command
{
    protected $signature = 'marketing:write-guides';

    protected $description = 'Write today’s guide drafts for WURK’s site';

    public function handle(Guides $guides): int
    {
        $n = $guides->writeToday();
        $this->info("{$n} guide(s) written.");

        return self::SUCCESS;
    }
}
