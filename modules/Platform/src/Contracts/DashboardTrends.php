<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

use Carbon\CarbonImmutable;

/**
 * 125.2 — trends on a business's home and Today: modules register a measure (takings, bookings, new customers…) and
 * the home draws it day by day, with the total and the change on the period before. A measure is only shown when
 * `visible` says this person may see it (permission, package).
 */
interface DashboardTrends
{
    /**
     * @param  'money'|'count'  $format
     * @param  \Closure(): bool  $visible
     * @param  \Closure(CarbonImmutable, CarbonImmutable): int  $measure  the total between two instants (UTC), end excluded
     */
    public function register(string $key, int $order, string $label, string $format, \Closure $visible, \Closure $measure): void;

    /**
     * The visible measures over the last $days days (today included) in the business's time zone.
     *
     * @return list<array{key: string, label: string, format: string, total: int, previous: int, points: list<array{label: string, value: int}>}>
     */
    public function series(int $days, string $timezone, string $cacheKey): array;
}
