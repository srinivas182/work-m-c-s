<?php

declare(strict_types=1);

namespace Wurk\Ideas;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Routing\Router;
use Wurk\Ideas\Console\IdeasShippedCommand;
use Wurk\Ideas\Console\IdeasWeeklyCommand;
use Wurk\Ideas\Http\Middleware\ShareIdeaNotices;
use Wurk\Ideas\Sales\NoteMissingFeatureTool;
use Wurk\Platform\Contracts\SalesTools;
use Wurk\Platform\Modules\ModuleServiceProvider;

/**
 * Ideas for WURK (Sprint 102): owners say what their business needs; HQ groups them into numbered ideas by industry,
 * builds the best into WURK and its templates, and thanks the owners — by email, a pop-up and credits.
 */
final class IdeasServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();
        $this->loadViewsFrom($this->modulePath('resources/views'), 'ideas');
        $this->app->make(Router::class)->pushMiddlewareToGroup('tenant.back-office', ShareIdeaNotices::class);
        // Questions WURK's website chat couldn't answer become ideas, "asked by a prospect".
        $this->callAfterResolving(SalesTools::class, fn (SalesTools $t) => $t->register(NoteMissingFeatureTool::class));
        $this->callAfterResolving(Schedule::class, function (Schedule $s): void {
            $s->command('ideas:weekly')->weeklyOn(1, '07:41')->timezone('Africa/Johannesburg')->onOneServer()->withoutOverlapping();
        });
        if ($this->app->runningInConsole()) {
            $this->commands([IdeasShippedCommand::class, IdeasWeeklyCommand::class]);
        }
    }

    public function permissions(): array
    {
        return [
            ['key' => 'ideas.manage', 'label' => 'Read owners’ ideas, group them, mark them live and pay the thank-you credits', 'scope' => 'platform'],
        ];
    }

    /**
     * @return list<array{label: string, route: string, icon?: string, section?: string, permission?: string, order?: int}>
     */
    public function menu(): array
    {
        return [
            ['label' => 'Ideas for WURK', 'route' => 'tenant.ideas', 'icon' => 'lightbulb', 'section' => 'Settings', 'order' => 985],
            ['label' => 'Owner ideas', 'route' => 'admin.ideas', 'icon' => 'lightbulb', 'section' => 'Platform', 'permission' => 'ideas.manage', 'order' => 26],
        ];
    }
}
