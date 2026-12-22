<?php

declare(strict_types=1);

namespace Wurk\Shop\Http\Controllers\Admin;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Shop\Support\ShopNumbers;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * HQ (124.5): every business that sells, over the last 30 days — views, orders, sales, conversion and what cart
 * reminders brought back — to spot shops that struggle and show real numbers in sales talks. Worked out at most once
 * an hour (it visits each business's numbers).
 */
final class ShopsOverviewController
{
    public function __invoke(TenantDirectory $tenants, TenantContext $context, Entitlements $entitlements): Response
    {
        Gate::authorize('metrics.view');
        $rows = Cache::remember('hq-shops-overview', 3600, function () use ($tenants, $context, $entitlements): array {
            $out = [];
            foreach (array_slice($tenants->activeIds(), 0, 500) as $id) {
                if (! $entitlements->entitled($id, 'shop') || ($tenant = $tenants->find($id)) === null) {
                    continue;
                }
                try {
                    $n = $context->run($tenant, fn () => app(ShopNumbers::class)->report(30)['now']);
                } catch (\Throwable $e) {
                    report($e);

                    continue;
                }
                $out[] = ['id' => $id, 'name' => $tenant->displayName(), 'handle' => $tenant->handle(), ...$n,
                    'conversion' => $n['views'] > 0 ? round($n['paid'] / $n['views'] * 100, 1) : null];
            }
            usort($out, fn (array $a, array $b) => $b['revenue_cents'] <=> $a['revenue_cents']);

            return $out;
        });
        $sum = fn (string $k) => (int) array_sum(array_column($rows, $k));

        return Inertia::render('Shop::Admin/ShopsOverview', ['rows' => $rows, 'totals' => [
            'shops' => count($rows), 'views' => $sum('views'), 'paid' => $sum('paid'), 'revenue_cents' => $sum('revenue_cents'),
            'recovered_cents' => $sum('recovered_cents'), 'checkouts' => $sum('checkouts'), 'orders' => $sum('orders'),
        ]]);
    }
}
