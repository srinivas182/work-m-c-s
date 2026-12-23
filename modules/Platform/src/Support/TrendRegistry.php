<?php

declare(strict_types=1);

namespace Wurk\Platform\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Wurk\Platform\Contracts\DashboardTrends;

final class TrendRegistry implements DashboardTrends
{
    /** @var array<string, array{order: int, label: string, format: string, visible: \Closure, measure: \Closure}> */
    private array $trends = [];

    public function register(string $key, int $order, string $label, string $format, \Closure $visible, \Closure $measure): void
    {
        $this->trends[$key] = ['order' => $order, 'label' => $label, 'format' => $format, 'visible' => $visible, 'measure' => $measure];
    }

    public function series(int $days, string $timezone, string $cacheKey): array
    {
        $trends = $this->trends;
        uasort($trends, fn ($a, $b) => $a['order'] <=> $b['order']);
        $today = CarbonImmutable::now($timezone)->startOfDay();
        $from = $today->subDays($days - 1);
        $out = [];
        foreach ($trends as $key => $t) {
            if (! ($t['visible'])()) {
                continue;
            }
            // Worked out at most every 10 minutes per business: a day at a time is a query a day.
            $row = Cache::remember("trend:{$cacheKey}:{$key}:{$days}:{$today->toDateString()}", 600, function () use ($t, $from, $days): array {
                $points = [];
                for ($i = 0; $i < $days; $i++) {
                    $day = $from->addDays($i);
                    $points[] = ['label' => $day->format('j M'), 'value' => (int) ($t['measure'])($day->utc(), $day->addDay()->utc())];
                }

                return ['points' => $points, 'previous' => (int) ($t['measure'])($from->subDays($days)->utc(), $from->utc())];
            });
            $out[] = ['key' => (string) $key, 'label' => $t['label'], 'format' => $t['format'],
                'total' => array_sum(array_column($row['points'], 'value')), 'previous' => $row['previous'], 'points' => $row['points']];
        }

        return $out;
    }
}
