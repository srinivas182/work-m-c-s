<?php

declare(strict_types=1);

namespace Wurk\Jobs\Console;

use Illuminate\Console\Command;
use Throwable;
use Wurk\Jobs\Models\Job;
use Wurk\Jobs\Models\JobSettings;
use Wurk\Jobs\Support\JobSettingsStore;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * Sprint 113 (W-13, W-15): before Sprint 111, a workshop whose design came without its industry showed "Jobs are
 * switched off", and saving Job settings then stored "off" though the owner never chose it — so its quote form made
 * no jobs and its footer had no "Track my job". For a job industry that has jobs on its board, that stored "off" goes
 * back to the industry's default (on). Safe to run again.
 */
final class RepairSwitchedOffCommand extends Command
{
    protected $signature = 'jobs:repair-switched-off';

    protected $description = 'Switch jobs back on for job industries that were stored as off by mistake';

    public function handle(TenantDirectory $tenants, TenantContext $context): int
    {
        $fixed = 0;
        foreach ($tenants->activeIds() as $id) {
            $tenant = $tenants->find($id);
            if ($tenant === null) {
                continue;
            }
            try {
                $fixed += (int) $context->run($tenant, function (): bool {
                    $settings = JobSettings::query()->first();
                    if ($settings === null || $settings->enabled !== false || ! app(JobSettingsStore::class)->onByDefault() || ! Job::query()->exists()) {
                        return false;
                    }
                    $settings->update(['enabled' => null]);

                    return true;
                });
            } catch (Throwable $e) {
                report($e);
            }
        }
        $this->info("Jobs switched back on for {$fixed} business".($fixed === 1 ? '' : 'es').'.');

        return self::SUCCESS;
    }
}
