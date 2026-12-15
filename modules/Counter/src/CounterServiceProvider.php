<?php

declare(strict_types=1);

namespace Wurk\Counter;

use Wurk\Counter\Contracts\CounterCharges;
use Wurk\Counter\Support\Counter;
use Wurk\Platform\Modules\ModuleServiceProvider;

/** Payments at the counter (Sprint 40). */
final class CounterServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CounterCharges::class, Counter::class);
    }

    /**
     * @return list<array{label: string, route: string, icon?: string, section?: string, permission?: string, entitlement?: string, order?: int}>
     */
    public function menu(): array
    {
        return [['label' => 'QR pay at the counter', 'route' => 'tenant.counter.settings', 'icon' => 'credit-card', 'section' => 'Settings', 'permission' => 'payments.manage', 'order' => 812]];
    }
}
