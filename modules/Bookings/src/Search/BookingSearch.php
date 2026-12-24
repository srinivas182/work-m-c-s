<?php

declare(strict_types=1);

namespace Wurk\Bookings\Search;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Wurk\Bookings\Models\Booking;
use Wurk\Tenancy\Contracts\TenantContext;

/** 128.2: bookings in the top bar's search — by customer name or number, the last 30 days and what's coming. */
final class BookingSearch
{
    /** @return list<array{title: string, detail: string|null, href: string}> */
    public function __invoke(string $q, Request $request): array
    {
        $context = app(TenantContext::class);
        if (! $context->has() || ! Gate::forUser($request->user())->allows('bookings.view') || ! Gate::forUser($request->user())->allows('use-module', 'bookings')) {
            return [];
        }
        $tz = $context->current()->timezone();
        $handle = $context->current()->handle();
        $digits = preg_replace('/\D/', '', $q) ?? '';

        return array_values(Booking::query()->where('starts_at', '>=', now()->subDays(30))
            ->where(fn ($w) => $w->where('customer_name', 'like', '%'.$q.'%')
                ->when(strlen($digits) > 5, fn ($w) => $w->orWhere('customer_phone', 'like', '%'.substr($digits, -9).'%')))
            ->orderByRaw('starts_at < ?', [now()])->orderBy('starts_at')->limit(5)->get() // what's coming first, then the most recent
            ->map(function (Booking $b) use ($tz, $handle): array {
                $at = $b->starts_at->setTimezone($tz);

                return ['title' => $b->customer_name, 'detail' => $at->format('D j M, H:i').($b->status === 'cancelled' ? ' · cancelled' : ''),
                    'href' => route('tenant.bookings.calendar', ['tenant' => $handle, 'date' => $at->format('Y-m-d')], false)];
            })->all());
    }
}
