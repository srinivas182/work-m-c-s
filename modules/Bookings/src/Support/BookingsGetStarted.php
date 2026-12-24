<?php

declare(strict_types=1);

namespace Wurk\Bookings\Support;

use Illuminate\Support\Facades\Gate;
use Wurk\Bookings\Models\Booking;
use Wurk\Bookings\Models\BookingHours;
use Wurk\Bookings\Models\BookingService;
use Wurk\Platform\Contracts\GetStarted;

/** 128.3: "Get started with bookings" on the calendar and booking settings, until the first booking. */
final class BookingsGetStarted
{
    public static function register(GetStarted $g): void
    {
        $g->register('bookings', __('Get started with bookings'), ['tenant.bookings.calendar', 'tenant.bookings.settings'], [
            ['title' => __('Add a service and its price'), 'url' => fn () => route('tenant.bookings.settings').'#services', 'done' => fn (): bool => BookingService::query()->exists()],
            ['title' => __('Set the hours you take bookings'), 'url' => fn () => route('tenant.bookings.settings').'#team-hours', 'done' => fn (): bool => BookingHours::query()->exists()],
            ['title' => __('Add a booking yourself (a walk-in or a call)'), 'url' => fn () => route('tenant.bookings.calendar'), 'done' => fn (): bool => Booking::query()->exists()],
            ['title' => __('Share your booking link, and get your first online booking'), 'url' => fn () => route('tenant.website.share'),
                'done' => fn (): bool => Booking::query()->where('source', 'website')->exists()],
        ], fn (): bool => Gate::allows('bookings.manage') && Gate::allows('use-module', 'bookings'));
    }
}
