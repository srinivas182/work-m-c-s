<?php

declare(strict_types=1);

namespace Wurk\Platform\Support;

use Wurk\Platform\Contracts\HqTrends;

/** HQ's trends: the same workings as a business's, in a registry of their own. */
final class HqTrendRegistry implements HqTrends
{
    private TrendRegistry $inner;

    public function __construct()
    {
        $this->inner = new TrendRegistry;
    }

    public function register(string $key, int $order, string $label, string $format, \Closure $visible, \Closure $measure): void
    {
        $this->inner->register($key, $order, $label, $format, $visible, $measure);
    }

    public function series(int $days, string $timezone, string $cacheKey): array
    {
        return $this->inner->series($days, $timezone, 'hq:'.$cacheKey);
    }
}
