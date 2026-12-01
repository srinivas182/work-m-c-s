<?php

declare(strict_types=1);

namespace Wurk\Marketing\Support;

use Wurk\Marketing\Contracts\NearbyPrices;
use Wurk\Marketing\Models\Listing;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Prices compared from the WURK Directory (Sprint 39). A service matches another business's when their names share
 * most of their words ("Ladies cut and blow" ≈ "Cut & blow-dry, ladies"). "From" prices aren't compared.
 */
final readonly class ListingPrices implements NearbyPrices
{
    private const IGNORE = ['and', 'with', 'the', 'a', 'an', 'for', 'of', 'per', 'in', 'on', 'to', 'our', 'your', 'service', 'session', 'standard', 'basic'];

    public function __construct(private TenantContext $context, private Directory $directory) {}

    public function compare(): array
    {
        $mine = $this->directory->refresh($this->context->current());
        $out = ['trade' => $mine->trade, 'city' => $mine->city, 'services' => [], 'unmatched' => 0];
        if ($mine->trade === null || ($mine->services ?? []) === []) {
            return $out;
        }
        $others = Listing::query()->where('visible', true)->where('trade', $mine->trade)->where('tenant_id', '!=', $mine->tenant_id)->get(['tenant_id', 'city', 'services']);
        foreach ((array) $mine->services as $s) {
            if (($s['price'] ?? 0) <= 0) {
                continue;
            }
            $words = self::words((string) $s['name']);
            $found = ['town' => [], 'country' => []];
            foreach ($others as $o) {
                $best = null;
                foreach ((array) $o->services as $theirs) {
                    if (! ($theirs['from'] ?? false) && ($theirs['price'] ?? 0) > 0 && self::similar($words, self::words((string) $theirs['name']))) {
                        $best = (int) $theirs['price']; // one price per business

                        break;
                    }
                }
                if ($best !== null) {
                    $found['country'][] = $best;
                    if ($mine->city !== null && mb_strtolower((string) $o->city) === mb_strtolower($mine->city)) {
                        $found['town'][] = $best;
                    }
                }
            }
            $where = count($found['town']) >= self::MIN_OTHERS ? 'town' : (count($found['country']) >= self::MIN_OTHERS ? 'country' : null);
            if ($where === null) {
                $out['unmatched']++;

                continue;
            }
            $p = $found[$where];
            sort($p);
            $out['services'][] = ['name' => (string) $s['name'], 'yours' => (int) $s['price'], 'others' => count($p), 'low' => self::quantile($p, 0.25),
                'median' => self::quantile($p, 0.5), 'high' => self::quantile($p, 0.75), 'where' => $where];
        }

        return $out;
    }

    /** @return list<string> */
    public static function words(string $name): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($name)) ?: [];

        return array_values(array_unique(array_filter(array_map(fn (string $w) => mb_strlen($w) > 3 ? rtrim($w, 's') : $w, $words),
            fn (string $w) => $w !== '' && ! in_array($w, self::IGNORE, true))));
    }

    /**
     * @param  list<string>  $a
     * @param  list<string>  $b
     */
    public static function similar(array $a, array $b): bool
    {
        if ($a === [] || $b === []) {
            return false;
        }
        $shared = count(array_intersect($a, $b));

        return $shared / count(array_unique([...$a, ...$b])) >= 0.5 || ($shared >= 2 && $shared === min(count($a), count($b)));
    }

    /** @param list<int> $sorted */
    private static function quantile(array $sorted, float $q): int
    {
        $pos = ($sorted === [] ? 0 : count($sorted) - 1) * $q;
        $lo = (int) floor($pos);
        $hi = (int) ceil($pos);

        return (int) round($sorted[$lo] + ($sorted[$hi] - $sorted[$lo]) * ($pos - $lo));
    }
}
