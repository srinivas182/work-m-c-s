<?php

declare(strict_types=1);

namespace Wurk\Agents\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Wurk\Access\Contracts\TeamDirectory;
use Wurk\Agents\Models\Agent;
use Wurk\Agents\Support\AgentRoster;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/** Sprint 132: makes the owners of businesses already on WURK agents too (new owners become agents when they sign up). Safe to run again. */
final class EnrolOwnersCommand extends Command
{
    protected $signature = 'agents:enrol-owners';

    protected $description = 'Make every business owner a WURK agent (under the agent who brought the business)';

    public function handle(TenantDirectory $tenants, TenantContext $context, AgentRoster $roster): int
    {
        $made = 0;
        foreach ($tenants->activeIds() as $id) {
            $tenant = $tenants->find($id);
            if ($tenant === null || $tenant->isDemo()) {
                continue;
            }
            $owners = $context->run($tenant, fn () => array_values(array_filter(app(TeamDirectory::class)->roster(), fn (array $m) => $m['role'] === 'owner' && $m['active'])));
            $sponsor = DB::table('agent_businesses')->where('tenant_id', $id)->value('agent_id');
            foreach ($owners as $owner) {
                if (Agent::query()->where('identity_id', $owner['identity_id'])->exists()) {
                    continue;
                }
                $roster->enrol($owner['identity_id'], is_string($sponsor) ? $sponsor : null, 'owner');
                $made++;
            }
        }
        $this->info("{$made} business owners are now agents.");

        return self::SUCCESS;
    }
}
