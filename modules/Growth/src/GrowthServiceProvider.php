<?php

declare(strict_types=1);

namespace Wurk\Growth;

use Illuminate\Console\Scheduling\Schedule;
use Wurk\Growth\Console\CoachCommand;
use Wurk\Platform\Modules\ModuleServiceProvider;

/** Growth (Sprint 39): funding, the weekly coach and prices near you. */
final class GrowthServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();
        $this->loadViewsFrom($this->modulePath('resources/views'), 'growth');
        $this->callAfterResolving(Schedule::class, fn (Schedule $s) => $s->command('growth:coach')->hourlyAt(5)->onOneServer()->withoutOverlapping());
        if ($this->app->runningInConsole()) {
            $this->commands([CoachCommand::class]);
        }
    }

    public function permissions(): array
    {
        return [
            ['key' => 'growth.funding', 'label' => 'Funding: see the business’s figures and ask partners for funding'],
            ['key' => 'growth.coach', 'label' => 'The weekly coach and prices near you'],
            ['key' => 'growth.partners', 'label' => 'Funding partners and requests', 'scope' => 'platform'],
        ];
    }

    /**
     * @return list<array{label: string, route: string, icon?: string, section?: string, permission?: string, entitlement?: string, order?: int}>
     */
    public function menu(): array
    {
        return [
            ['label' => 'Weekly coach', 'route' => 'tenant.coach', 'icon' => 'sparkles', 'section' => 'Reports', 'permission' => 'growth.coach', 'order' => 610],
            ['label' => 'Prices near you', 'route' => 'tenant.prices', 'icon' => 'tag', 'section' => 'Reports', 'permission' => 'growth.coach', 'order' => 611],
            ['label' => 'Funding', 'route' => 'tenant.funding', 'icon' => 'hand-coins', 'section' => 'Money', 'permission' => 'growth.funding', 'order' => 540],
            ['label' => 'Funding partners', 'route' => 'admin.funding', 'icon' => 'hand-coins', 'section' => 'Platform', 'permission' => 'growth.partners', 'order' => 63],
        ];
    }
}
