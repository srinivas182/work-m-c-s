<?php

declare(strict_types=1);

namespace Wurk\Website\Support;

/**
 * Sprint 137: the tested hero hooks for a business's industry (resources/hooks.php), chosen by its design's key —
 * a site on "salon-luxury" gets the salon hooks; anything else gets the general ones.
 */
final class HeadlineHooks
{
    /** @var array<string, array{match: list<string>, hooks: list<array{0: string, 1: string, 2: string, 3: string}>}>|null */
    private static ?array $library = null;

    /** @return list<array{angle: string, heading: string, text: string, primaryLabel: string}> */
    public function for(?string $templateKey): array
    {
        $library = self::library();
        $group = 'general';
        foreach ($library as $name => $g) {
            foreach ($g['match'] as $prefix) {
                if ($templateKey !== null && str_starts_with($templateKey, $prefix)) {
                    $group = $name;
                    break 2;
                }
            }
        }
        $hooks = $library[$group]['hooks'];
        if ($group !== 'general') {
            $hooks = [...$hooks, ...array_slice($library['general']['hooks'], 1, 2)]; // two general angles to compare against
        }

        return array_map(fn (array $h) => ['angle' => $h[0], 'heading' => $h[1], 'text' => $h[2], 'primaryLabel' => $h[3]], $hooks);
    }

    /** @return array<string, array{match: list<string>, hooks: list<array{0: string, 1: string, 2: string, 3: string}>}> */
    public static function library(): array
    {
        return self::$library ??= require dirname(__DIR__, 2).'/resources/hooks.php';
    }
}
