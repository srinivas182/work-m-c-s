<?php

declare(strict_types=1);

namespace Wurk\Platform\Support;

use Throwable;
use Wurk\Platform\Contracts\ReadySteps;

/** Sprint 115.1: the "Get your business ready" steps, from every module (see the contract). */
final class ReadyStepsRegistry implements ReadySteps
{
    /** @var array<string, array{order: int, step: array<string, mixed>}> */
    private array $steps = [];

    public function register(string $key, int $order, array $step): void
    {
        $this->steps[$key] = ['order' => $order, 'step' => $step];
    }

    private ?\Closure $skips = null;

    public function skipsFrom(\Closure $skipped): void
    {
        $this->skips = $skipped;
    }

    public function steps(?array $skipped = null): array
    {
        try {
            $skipped ??= $this->skips === null ? [] : array_values(array_map('strval', (array) ($this->skips)()));
        } catch (Throwable $e) {
            report($e);
            $skipped = [];
        }
        $steps = $this->steps;
        uasort($steps, fn ($a, $b) => $a['order'] <=> $b['order']);
        $out = [];
        foreach ($steps as $key => $s) {
            $step = $s['step'];
            try {
                if (isset($step['applies']) && ! ($step['applies'])()) {
                    continue;
                }
                $done = (bool) ($step['done'])();
            } catch (Throwable $e) {
                report($e); // one module's trouble never hides the rest of the list

                continue;
            }
            $optional = (bool) ($step['optional'] ?? false);
            $skip = $optional && in_array((string) $key, $skipped, true);
            $out[] = ['key' => (string) $key, 'group' => (string) $step['group'], 'title' => (string) $step['title'], 'why' => (string) $step['why'],
                'url' => self::url($step['url'] ?? null), 'ask' => isset($step['ask']) ? (string) $step['ask'] : null,
                'optional' => $optional, 'done' => $done || $skip, 'skipped' => $skip && ! $done];
        }

        return $out;
    }

    /** A step's link, resolved now (a closure may find there is none here). */
    private static function url(mixed $url): ?string
    {
        $url = $url instanceof \Closure ? $url() : $url;

        return is_string($url) && $url !== '' ? $url : null;
    }
}
