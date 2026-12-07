<?php

declare(strict_types=1);

namespace Wurk\Watchtower\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Wurk\Ai\Contracts\AiConversations;

/**
 * WURK AI, watched once an hour, for the hour that ended.
 *
 * Sprint 19.7 watched the AI receptionist and WURK's sales assistant. Sprint 90 extends this to every AI feature
 * (Ask WURK, website writing, slips, photos, posts, the coach) and to each provider and model. A bad key, an empty
 * balance or a retired model becomes one problem that names the provider and the error, whichever feature hit it.
 *
 * Failed steps where a fallback answered still count. Customers didn't notice, but WURK is paying for a backup and
 * one more failure leaves them with nothing.
 */
final readonly class AiChats
{
    /** A single AI step slower than this keeps a customer waiting too long. */
    public const SLOW_MS = 15_000;

    /** Features where a person is waiting on the reply, so slowness matters. Writing a website may take longer. */
    private const LIVE = ['receptionist', 'sales', 'assistant'];

    /** A provider or model failing this often (with at least MIN_STEPS tries) needs someone to look at it. */
    public const PROVIDER_MIN_STEPS = 3;

    public const PROVIDER_FAIL_SHARE = 0.5;

    public function __construct(private AiConversations $ai) {}

    public function evaluate(Recorder $recorder): int
    {
        $to = CarbonImmutable::now()->startOfHour();
        if (! Cache::add('watchtower:ai-chats:'.$to->format('YmdH'), true, now()->addHours(3))) {
            return 0; // this hour was looked at already
        }
        $from = $to->subHour();
        $when = $from->setTimezone('Africa/Johannesburg')->format('j M H:00');
        $rows = $this->ai->usage($from, $to, self::SLOW_MS);

        return $this->byFeature($recorder, $rows, $when) + $this->byProvider($recorder, $rows, $when);
    }

    /**
     * @param  list<array{task: string, task_name: string, provider: string, model: string, steps: int, failed: int, slow: int, slowest_ms: int, last_error: string|null}>  $rows
     */
    private function byFeature(Recorder $recorder, array $rows, string $when): int
    {
        $tasks = [];
        foreach ($rows as $r) {
            $t = $tasks[$r['task']] ?? ['name' => $r['task_name'], 'steps' => 0, 'failed' => 0, 'slow' => 0, 'slowest_ms' => 0];
            $tasks[$r['task']] = ['name' => $t['name'], 'steps' => $t['steps'] + $r['steps'], 'failed' => $t['failed'] + $r['failed'],
                'slow' => $t['slow'] + $r['slow'], 'slowest_ms' => max($t['slowest_ms'], $r['slowest_ms'])];
        }
        $found = 0;
        foreach ($tasks as $task => $h) {
            $name = $h['name'];
            if ($h['steps'] >= 10 && $h['failed'] / $h['steps'] >= 0.2) {
                $found++;
                $recorder->record(new Signal('check', "ai-chat-failing:{$task}", "AI failing: {$name}", severity: 'high',
                    message: "{$h['failed']} of {$h['steps']} AI steps failed in the hour from {$when} SAST. When no provider answers, people get a fallback or “WURK AI is busy”. Check Admin → WURK AI (keys, fallbacks, caps).",
                    location: "ai:{$task}", context: $h));
            }
            if (in_array($task, self::LIVE, true) && $h['slow'] >= 5) {
                $found++;
                $recorder->record(new Signal('slow', "ai-chat-slow:{$task}", "Slow replies: {$name}",
                    message: "{$h['slow']} AI steps took over ".(self::SLOW_MS / 1000)." seconds in the hour from {$when} SAST (slowest ".number_format($h['slowest_ms']).' ms).',
                    location: "ai:{$task}", context: $h));
            }
        }

        return $found;
    }

    /**
     * @param  list<array{task: string, task_name: string, provider: string, model: string, steps: int, failed: int, slow: int, slowest_ms: int, last_error: string|null}>  $rows
     */
    private function byProvider(Recorder $recorder, array $rows, string $when): int
    {
        $models = [];
        foreach ($rows as $r) {
            $key = $r['provider'].':'.$r['model'];
            $m = $models[$key] ?? ['provider' => $r['provider'], 'model' => $r['model'], 'steps' => 0, 'failed' => 0, 'features' => [], 'last_error' => null];
            $m['steps'] += $r['steps'];
            $m['failed'] += $r['failed'];
            if ($r['failed'] > 0) {
                $m['features'][] = $r['task_name'];
                $m['last_error'] ??= $r['last_error'];
            }
            $models[$key] = $m;
        }
        $found = 0;
        foreach ($models as $key => $m) {
            if ($m['provider'] === 'simulated' || $m['steps'] < self::PROVIDER_MIN_STEPS || $m['failed'] / $m['steps'] < self::PROVIDER_FAIL_SHARE) {
                continue;
            }
            $found++;
            $error = $m['last_error'] === null ? '' : ' Last error: “'.Mask::text(mb_substr($m['last_error'], 0, 200)).'”.';
            $recorder->record(new Signal('check', "ai-provider-failing:{$key}", "AI provider failing: {$m['provider']} ({$m['model']})", severity: 'high',
                message: "{$m['failed']} of {$m['steps']} requests to {$m['provider']} / {$m['model']} failed in the hour from {$when} SAST, in: ".implode(', ', array_unique($m['features'])).".{$error} Check the key in Admin → Providers, the balance with the provider, and that the model still exists (Admin → WURK AI).",
                location: "ai-provider:{$key}", context: ['steps' => $m['steps'], 'failed' => $m['failed']]));
        }

        return $found;
    }
}
