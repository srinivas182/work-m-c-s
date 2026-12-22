<?php

declare(strict_types=1);

namespace Wurk\Shop\Digest;

use Carbon\CarbonImmutable;
use Wurk\Platform\Money\Money;
use Wurk\Shop\Models\Cart;
use Wurk\Shop\Models\Order;

/** What WURK brought in orders (Sprint 85): orders placed in the online shop, worth their totals; expired and cancelled ones aren't counted. */
final class ShopResults
{
    /** @return list<array{label: string, count: int, cents: int}> */
    public function between(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $q = Order::query()->whereNotIn('status', ['expired', 'cancelled'])->where('created_at', '>=', $from->utc())->where('created_at', '<', $to->utc());

        $out = [['label' => __('Orders in your online shop'), 'count' => (clone $q)->count(), 'cents' => (int) $q->sum('total_cents')]];
        // 124.3: orders that came back after a cart reminder (already in the line above — shown so the owner sees it).
        $back = (clone $q)->whereIn('cart_id', Cart::query()->where('recovered', true)->select('id'));
        if (($n = (clone $back)->count()) > 0) {
            $out[] = ['label' => __('Brought back by cart reminders: :value', ['value' => Money::format((int) $back->sum('total_cents'))]), 'count' => $n, 'cents' => 0];
        }

        return $out;
    }
}
