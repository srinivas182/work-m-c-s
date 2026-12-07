<?php

declare(strict_types=1);

namespace Wurk\Bookings\Digest;

use Carbon\CarbonImmutable;
use Wurk\Bookings\Models\Booking;
use Wurk\Bookings\Models\BookingService;
use Wurk\Bookings\Support\Instant;

/**
 * What WURK brought in bookings (Sprint 85): bookings customers made themselves — on the website, a booking link or
 * Google, or with the AI receptionist on chat, WhatsApp, SMS or USSD — not the ones the team typed in, worth their
 * services' prices. Cancelled and expired holds aren't counted.
 */
final class BookingsResults
{
    /** Booked with the AI receptionist. */
    public const RECEPTIONIST = ['chat', 'whatsapp', 'sms', 'ussd'];

    /** Not brought by WURK: typed in by the team, or the design's sample bookings. */
    public const NOT_BROUGHT = ['owner', 'demo'];

    /** @return list<array{label: string, count: int, cents: int}> */
    public function between(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rows = Booking::query()->whereNotIn('source', self::NOT_BROUGHT)->whereNotIn('status', ['cancelled', 'expired'])
            ->where('created_at', '>=', Instant::db($from))->where('created_at', '<', Instant::db($to))
            ->selectRaw('service_id, source, count(*) as n')->groupBy('service_id', 'source')->toBase()->get(); // plain rows: a count per service and source
        $prices = BookingService::query()->whereIn('id', $rows->pluck('service_id')->unique()->all())->pluck('price_cents', 'id');
        $sum = ['online' => [0, 0], 'receptionist' => [0, 0]];
        foreach ($rows as $r) {
            $which = in_array($r->source, self::RECEPTIONIST, true) ? 'receptionist' : 'online';
            $sum[$which][0] += (int) $r->n;
            $sum[$which][1] += (int) $r->n * (int) ($prices[$r->service_id] ?? 0);
        }

        return [
            ['label' => __('Bookings customers made online'), 'count' => $sum['online'][0], 'cents' => $sum['online'][1]],
            ['label' => __('Bookings your AI receptionist made'), 'count' => $sum['receptionist'][0], 'cents' => $sum['receptionist'][1]],
        ];
    }
}
