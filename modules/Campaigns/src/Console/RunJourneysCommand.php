<?php

declare(strict_types=1);

namespace Wurk\Campaigns\Console;

use Illuminate\Console\Command;
use Throwable;
use Wurk\Campaigns\Support\Journeys;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/** Each morning (Sprint 119.3): every business's journeys that are on send to the customers they fit today. */
final class RunJourneysCommand extends Command
{
    protected $signature = 'campaigns:journeys';

    protected $description = 'Send the ready-made journeys (win back, time to rebook, birthday treat) that businesses switched on';

    public function handle(TenantDirectory $tenants, TenantContext $context): int
    {
        $n = 0;
        $failed = 0;
        foreach ($tenants->activeIds() as $id) {
            $tenant = $tenants->find($id);
            if ($tenant === null || $tenant->isDemo()) {
                continue;
            }
            try {
                $n += (int) $context->run($tenant, fn (): int => app(Journeys::class)->run());
            } catch (Throwable $e) {
                $failed++;
                report($e);
                $this->error("Journeys failed for {$tenant->handle()}: {$e->getMessage()}");
            }
        }
        $this->info("Journeys reached {$n} customers.".($failed > 0 ? " {$failed} businesses failed (reported)." : ''));

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
