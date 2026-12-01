<?php

declare(strict_types=1);

namespace Wurk\Marketing\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;

/**
 * The home page's headline test (Sprint 28.1): each visitor sees headline A ("Run your … from one app") or B ("More
 * customers for your …"), kept for 90 days in a cookie WURK's app address can read too, so a sign-up is credited to
 * the headline that brought it. Only counts per day are stored — nothing about the person.
 */
final class HeadlineTest
{
    public const COOKIE = 'wurk_hl';

    public const VARIANTS = ['a', 'b'];

    /** The visitor's headline (assigning one on the first visit) and the cookie that keeps it. */
    public function forVisitor(Request $request): string
    {
        $v = $request->cookie(self::COOKIE);
        if (! is_string($v) || ! in_array($v, self::VARIANTS, true)) {
            $v = self::VARIANTS[random_int(0, count(self::VARIANTS) - 1)];
            Cookie::queue(Cookie::make(self::COOKIE, $v, 60 * 24 * 90, '/', '.'.config('wurk.domains.root'), $request->isSecure(), false, false, 'lax'));
        }

        return $v;
    }

    public function viewed(string $variant): void
    {
        $this->bump($variant, 'views');
    }

    public function signedUp(string $variant): void
    {
        $this->bump($variant, 'signups');
    }

    /** @return list<array{variant: string, views: int, signups: int, rate: float}> */
    public function results(int $days = 30): array
    {
        $rows = DB::table('marketing_headline_counts')->where('day', '>=', now()->subDays($days)->toDateString())
            ->selectRaw('variant, sum(views) as views, sum(signups) as signups')->groupBy('variant')->get()->keyBy('variant');
        $out = [];
        foreach (self::VARIANTS as $v) {
            $views = (int) ($rows[$v]->views ?? 0);
            $signups = (int) ($rows[$v]->signups ?? 0);
            $out[] = ['variant' => $v, 'views' => $views, 'signups' => $signups, 'rate' => $views > 0 ? round($signups / $views * 100, 1) : 0.0];
        }

        return $out;
    }

    private function bump(string $variant, string $column): void
    {
        if (! in_array($variant, self::VARIANTS, true)) {
            return;
        }
        $key = ['variant' => $variant, 'day' => now()->toDateString()];
        DB::table('marketing_headline_counts')->insertOrIgnore([...$key, 'views' => 0, 'signups' => 0]);
        DB::table('marketing_headline_counts')->where($key)->increment($column);
    }
}
