<?php

declare(strict_types=1);

namespace Wurk\Website\Contracts;

/**
 * How many people visited the current business's website (Sprint 66): what Billing tells an owner whose website is
 * paused — "since it was paused, 23 people visited and couldn't book or find your number" — and (76) what one source,
 * such as Shop Local, brought.
 */
interface SiteAudience
{
    /** Different visitors (counted once a day, as website analytics do) from $from to $to, both days included. */
    public function visitorsBetween(\DateTimeInterface $from, \DateTimeInterface $to): int;

    /** Sprint 76: where WURK's Shop Local sends visitors (its links carry utm_source=shoplocal). */
    public const SHOP_LOCAL = 'Shop Local';

    /**
     * Sprint 76: visitors from one source, and the bookings and orders they made (credited the day they visited), from $from
     * to $to, both days included.
     *
     * @return array{visitors: int, bookings: int, orders: int}
     */
    public function fromSource(string $source, \DateTimeInterface $from, \DateTimeInterface $to): array;
}
