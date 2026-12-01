<?php

declare(strict_types=1);

namespace Wurk\Growth\Console;

use Illuminate\Console\Command;
use Wurk\Growth\Support\Coach;

/** Hourly (Sprint 39): Monday mornings, each business's weekly coaching, to its owners on WhatsApp. */
final class CoachCommand extends Command
{
    protected $signature = 'growth:coach';

    protected $description = 'Write and send the owners’ weekly coaching (Mondays from 07:00, each business’s time)';

    public function handle(): int
    {
        $this->info('Coaching written: '.Coach::sendDue().'.');

        return self::SUCCESS;
    }
}
