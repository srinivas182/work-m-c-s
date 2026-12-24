<?php

declare(strict_types=1);

namespace Wurk\Experience;

use Illuminate\Routing\Router;
use Wurk\Experience\Http\Middleware\TrackExperience;
use Wurk\Platform\Modules\ModuleServiceProvider;

/**
 * Sprint 127 — how easy WURK is to use, measured: "Was this easy?" after key tasks, speed and dead ends from real
 * visits, a SUS survey once per person, timed task tests, and HQ's UX health page.
 */
final class ExperienceServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();
        $this->app->make(Router::class)->pushMiddlewareToGroup('tenant.back-office', TrackExperience::class);
    }

    public function permissions(): array
    {
        return [
            ['key' => 'ux.view', 'label' => 'See UX health: how easy WURK is to use, and type in timed task tests', 'scope' => 'platform'],
        ];
    }

    /**
     * @return list<array{label: string, route: string, icon?: string, section?: string, permission?: string, order?: int}>
     */
    public function menu(): array
    {
        return [
            ['label' => 'UX health', 'route' => 'admin.ux', 'icon' => 'heart-pulse', 'section' => 'Platform', 'permission' => 'ux.view', 'order' => 16],
        ];
    }
}
