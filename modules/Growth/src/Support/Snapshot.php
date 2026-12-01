<?php

declare(strict_types=1);

namespace Wurk\Growth\Support;

use Carbon\CarbonImmutable;
use Wurk\Crm\Contracts\Takings;
use Wurk\Platform\Contracts\BusinessFacts;
use Wurk\Platform\Contracts\PublicReviews;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * The business in figures from its own WURK records (Sprint 39): what a lender would ask for, without bank statements.
 * Only what the owner sees on the Funding page, and only shared when they agree to it for one lender.
 */
final readonly class Snapshot
{
    public const MONTHS = 6;

    public function __construct(private TenantContext $context, private Takings $takings, private BusinessFacts $facts) {}

    /**
     * @return array{business: string, handle: string, trade: string|null, months_on_wurk: int, monthly: list<array{month: string, cents: int}>,
     *               average_cents: int, trend_pct: int|null, reviews: int, rating: float|null}
     */
    public function build(?CarbonImmutable $now = null): array
    {
        $t = $this->context->current();
        $now ??= CarbonImmutable::now($t->timezone());
        $monthly = [];
        for ($i = self::MONTHS; $i >= 1; $i--) {
            $from = $now->startOfMonth()->subMonths($i);
            $monthly[] = ['month' => $from->format('Y-m'), 'cents' => $this->takings->net($from, $from->addMonth(), null)];
        }
        $created = $t->createdAt();
        $months = $created === null ? 0 : (int) CarbonImmutable::instance($created)->diffInMonths($now);
        $live = array_slice($monthly, max(0, self::MONTHS - $months)); // months before WURK don't count as zero
        $cents = array_column($live, 'cents');
        $earlier = array_sum(array_slice($cents, 0, intdiv(count($cents), 2)));
        $later = array_sum(array_slice($cents, -intdiv(count($cents), 2) ?: count($cents)));
        $reviews = app()->bound(PublicReviews::class) ? app(PublicReviews::class)->summary(0) : ['count' => 0, 'average' => null];

        return ['business' => $t->displayName(), 'handle' => $t->handle(), 'trade' => $this->facts->category(), 'months_on_wurk' => $months,
            'monthly' => $monthly, 'average_cents' => $cents === [] ? 0 : intdiv(array_sum($cents), count($cents)),
            'trend_pct' => count($cents) >= 2 && $earlier > 0 ? (int) round(($later - $earlier) * 100 / $earlier) : null,
            'reviews' => (int) $reviews['count'], 'rating' => $reviews['average'] === null ? null : round((float) $reviews['average'], 1)];
    }
}
