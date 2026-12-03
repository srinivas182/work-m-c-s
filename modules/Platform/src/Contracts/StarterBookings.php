<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

/**
 * Sprint 70: a new business's starting booking setup, from the design it chose. Run inside the business. Only when it
 * may take bookings and has no services yet: an owner's own setup is never touched.
 */
interface StarterBookings
{
    /**
     * @param  array{mode: string, services: list<array{name: string, minutes: int, price_cents: int, description?: string|null}>, hours: list<array{opens: string, closes: string}>}  $setup
     * @return int how many services became bookable
     */
    public function seed(array $setup): int;
}
