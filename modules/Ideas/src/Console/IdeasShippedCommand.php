<?php

declare(strict_types=1);

namespace Wurk\Ideas\Console;

use Illuminate\Console\Command;
use Wurk\Ideas\Support\ShippedIdeas;

/**
 * Sprint 102: run by the deploy with the released commits' messages on stdin (or --file), like watchtower:fixes-released:
 *
 *     git log --since='90 days ago' --format='%H%x1f%B%x1e' | php artisan ideas:shipped
 */
final class IdeasShippedCommand extends Command
{
    protected $signature = 'ideas:shipped {--file= : Read the commit messages from this file instead of stdin}';

    protected $description = 'Mark the owners’ ideas that released commits say they ship ("Ships IDEA-…") as live';

    public function handle(ShippedIdeas $shipped): int
    {
        $file = $this->option('file');
        $log = is_string($file) && $file !== '' ? (string) @file_get_contents($file) : (string) stream_get_contents(STDIN);
        $result = $shipped->apply(ShippedIdeas::parse($log));
        foreach (['shipped' => 'Live', 'already_live' => 'Already live', 'not_found' => 'Not on this server'] as $key => $label) {
            if ($result[$key] !== []) {
                $this->line("{$label}: ".implode(', ', $result[$key]));
            }
        }
        $this->info(count($result['shipped']).' idea(s) marked live by this release.');

        return self::SUCCESS;
    }
}
