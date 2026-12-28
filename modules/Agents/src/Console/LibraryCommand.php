<?php

declare(strict_types=1);

namespace Wurk\Agents\Console;

use Illuminate\Console\Command;
use Wurk\Agents\Support\AgentLibrary;

/** Sprint 134b: adds the Share & Earn library posts this installation doesn't have yet (runs on every deploy). */
final class LibraryCommand extends Command
{
    protected $signature = 'agents:library';

    protected $description = 'Add new Share & Earn library posts (never changes or restores posts HQ edited or deleted)';

    public function handle(AgentLibrary $library): int
    {
        $n = $library->sync();
        $this->components->info($n === 0 ? 'The post library is up to date.' : "{$n} new post".($n === 1 ? '' : 's').' added to the library.');

        return self::SUCCESS;
    }
}
