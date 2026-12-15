<?php

declare(strict_types=1);

namespace Wurk\Growth\Support;

use Carbon\CarbonImmutable;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Platform\Contracts\WurkResults;
use Wurk\Platform\Money\Money;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Sprint 121.2: last month, in one line the owner remembers — what WURK brought (bookings made online, orders,
 * customers brought back, questions answered) next to what WURK cost. Shown on Today in the first week of a month,
 * and pushed on the morning of the 1st.
 */
final readonly class MonthlyValue
{
    public function __construct(private TenantContext $context, private DailyBrief $brief) {}

    /** @return array{month: string, results: list<array{key: string, label: string, count: int, cents: int}>, brought_cents: int, cost_cents: int|null} */
    public function lastMonth(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now($this->context->current()->timezone());
        $from = $now->startOfMonth()->subMonth();
        $to = $now->startOfMonth();
        $results = app(WurkResults::class)->between($from, $to);
        $sub = app(Catalog::class)->subscriptionOf($this->context->id());

        return ['month' => $from->translatedFormat('F'), 'results' => $results, 'brought_cents' => (int) array_sum(array_column($results, 'cents')),
            'cost_cents' => $sub === null || $sub['status'] === 'trial' ? null : (int) $sub['monthly_cents']];
    }

    /**
     * Today's card, in the first seven days of a month (for the people who run the business).
     *
     * @return array<string, mixed>|null
     */
    public function section(string $identityId): ?array
    {
        $now = CarbonImmutable::now($this->context->current()->timezone());
        if ($now->day > 7 || $this->brief->isFor($identityId) === null) {
            return null;
        }
        $v = $this->lastMonth($now);
        if ($v['results'] === []) {
            return null;
        }
        $items = array_map(fn (array $r) => ['id' => 'month:'.$r['key'].':'.md5($r['label']), 'title' => $r['label'],
            'detail' => $r['cents'] > 0 ? $r['count'].' · '.Money::format($r['cents']) : (string) $r['count'], 'time' => null, 'badge' => null, 'url' => null, 'actions' => []], $v['results']);

        return ['title' => $this->headline($v), 'items' => $items];
    }

    /** @param array{month: string, results: list<array{key: string, label: string, count: int, cents: int}>, brought_cents: int, cost_cents: int|null} $v */
    public function headline(array $v): string
    {
        if ($v['brought_cents'] > 0 && $v['cost_cents'] !== null) {
            return __('In :month WURK brought you :brought — your plan was :cost', ['month' => $v['month'], 'brought' => Money::format($v['brought_cents']), 'cost' => Money::format($v['cost_cents'])]);
        }

        return $v['brought_cents'] > 0
            ? __('In :month WURK brought you :brought', ['month' => $v['month'], 'brought' => Money::format($v['brought_cents'])])
            : __('What WURK did for you in :month', ['month' => $v['month']]);
    }
}
