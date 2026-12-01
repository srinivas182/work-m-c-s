<?php

declare(strict_types=1);

namespace Wurk\Billing\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Billing\Mail\ClosedDataMail;
use Wurk\Billing\Models\BillingAccount;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\PackageExtras;
use Wurk\Tenancy\Contracts\TenantDirectory;
use Wurk\Tenancy\Contracts\TenantProvisioner;

/**
 * Closed businesses (Sprint 30b): their data is kept for the days WURK sets (90 by default). The owner is told a week
 * before the date; after it the data is removed for good — only when WURK has switched that on in Admin.
 */
final class ClosedDataCommand extends Command
{
    /** How long before the date the owner is told. */
    public const WARN_DAYS = 7;

    protected $signature = 'billing:closed-data';

    protected $description = 'Warn owners of closed businesses before their data is removed, and remove it when the time is up';

    public function handle(Catalog $catalog, PackageExtras $extras, TenantDirectory $tenants, TenantProvisioner $provisioning, AuditLog $audit): int
    {
        ['keep_days' => $keep, 'delete' => $delete] = $extras->all()['closed'];
        $warned = $removed = 0;

        foreach ($catalog->closedBusinesses() as $closed) {
            $until = Carbon::parse($closed['closed_at'])->addDays($keep);
            $tenant = $tenants->find($closed['tenant_id']);
            if ($tenant === null) {
                continue;
            }

            if (! $closed['warned'] && now()->greaterThanOrEqualTo($until->copy()->subDays(self::WARN_DAYS))) {
                $email = BillingAccount::query()->whereKey($closed['tenant_id'])->value('billing_email');
                if (is_string($email) && $email !== '') {
                    Mail::to($email)->send(new ClosedDataMail($tenant->displayName(), $until->copy()->timezone('Africa/Johannesburg')->format('j F Y'),
                        'https://'.config('wurk.domains.app').'/'.$tenant->handle().'/settings/billing', $delete));
                }
                $catalog->markClosureWarned($closed['tenant_id']);
                $warned++;

                continue; // never warned and removed on the same run: the owner always gets the week
            }

            if ($delete && $closed['warned'] && now()->greaterThanOrEqualTo($until)) {
                $provisioning->archive($closed['tenant_id']);
                $provisioning->purge($closed['tenant_id']);
                $audit->record('tenant.closed_data_removed', 'tenant', $closed['tenant_id'], ['closed_at' => $closed['closed_at'], 'kept_days' => $keep], ['platform' => true]);
                $removed++;
            }
        }

        $this->components->info("Warned {$warned}, removed {$removed}.");

        return self::SUCCESS;
    }
}
