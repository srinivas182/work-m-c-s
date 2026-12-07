<?php

declare(strict_types=1);

namespace Wurk\Shop\Digest;

use Carbon\CarbonImmutable;
use Wurk\Shop\Models\Order;

/** What WURK brought in orders (Sprint 85): orders placed in the online shop, worth their totals; expired and cancelled ones aren't counted. */
final class ShopResults
{
    /** @return list<array{label: string, count: int, cents: int}> */
    public function between(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $q = Order::query()->whereNotIn('status', ['expired', 'cancelled'])->where('created_at', '>=', $from->utc())->where('created_at', '<', $to->utc());

        return [['label' => __('Orders in your online shop'), 'count' => (clone $q)->count(), 'cents' => (int) $q->sum('total_cents')]];
    }
}
