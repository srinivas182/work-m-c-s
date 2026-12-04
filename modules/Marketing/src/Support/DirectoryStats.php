<?php

declare(strict_types=1);

namespace Wurk\Marketing\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Sprint 76: Shop Local's results for each business — shown in searches, profile views, and taps on each way to reach
 * it — counted per day in South African time. Counts only (no visitor, no IP); robots and link previews aren't counted.
 */
final class DirectoryStats
{
    /** What a tap can be (the profile's and the cards' buttons). */
    public const TAPS = ['book', 'whatsapp', 'call', 'website', 'directions', 'share', 'save'];

    private const BOTS = '/bot|crawl|spider|slurp|facebookexternalhit|whatsapp|preview|monitor|curl|wget|python|headless|lighthouse/i';

    public static function human(Request $request): bool
    {
        $ua = (string) $request->userAgent();

        return $ua !== '' && preg_match(self::BOTS, $ua) !== 1
            && ! in_array(strtolower((string) ($request->header('Sec-Purpose') ?? $request->header('Purpose'))), ['prefetch', 'prerender'], true);
    }

    /** @param list<string> $tenantIds */
    public static function add(array $tenantIds, string $column): void
    {
        if ($tenantIds === [] || ! in_array($column, ['shown', 'views', ...self::TAPS], true)) {
            return;
        }
        $day = now('Africa/Johannesburg')->toDateString();
        try {
            DB::table('directory_stats')->insertOrIgnore(array_map(fn (string $t) => ['tenant_id' => $t, 'day' => $day], $tenantIds));
            DB::table('directory_stats')->whereIn('tenant_id', $tenantIds)->where('day', $day)->increment($column);
        } catch (Throwable $e) {
            report($e); // counting never gets in a customer's way
        }
    }

    /**
     * Totals between two days (inclusive), and each day's profile views.
     *
     * @return array{totals: array<string, int>, daily: list<array{day: string, views: int, shown: int}>}
     */
    public static function between(string $tenantId, string $from, string $to): array
    {
        $rows = DB::table('directory_stats')->where('tenant_id', $tenantId)->whereBetween('day', [$from, $to])->orderBy('day')->get();
        $totals = [];
        foreach (['shown', 'views', ...self::TAPS] as $c) {
            $totals[$c] = (int) $rows->sum($c);
        }

        return ['totals' => $totals, 'daily' => array_values($rows->map(fn ($r) => ['day' => substr((string) $r->day, 0, 10), 'views' => (int) $r->views, 'shown' => (int) $r->shown])->all())];
    }
}
