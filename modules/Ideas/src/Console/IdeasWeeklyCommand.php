<?php

declare(strict_types=1);

namespace Wurk\Ideas\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Wurk\Ideas\Mail\IdeaMail;
use Wurk\Ideas\Support\IdeaBoard;
use Wurk\Security\Contracts\PlatformSettings;

/** Sprint 102: Monday's email to HQ — new ideas this week, what waits for a decision, the most asked. Nothing new, no email. */
final class IdeasWeeklyCommand extends Command
{
    protected $signature = 'ideas:weekly';

    protected $description = 'Email WURK HQ the week’s owners’ ideas';

    public function handle(IdeaBoard $board, PlatformSettings $settings): int
    {
        $week = $board->week();
        $to = self::recipients($settings);
        if ($week['new'] === 0 || $to === []) {
            $this->info('Nothing to send.');

            return self::SUCCESS;
        }
        $lines = ["{$week['new']} new idea".($week['new'] === 1 ? '' : 's').' from owners this week'.($week['by_industry'] !== [] ? ': '.implode(', ', array_map(fn ($n, $k) => "{$n} {$k}", $week['by_industry'], array_keys($week['by_industry']))) : '').'.'];
        $lines[] = "{$week['loose']} waiting to be grouped.";
        if ($week['answered'] > 0) {
            $lines[] = "{$week['answered']} matched something already built and were answered automatically.";
        }
        if ($week['owed'] > 0) {
            $lines[] = "{$week['owed']} thank-you credit payment".($week['owed'] === 1 ? '' : 's').' waiting for you.';
        }
        if ($week['top'] !== []) {
            $lines = [...$lines, '', 'Most asked:'];
            foreach ($week['top'] as $t) {
                $lines[] = "- {$t['code']}: {$t['title']} ({$t['businesses']} business".($t['businesses'] === 1 ? '' : 'es').')';
            }
        }
        foreach ($to as $email) {
            Mail::to($email)->send(new IdeaMail("Owners’ ideas this week: {$week['new']} new", $lines, route('admin.ideas')));
        }
        $this->info('Sent to '.count($to).'.');

        return self::SUCCESS;
    }

    /** @return list<string> Who gets it: Admin → Owner ideas, or else whoever gets Watchtower's alerts. */
    public static function recipients(PlatformSettings $settings): array
    {
        $saved = $settings->get('ideas.recipients');
        if (! is_array($saved) || $saved === []) {
            $saved = $settings->get('watchtower.recipients');
        }

        return array_values(array_filter(is_array($saved) ? $saved : (array) config('wurk.watchtower.recipients', []), 'is_string'));
    }
}
