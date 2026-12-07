<?php

declare(strict_types=1);

namespace Wurk\Watchtower\Console;

use Illuminate\Console\Command;
use Wurk\Watchtower\Support\ReleasedFixes;

/**
 * Sprint 93: run by the deploy after the release steps, with the released commits' messages on stdin (or --file):
 *
 *     git log --since='90 days ago' --format='%H%x1f%B%x1e' | php artisan watchtower:fixes-released
 */
final class FixesReleasedCommand extends Command
{
    protected $signature = 'watchtower:fixes-released {--file= : Read the commit messages from this file instead of stdin}';

    protected $description = 'Mark the Watchtower problems that released commits say they fix ("Fixes WT-…") as fixed';

    public function handle(ReleasedFixes $fixes): int
    {
        $file = $this->option('file');
        $log = is_string($file) && $file !== '' ? (string) @file_get_contents($file) : (string) stream_get_contents(STDIN);
        $result = $fixes->apply(ReleasedFixes::parse($log));

        foreach (['marked_fixed' => 'Marked fixed', 'already_closed' => 'Already fixed or ignored', 'not_found' => 'Not on this server'] as $key => $label) {
            if ($result[$key] !== []) {
                $this->line("{$label}: ".implode(', ', $result[$key]));
            }
        }
        $this->info(count($result['marked_fixed']).' problem(s) marked fixed by this release.');

        return self::SUCCESS;
    }
}
