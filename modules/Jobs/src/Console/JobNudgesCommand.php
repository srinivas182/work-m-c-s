<?php

declare(strict_types=1);

namespace Wurk\Jobs\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;
use Wurk\Jobs\Support\JobTeam;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/** Every 15 minutes (Sprint 104): late warnings before a promised time, and one reminder for quotes unanswered for a day. */
final class JobNudgesCommand extends Command
{
    protected $signature = 'jobs:nudges';

    protected $description = 'Warn teams before jobs run late, and remind customers about unanswered quotes';

    public function handle(TenantDirectory $tenants, TenantContext $context): int
    {
        $ids = [];
        foreach ($tenants->shardConnections() as $connection) { // only businesses with something to nudge: one query per shard
            try {
                $ids = [...$ids, ...DB::connection($connection)->table('work_jobs')->whereNull('closed_at')
                    ->where(fn ($q) => $q->where(fn ($q) => $q->whereNull('late_warned_at')->where('ready_by', '<', now()->addMinutes(30)))
                        ->orWhere(fn ($q) => $q->where('quote_status', 'sent')->whereNull('quote_reminded_at')->where('quote_sent_at', '<', now()->subHours(JobTeam::QUOTE_REMINDER_HOURS))))
                    ->distinct()->pluck('tenant_id')->map(fn ($id) => (string) $id)->all()];
            } catch (Throwable $e) {
                report($e);
            }
        }
        $late = $reminded = 0;
        foreach ($tenants->activeAmong(array_values(array_unique($ids))) as $tenant) {
            try {
                $r = $context->run($tenant, fn () => app(JobTeam::class)->nudge());
                $late += $r['late'];
                $reminded += $r['reminded'];
            } catch (Throwable $e) {
                report($e);
            }
        }
        $this->info("{$late} late warning(s), {$reminded} quote reminder(s).");

        return self::SUCCESS;
    }
}
