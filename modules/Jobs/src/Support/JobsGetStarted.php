<?php

declare(strict_types=1);

namespace Wurk\Jobs\Support;

use Illuminate\Support\Facades\Gate;
use Wurk\Jobs\Models\Job;
use Wurk\Jobs\Models\JobSettings;
use Wurk\Platform\Contracts\GetStarted;

/** 128.3: "Get started with jobs" on the job board — the stages, the first job, the first quote. */
final class JobsGetStarted
{
    public static function register(GetStarted $g): void
    {
        $g->register('jobs', __('Get started with jobs'), ['tenant.jobs'], [
            ['title' => __('Check the stages a job goes through'), 'url' => fn () => route('tenant.jobs.settings'), 'done' => fn (): bool => JobSettings::query()->exists()],
            ['title' => __('Open your first job card'), 'url' => fn () => route('tenant.jobs.create'), 'done' => fn (): bool => Job::query()->exists()],
            ['title' => __('Send a quote from a job'), 'url' => null, 'done' => fn (): bool => Job::query()->where('quote_status', '!=', 'none')->exists()],
        ], fn (): bool => Gate::allows('jobs.manage') && Gate::allows('use-module', 'jobs'));
    }
}
