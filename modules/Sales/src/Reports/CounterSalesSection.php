<?php

declare(strict_types=1);

namespace Wurk\Sales\Reports;

use Illuminate\Support\Collection;
use Wurk\Platform\Money\Money;
use Wurk\Platform\Support\ReportPeriod;
use Wurk\Sales\Models\Sale;

/**
 * Reports → In-store sales (Sprint 112, P-16): sales recorded at the counter for the period and the one before, by
 * payment method and by product (from sales that picked products, Sprint 110). Next to "Shop sales" (online orders),
 * the two show online against in store.
 */
final readonly class CounterSalesSection
{
    /** @return array<string, mixed>|null */
    public function build(ReportPeriod $p): ?array
    {
        $now = $this->sales($p, $p->from, $p->to);
        $before = $this->sales($p, $p->previousFrom(), $p->previousTo());
        if ($now->isEmpty() && $before->isEmpty()) {
            return null;
        }
        $net = fn ($rows) => (int) $rows->sum(fn (Sale $s) => $s->amount_cents - (int) $s->refunded_cents);
        [$total, $prev] = [$net($now), $net($before)];
        $products = [];
        foreach ($now as $s) {
            foreach ((array) $s->items as $i) {
                $name = (string) ($i['name'] ?? 'Product');
                $products[$name] ??= [0, 0];
                $products[$name][0] += (int) ($i['quantity'] ?? 0);
                $products[$name][1] += (int) ($i['quantity'] ?? 0) * (int) ($i['price_cents'] ?? 0);
            }
        }
        uasort($products, fn ($a, $b) => $b[1] <=> $a[1]);
        $methods = $now->groupBy('method')->map(fn ($g) => [$g->count(), (int) $g->sum(fn (Sale $s) => $s->amount_cents - (int) $s->refunded_cents)]);
        $change = ReportPeriod::change($total, $prev);

        return [
            'title' => 'In-store sales',
            'metrics' => [
                ['label' => 'Sales at the counter (after refunds)', 'value' => $total, 'previous' => $prev, 'format' => 'money'],
                ['label' => 'Sales recorded', 'value' => $now->count(), 'previous' => $before->count(), 'format' => 'count'],
            ],
            'rows' => ['columns' => ['Products sold in store', 'Sold', 'Sales'], 'data' => array_values(array_map(fn ($name, $v) => [(string) $name, (string) $v[0], Money::format($v[1])], array_keys(array_slice($products, 0, 10, true)), array_slice($products, 0, 10, true)))],
            'extra' => ['columns' => ['Paid by', 'Sales', 'Amount'], 'data' => array_values($methods->map(fn ($v, $k) => [ucfirst(str_replace('_', ' ', (string) $k)), (string) $v[0], Money::format((int) $v[1])])->all())],
            'highlights' => $change === null ? [] : ['In-store sales were '.($change >= 0 ? 'up' : 'down').' '.abs($change).'% on the previous period.'],
        ];
    }

    /** @return Collection<int, Sale> */
    private function sales(ReportPeriod $p, \DateTimeInterface $from, \DateTimeInterface $to)
    {
        return Sale::query()->where('status', 'recorded')->whereBetween('recorded_at', [$from, $to])
            ->when($p->branchIds !== null, fn ($q) => $q->whereIn('branch_id', $p->branchIds))
            ->get(['id', 'amount_cents', 'refunded_cents', 'method', 'items']);
    }
}
