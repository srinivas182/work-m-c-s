<?php

declare(strict_types=1);

namespace Wurk\Marketing\Support;

use Carbon\CarbonImmutable;
use Wurk\Marketing\Models\Listing;
use Wurk\Platform\Support\ReportPeriod;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Contracts\SiteAudience;

/**
 * Sprint 76: what Shop Local did for a business — shown in searches, profile views, taps on each way to reach it, and
 * the visitors, bookings and orders it sent to the business's website. For the owner's Shop Local profile screen (last
 * 30 days against the 30 before) and their weekly or monthly summary (the Reports section "Shop Local").
 */
final readonly class ShopLocalResults
{
    public function __construct(private TenantContext $context) {}

    /**
     * @return array{totals: array<string, int>, before: array<string, int>, daily: list<array{day: string, views: int, shown: int}>, site: array{visitors: int, bookings: int, orders: int}, siteBefore: array{visitors: int, bookings: int, orders: int}}
     */
    public function between(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $tenant = $this->context->id();
        $len = (int) $from->diffInDays($to) + 1;
        [$pFrom, $pTo] = [$from->subDays($len), $from->subDay()];
        $day = fn (CarbonImmutable $d) => $d->setTimezone('Africa/Johannesburg')->toDateString();
        $now = DirectoryStats::between($tenant, $day($from), $day($to));
        $before = DirectoryStats::between($tenant, $day($pFrom), $day($pTo));
        $audience = app()->bound(SiteAudience::class) ? app(SiteAudience::class) : null;
        $none = ['visitors' => 0, 'bookings' => 0, 'orders' => 0];

        return ['totals' => $now['totals'], 'before' => $before['totals'], 'daily' => $now['daily'],
            'site' => $audience?->fromSource(SiteAudience::SHOP_LOCAL, $from, $to) ?? $none,
            'siteBefore' => $audience?->fromSource(SiteAudience::SHOP_LOCAL, $pFrom, $pTo) ?? $none];
    }

    /** @return array<string, mixed>|null the Reports section, or null when the business isn't on Shop Local */
    public function section(ReportPeriod $p): ?array
    {
        $listing = Listing::query()->whereKey($this->context->id())->first();
        if ($listing === null || ! $listing->visible) {
            return null;
        }
        $r = $this->between($p->from, $p->to);
        $t = $r['totals'];
        $b = $r['before'];
        $reach = fn (array $x) => $x['book'] + $x['whatsapp'] + $x['call'] + $x['website'] + $x['directions'];
        $highlights = [];
        if ($t['shown'] > 0) {
            $highlights[] = "You were shown {$t['shown']} times in Shop Local searches and your profile was opened {$t['views']} times.";
        }
        if ($r['site']['bookings'] + $r['site']['orders'] > 0) {
            $highlights[] = 'Shop Local brought you '.$r['site']['bookings'].' bookings and '.$r['site']['orders'].' orders.';
        }
        $tip = ProfileStrength::of($listing);
        if ($tip['percent'] < 100) {
            $highlights[] = "Your profile is {$tip['percent']}% complete — complete profiles get more customers. Website → Shop Local profile shows what to add.";
        }

        return [
            'title' => 'Shop Local',
            'metrics' => [
                ['label' => 'Shown in searches', 'value' => $t['shown'], 'previous' => $b['shown'], 'format' => 'count'],
                ['label' => 'Profile views', 'value' => $t['views'], 'previous' => $b['views'], 'format' => 'count'],
                ['label' => 'Customers who reached out', 'value' => $reach($t), 'previous' => $reach($b), 'format' => 'count'],
                ['label' => 'Bookings and orders from Shop Local', 'value' => $r['site']['bookings'] + $r['site']['orders'],
                    'previous' => $r['siteBefore']['bookings'] + $r['siteBefore']['orders'], 'format' => 'count'],
            ],
            'chart' => null,
            'rows' => ['columns' => ['How customers reached you', 'Taps'], 'data' => [
                ['Book', (string) $t['book']], ['WhatsApp', (string) $t['whatsapp']], ['Call', (string) $t['call']],
                ['Website', (string) $t['website']], ['Directions', (string) $t['directions']], ['Shared or saved', (string) ($t['share'] + $t['save'])],
            ]],
            'extra' => null,
            'highlights' => $highlights,
            'note' => 'Counts only: Shop Local never records who visited.',
        ];
    }
}
