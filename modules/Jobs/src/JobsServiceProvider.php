<?php

declare(strict_types=1);

namespace Wurk\Jobs;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Wurk\Jobs\Console\JobNudgesCommand;
use Wurk\Jobs\Console\RepairSwitchedOffCommand;
use Wurk\Jobs\Models\Job;
use Wurk\Jobs\Receptionist\JobStatusTool;
use Wurk\Jobs\Receptionist\RequestJobTool;
use Wurk\Jobs\Search\JobSearch;
use Wurk\Jobs\Support\JobSettingsStore;
use Wurk\Jobs\Support\JobsGetStarted;
use Wurk\Jobs\Support\JobsShown;
use Wurk\Jobs\Support\WebsiteJobRequests;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\FinishedVisits;
use Wurk\Platform\Contracts\GetStarted;
use Wurk\Platform\Contracts\GlobalSearch;
use Wurk\Platform\Contracts\JobRequests;
use Wurk\Platform\Contracts\NeedsYouNow;
use Wurk\Platform\Contracts\ReadySteps;
use Wurk\Platform\Contracts\ReceptionistTools;
use Wurk\Platform\Modules\ModuleServiceProvider;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Jobs (Sprint 103): job cards for workshops and trades — request, quote, approve line by line, assign, stages the
 * customer follows on a link, conversation, invoice. The business's AI receptionist takes requests and answers
 * "where's my job?".
 */
final class JobsServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        // 128.2: search across everything — this module's records in the top bar.
        $this->callAfterResolving(GlobalSearch::class, function (GlobalSearch $s): void {
            $s->register('business', 'Jobs', 40, fn (string $q, Request $r): array => app(JobSearch::class)($q, $r));
        });
        $this->callAfterResolving(GetStarted::class, fn (GetStarted $g) => JobsGetStarted::register($g)); // 128.3: "Get started" on this module's pages
        $this->app->bind(JobRequests::class, WebsiteJobRequests::class); // 105
    }

    public function boot(): void
    {
        parent::boot();
        $this->loadViewsFrom($this->modulePath('resources/views'), 'jobs');
        // 142: on Home — quotes still to send (a day after the job came in) and jobs due today that aren't ready.
        $this->callAfterResolving(NeedsYouNow::class, fn (NeedsYouNow $n) => $n->register('jobs', function (): array {
            if (! Gate::allows('jobs.manage') || ! app(Entitlements::class)->entitled(app(TenantContext::class)->id(), 'jobs') || ! Route::has('tenant.jobs.show')) {
                return [];
            }
            $open = fn (Job $j) => route('tenant.jobs.show', $j->id);
            $quotes = Job::query()->whereNull('closed_at')->where('quote_status', 'none')->whereIn('stage', ['received', 'checking'])
                ->where('created_at', '<=', now()->subDay())->oldest('created_at')->limit(3)->get()
                ->map(fn (Job $j) => ['id' => 'job-quote:'.$j->id, 'kind' => __('Quote to send'), 'title' => $j->customer_name,
                    'detail' => $j->subject.' · '.__('waiting since :ago', ['ago' => $j->created_at?->diffForHumans()]), 'at' => (string) $j->created_at?->toIso8601String(),
                    'url' => $open($j), 'actions' => [['label' => __('Send the quote'), 'url' => $open($j), 'data' => [], 'tone' => 'primary', 'link' => true]]]);
            $due = Job::query()->whereNull('closed_at')->whereNull('ready_at')->whereNotNull('ready_by')->where('ready_by', '<=', now()->endOfDay())
                ->orderBy('ready_by')->limit(3)->get()
                ->map(fn (Job $j) => ['id' => 'job-due:'.$j->id, 'kind' => __('Due today'), 'title' => $j->customer_name,
                    'detail' => $j->subject.' · '.__('promised for :time', ['time' => $j->ready_by?->format('H:i')]), 'at' => now()->toIso8601String(),
                    'url' => $open($j), 'actions' => [['label' => __('Open'), 'url' => $open($j), 'data' => [], 'tone' => 'primary', 'link' => true]]]);

            return [...$due->values()->all(), ...$quotes->values()->all()];
        }));
        // Sprint 115.1: "Get your business ready" — for a business that works in jobs, the first one on the board.
        $this->callAfterResolving(ReadySteps::class, fn (ReadySteps $r) => $r->register('first_job', 50, ['group' => __('Jobs'),
            'title' => __('Open your first job'), 'why' => __('Each customer gets a link to follow their job, approve quotes and pay — fewer “is it ready?” calls.'),
            'url' => fn (): string => route('tenant.jobs'),
            'applies' => fn (): bool => app(Entitlements::class)->entitled(app(TenantContext::class)->id(), 'jobs') && app(JobSettingsStore::class)->inUse(),
            'done' => fn (): bool => Job::query()->exists()]));
        $this->callAfterResolving(Schedule::class, function (Schedule $s): void {
            $s->command('jobs:nudges')->everyFifteenMinutes()->onOneServer()->withoutOverlapping(); // 104
        });
        if ($this->app->runningInConsole()) {
            $this->commands([JobNudgesCommand::class, RepairSwitchedOffCommand::class]);
        }
        // Sprint 110: a finished job is a finished visit — Reviews asks the customer how it went, a few hours later.
        $this->callAfterResolving(FinishedVisits::class, fn (FinishedVisits $v) => $v->register('jobs', fn (\DateTimeInterface $from, \DateTimeInterface $until) => Job::query()
            ->where('stage', 'done')->where('closed_at', '>=', $from)->where('closed_at', '<', $until)->get()
            ->map(fn (Job $j) => ['key' => 'job:'.$j->id, 'kind' => 'job', 'title' => $j->subject, 'customer' => $j->customer_name,
                'phone' => $j->customer_phone, 'email' => $j->customer_email, 'finished_at' => $j->closed_at?->toIso8601String()])));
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
            // Sprint 111: only where jobs are used (a salon saw Jobs in its menu); others switch them on from Plan & usage.
            ['label' => 'Job settings', 'route' => 'tenant.jobs.settings', 'icon' => 'settings', 'section' => 'Jobs', 'permission' => 'jobs.manage', 'entitlement' => 'jobs', 'shown' => JobsShown::class, 'order' => 151],
        ];
    }
}
