<?php

declare(strict_types=1);

namespace Wurk\Identity\Support;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Throwable;
use Wurk\Platform\Contracts\BusinessFacts;

/**
 * Sprint 128.4 — a home that suits the business: a salon opens on bookings, a shop on orders, a mechanic or plumber on
 * jobs; anyone else on sales. The kind of business comes from how its website was set up; what it can do comes from
 * its package and the person's role — so a salon without bookings, or a stylist who can't add them, falls back.
 */
final class HomeFocus
{
    /** design category => what the home leads with */
    private const BY_CATEGORY = [
        'salon-beauty' => 'bookings', 'health' => 'bookings', 'spa-wellness' => 'bookings', 'fitness' => 'bookings', 'barbershop' => 'bookings',
        'car-wash' => 'bookings', 'education-training' => 'bookings',
        'retail' => 'shop', 'spaza-grocery' => 'shop', 'beauty-supplies' => 'shop', 'tailoring-fashion' => 'shop', 'agriculture' => 'shop', 'catering' => 'shop',
        'car-mechanics' => 'jobs', 'trades-home' => 'jobs', 'cleaning' => 'jobs', 'security' => 'jobs', 'transport-logistics' => 'jobs',
        'events-creative' => 'jobs', 'professional-services' => 'jobs',
    ];

    /** what the home leads with => [module, permission, the trend to show first, the main buttons (label, route, query)] */
    private const FOCUS = [
        'bookings' => ['bookings', 'bookings.manage', 'bookings.count', [['Add a booking', 'tenant.bookings.calendar', '#add-booking'], ['Today’s list', 'tenant.today', '']]],
        'shop' => ['shop', 'shop.orders', 'money.took', [['Orders to pack', 'tenant.shop.orders', '?show=todo'], ['Add a product', 'tenant.shop.products', '']]],
        'jobs' => ['jobs', 'jobs.manage', 'money.took', [['New job', 'tenant.jobs.create', ''], ['Job board', 'tenant.jobs', '']]],
        'sales' => ['crm', 'sales.record', 'money.took', [['Record a sale', 'tenant.sales', ''], ['Today’s list', 'tenant.today', '']]],
    ];

    /** @return array{focus: string, lead: string, actions: list<array{label: string, href: string}>} */
    public function pick(): array
    {
        try {
            $category = app(BusinessFacts::class)->category();
        } catch (Throwable) {
            $category = null;
        }
        $wanted = self::BY_CATEGORY[(string) $category] ?? 'sales';
        foreach (array_unique([$wanted, 'sales', 'bookings', 'shop', 'jobs']) as $key) {
            [$module, $permission, $lead, $buttons] = self::FOCUS[$key];
            if (! Gate::allows($permission) || ! Gate::allows('use-module', $module)) {
                continue;
            }
            $actions = [];
            foreach ($buttons as [$label, $route, $suffix]) {
                if (Route::has($route)) {
                    $actions[] = ['label' => __($label), 'href' => route($route, [], false).$suffix];
                }
            }

            // The chart leads with this business's measure only when its kind chose it; a fallback keeps the usual order.
            return ['focus' => $key, 'lead' => $key === $wanted ? $lead : 'money.took', 'actions' => $actions];
        }

        return ['focus' => 'none', 'lead' => 'money.took', 'actions' => []];
    }

    /**
     * The trends with the one this business cares about most first (the home's chart opens on it).
     *
     * @template T of array{key: string}
     *
     * @param  list<T>  $trends
     * @return list<T>
     */
    public static function lead(array $trends, string $lead): array
    {
        usort($trends, fn (array $a, array $b) => ($b['key'] === $lead) <=> ($a['key'] === $lead));

        return $trends;
    }
}
