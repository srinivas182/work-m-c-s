<?php

declare(strict_types=1);

namespace Wurk\Bookings\Support;

use Illuminate\Support\Facades\DB;
use Wurk\Access\Contracts\TeamDirectory;
use Wurk\Bookings\Models\BookingHours;
use Wurk\Bookings\Models\BookingService;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\StarterBookings;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * The design's sample services and hours become the new business's booking setup, with the owner (Sprint 70). The
 * owner changes prices, lengths, hours and who does what in Booking settings; nothing here runs again.
 */
final readonly class TemplateStarterBookings implements StarterBookings
{
    public function __construct(private TenantContext $context, private TeamDirectory $team, private Entitlements $entitlements) {}

    public function seed(array $setup): int
    {
        if ($setup['services'] === [] || ! $this->entitlements->entitled($this->context->id(), 'bookings') || BookingService::query()->exists()) {
            return 0;
        }
        $owner = collect($this->team->roster())->first(fn (array $m) => $m['role'] === 'owner' && $m['active'])['id'] ?? null;
        $db = DB::connection($this->context->connectionName());
        $db->transaction(function () use ($setup, $owner, $db): void {
            foreach (array_slice($setup['services'], 0, 30) as $i => $s) {
                $service = BookingService::query()->create(['name' => mb_substr($s['name'], 0, 120), 'description' => $s['description'] ?? null,
                    'duration_minutes' => max(5, min(480, $s['minutes'])), 'price_cents' => max(0, $s['price_cents']), 'active' => (bool) ($setup['active'] ?? true), 'position' => $i]);
                if ($owner !== null) {
                    $db->table('booking_service_member')->insert(['service_id' => $service->id, 'member_id' => $owner, 'tenant_id' => $this->context->id()]);
                }
            }
            if ($owner !== null && ! BookingHours::query()->where('member_id', $owner)->exists()) {
                foreach (array_slice($setup['hours'], 0, 7) as $weekday => $h) {
                    if ($h['opens'] !== '' && $h['closes'] !== '') {
                        BookingHours::query()->create(['member_id' => $owner, 'weekday' => $weekday, 'starts' => $h['opens'], 'ends' => $h['closes']]);
                    }
                }
            }
        });

        return min(30, count($setup['services']));
    }
}
