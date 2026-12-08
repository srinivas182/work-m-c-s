<?php

declare(strict_types=1);

namespace Wurk\Jobs;

use Illuminate\Console\Scheduling\Schedule;
use Wurk\Jobs\Console\JobNudgesCommand;
use Wurk\Jobs\Receptionist\JobStatusTool;
use Wurk\Jobs\Receptionist\RequestJobTool;
use Wurk\Jobs\Support\JobsShown;
use Wurk\Jobs\Support\WebsiteJobRequests;
use Wurk\Platform\Contracts\JobRequests;
use Wurk\Platform\Contracts\ReceptionistTools;
use Wurk\Platform\Modules\ModuleServiceProvider;

/**
 * Jobs (Sprint 103): job cards for workshops and trades — request, quote, approve line by line, assign, stages the
 * customer follows on a link, conversation, invoice. The business's AI receptionist takes requests and answers
 * "where's my job?".
 */
final class JobsServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(JobRequests::class, WebsiteJobRequests::class); // 105
    }

    public function boot(): void
    {
        parent::boot();
        $this->loadViewsFrom($this->modulePath('resources/views'), 'jobs');
        $this->callAfterResolving(Schedule::class, function (Schedule $s): void {
            $s->command('jobs:nudges')->everyFifteenMinutes()->onOneServer()->withoutOverlapping(); // 104
        });
        if ($this->app->runningInConsole()) {
            $this->commands([JobNudgesCommand::class]);
        }
        $this->callAfterResolving(ReceptionistTools::class, function (ReceptionistTools $t): void {
            $t->register(RequestJobTool::class);
            $t->register(JobStatusTool::class);
        });
    }

    public function permissions(): array
    {
        return [
            ['key' => 'jobs.manage', 'label' => 'Jobs: create, quote, assign, invoice and see every job'],
            ['key' => 'jobs.work', 'label' => 'Jobs: work on the jobs assigned to them — stages, notes and messages to the customer'],
        ];
    }

    /**
     * @return list<array{label: string, route: string, icon?: string, section?: string, permission?: string, order?: int, entitlement?: string, shown?: class-string}>
     */
    public function menu(): array
    {
        return [
            ['label' => 'Jobs', 'route' => 'tenant.jobs', 'icon' => 'wrench', 'section' => 'Jobs', 'permission' => 'jobs.work', 'entitlement' => 'jobs', 'shown' => JobsShown::class, 'order' => 150],
            // Always reachable for owners, so a business outside the trades can switch jobs on.
            ['label' => 'Job settings', 'route' => 'tenant.jobs.settings', 'icon' => 'settings', 'section' => 'Jobs', 'permission' => 'jobs.manage', 'entitlement' => 'jobs', 'order' => 151],
        ];
    }
}
