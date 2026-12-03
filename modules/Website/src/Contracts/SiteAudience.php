<?php

declare(strict_types=1);

namespace Wurk\Website\Contracts;

/**
 * How many people visited the current business's website (Sprint 66): what Billing tells an owner whose website is
 * paused — "since it was paused, 23 people visited and couldn't book or find your number".
 */
interface SiteAudience
{
    /** Different visitors (counted once a day, as website analytics do) from $from to $to, both days included. */
    public function visitorsBetween(\DateTimeInterface $from, \DateTimeInterface $to): int;
}
