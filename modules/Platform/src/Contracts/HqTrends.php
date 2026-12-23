<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

use Carbon\CarbonImmutable;

/**
 * 125.4 — WURK HQ's trends on its dashboard: platform-wide measures (sign-ups, money received) day by day, with the
 * period before. The same shape as a business's DashboardTrends, kept apart so neither list leaks into the other.
 */
interface HqTrends
{
    /**
     * @param  'money'|'count'  $format
     * @param  \Closure(): bool  $visible
     * @param  \Closure(CarbonImmutable, CarbonImmutable): int  $measure
     */
    public function register(string $key, int $order, string $label, string $format, \Closure $visible, \Closure $measure): void;

    /** @return list<array{key: string, label: string, format: string, total: int, previous: int, points: list<array{label: string, value: int}>}> */
    public function series(int $days, string $timezone, string $cacheKey): array;
}
