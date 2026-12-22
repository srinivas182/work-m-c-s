<?php

declare(strict_types=1);

namespace Wurk\Shop\Support;

/**
 * Sprint 123.3, "buy more, pay less": a product can take a percentage off each item from a quantity up (5 or more: 10%
 * off). The quantity counts every choice of the product in the cart (3 black combs and 2 brown ones make 5).
 */
final class PriceBreaks
{
    /**
     * Clean breaks from the product editor: whole numbers, from 2 items, 1–90% off, one per quantity, smallest first.
     *
     * @return list<array{min: int, percent: int}>
     */
    public static function clean(mixed $breaks): array
    {
        $out = [];
        foreach (is_array($breaks) ? $breaks : [] as $b) {
            $min = (int) (is_array($b) ? ($b['min'] ?? 0) : 0);
            $percent = (int) (is_array($b) ? ($b['percent'] ?? 0) : 0);
            if ($min >= 2 && $min <= 9999 && $percent >= 1 && $percent <= 90) {
                $out[$min] = ['min' => $min, 'percent' => $percent];
            }
        }
        ksort($out);

        return array_slice(array_values($out), 0, 5);
    }

    /**
     * The percentage off for this many of the product (0 = none).
     *
     * @param  array<int, mixed>|null  $breaks
     */
    public static function percentFor(?array $breaks, int $quantity): int
    {
        $percent = 0;
        foreach (self::clean($breaks) as $b) {
            if ($quantity >= $b['min']) {
                $percent = $b['percent'];
            }
        }

        return $percent;
    }

    /**
     * One item's price after the break (rounded to the cent).
     *
     * @param  array<int, mixed>|null  $breaks
     */
    public static function unit(int $unitCents, ?array $breaks, int $quantity): int
    {
        $percent = self::percentFor($breaks, $quantity);

        return $percent === 0 ? $unitCents : (int) round($unitCents * (100 - $percent) / 100);
    }
}
