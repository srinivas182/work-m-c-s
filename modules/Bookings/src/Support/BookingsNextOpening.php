<?php

declare(strict_types=1);

namespace Wurk\Bookings\Support;

use Carbon\CarbonImmutable;
use Wurk\Bookings\Models\BookingService;
use Wurk\Platform\Contracts\NextOpening;
use Wurk\Tenancy\Contracts\TenantContext;

/** The earliest free start time across the business's first few active services (for the WURK Directory). */
final readonly class BookingsNextOpening implements NextOpening
{
    public function __construct(private TenantContext $context, private Availability $availability) {}

    public function next(int $days = 7): ?string
    {
        $services = BookingService::query()->where('active', true)->orderBy('created_at')->limit(5)->get();
        if ($services->isEmpty()) {
            return null;
        }
        $today = CarbonImmutable::now($this->context->current()->timezone());
        for ($d = 0; $d < $days; $d++) {
            $best = null;
            foreach ($services as $service) {
                $first = $this->availability->on($service, $today->addDays($d)->toDateString())[0]['starts_at'] ?? null;
                if ($first !== null && ($best === null || $first < $best)) {
                    $best = $first;
                }
            }
            if ($best !== null) {
                return $best;
            }
        }

        return null;
    }
}
