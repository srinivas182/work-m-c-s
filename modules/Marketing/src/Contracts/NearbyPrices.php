<?php

declare(strict_types=1);

namespace Wurk\Marketing\Contracts;

/**
 * The current business's prices next to what similar businesses publish (Sprint 39): only prices already on their
 * websites, only as a range (never which business charges what), and only where at least MIN_OTHERS others offer it.
 */
interface NearbyPrices
{
    public const MIN_OTHERS = 3;

    /**
     * Each service's price ("yours", in cents) against the others' quartiles. `where` is "town" (the same trade in its
     * town) or "country" (the same trade anywhere, when its town has too few); `unmatched` counts services with too few
     * to compare.
     *
     * @return array{trade: string|null, city: string|null, services: list<array{name: string, yours: int, others: int, low: int, median: int, high: int, where: string}>, unmatched: int}
     */
    public function compare(): array;
}
