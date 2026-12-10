<?php

declare(strict_types=1);

namespace Wurk\Bookings\Support\Shown;

use Throwable;
use Wurk\Bookings\Models\Reservation;
use Wurk\Bookings\Models\ReservationSettings;
use Wurk\Platform\Contracts\BusinessFacts;

/**
 * Sprint 111: Tables only in the menu of a business that seats guests (restaurants, cafés, catering, venues) or has
 * set tables up — not a salon's or a shop's. Booking settings still links to it for anyone who wants it.
 */
final readonly class TablesShown
{
    public const INDUSTRIES = ['hospitality', 'catering', 'events-creative'];

    public function __construct(private BusinessFacts $facts) {}

    public function __invoke(): bool
    {
        try {
            return in_array($this->facts->category(), self::INDUSTRIES, true) || ReservationSettings::query()->exists() || Reservation::query()->exists();
        } catch (Throwable) {
            return true;
        }
    }
}
