<?php

declare(strict_types=1);

namespace Wurk\Regulars\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;
use Wurk\Regulars\Support\Regulars;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/** Daily (Sprint 36): renewal links before memberships run out; overdue and ended memberships; expired packs and vouchers. */
final class RegularsDailyCommand extends Command
{
    protected $signature = 'regulars:daily';

    protected $description = 'Membership renewals, and packs and vouchers that have run out';

    public function handle(TenantDirectory $tenants, TenantContext $context): int
    {
        $sent = 0;
        $ids = DB::table('tenants')->pluck('id')->map(fn ($id) => (string) $id)->all();
        foreach (array_chunk($ids, 500) as $chunk) {
            foreach ($tenants->activeAmong($chunk) as $tenant) {
                try {
                    $sent += (int) $context->run($tenant, fn () => app(Regulars::class)->daily());
                } catch (Throwable $e) {
                    report($e);
                }
            }
        }
        $this->info("{$sent} renewal reminder(s) sent.");

        return self::SUCCESS;
    }
}
