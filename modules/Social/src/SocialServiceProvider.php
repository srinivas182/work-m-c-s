<?php

declare(strict_types=1);

namespace Wurk\Social;

use Illuminate\Console\Scheduling\Schedule;
use Wurk\Platform\Modules\ModuleServiceProvider;
use Wurk\Social\Console\PublishPostsCommand;

/** Social media calendar (Sprint 33). */
final class SocialServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();
        $this->callAfterResolving(Schedule::class, fn (Schedule $s) => $s->command('social:publish')->everyFiveMinutes()->onOneServer()->withoutOverlapping());
        if ($this->app->runningInConsole()) {
            $this->commands([PublishPostsCommand::class]);
        }
    }

    public function permissions(): array
    {
        return [['key' => 'social.manage', 'label' => 'Social media: plan, approve and publish posts']];
    }

    /**
     * @return list<array{label: string, route: string, icon?: string, section?: string, permission?: string, entitlement?: string, order?: int}>
     */
    public function menu(): array
    {
        return [['label' => 'Social media', 'route' => 'tenant.social', 'icon' => 'calendar', 'section' => 'Customers', 'permission' => 'social.manage', 'entitlement' => 'marketing', 'order' => 445]];
    }
}
