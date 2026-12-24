<?php

declare(strict_types=1);

namespace Wurk\Experience;

use Illuminate\Routing\Router;
use Illuminate\Support\Facades\DB;
use Wurk\Experience\Http\Middleware\TrackExperience;
use Wurk\Experience\Support\Tasks;
use Wurk\Platform\Contracts\GetStarted;
use Wurk\Platform\Modules\ModuleServiceProvider;
use Wurk\Tenancy\Contracts\TenantContext;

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
        // 128.3: the "Get started" checklists this person put away, in this business.
        $this->callAfterResolving(GetStarted::class, fn (GetStarted $g) => $g->dismissedFrom(function (): array {
            $context = app(TenantContext::class);
            $id = auth()->id();

            return $context->has() && $id !== null
                ? array_values(array_map('strval', DB::table('ux_started_dismissed')->where('tenant_id', $context->id())->where('who', Tasks::who((string) $id))->pluck('module')->all()))
                : [];
        }));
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
