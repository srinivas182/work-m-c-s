<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

use Carbon\CarbonImmutable;

/**
 * What WURK brought the business (Sprint 85): customers and money that came through WURK rather than the owner — bookings
 * made online or with the AI receptionist, online orders, questions answered for them. Each module adds its part; the
 * weekly "what WURK brought you" on Today and the Monday push add them up. Sources run inside the business.
 *
 * A result: ['label' => string (e.g. "Bookings made online"), 'count' => int, 'cents' => int (0 when it isn't money)]
 */
interface WurkResults
{
    /** @param \Closure(CarbonImmutable $from, CarbonImmutable $to): list<array{label: string, count: int, cents: int}> $source */
    public function register(string $key, \Closure $source): void;

    /**
     * Every module's results between two instants, those with nothing left out.
     *
     * @return list<array{key: string, label: string, count: int, cents: int}>
     */
    public function between(CarbonImmutable $from, CarbonImmutable $to): array;
}
