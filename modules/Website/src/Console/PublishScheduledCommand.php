<?php

declare(strict_types=1);

namespace Wurk\Website\Console;

use Illuminate\Console\Command;
use Wurk\Website\Support\ScheduledPublishing;

/** Sprint 81: pages and posts whose time has come go live (every five minutes). */
final class PublishScheduledCommand extends Command
{
    protected $signature = 'website:publish-scheduled';

    protected $description = 'Publish pages and posts scheduled for now';

    public function handle(ScheduledPublishing $scheduled): int
    {
        $this->info($scheduled->publishDue().' published.');

        return self::SUCCESS;
    }
}
