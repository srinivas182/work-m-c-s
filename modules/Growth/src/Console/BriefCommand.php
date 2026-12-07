<?php

declare(strict_types=1);

namespace Wurk\Growth\Console;

use Illuminate\Console\Command;
use Wurk\Growth\Support\DailyBrief;

/** Every 15 minutes (Sprint 85): the morning brief, the end-of-day check and Monday's "what WURK brought you", as pushes. */
final class BriefCommand extends Command
{
    protected $signature = 'growth:brief';

    protected $description = 'Push the day ahead (07:30), how the day went (18:00) and, on Mondays, what WURK brought last week — each business’s time';

    public function handle(): int
    {
        $this->info('Pushes sent: '.DailyBrief::pushAll().'.');

        return self::SUCCESS;
    }
}
