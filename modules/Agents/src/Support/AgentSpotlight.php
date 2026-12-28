<?php

declare(strict_types=1);

namespace Wurk\Agents\Support;

use Illuminate\Support\Facades\DB;
use Wurk\Access\Contracts\TeamDirectory;
use Wurk\Agents\Models\Agent;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * Sprint 134b "Local spotlight": a business shows up as a ready-made post only after its owner says yes (in their
 * Share & Earn area). Agents see spotlight posts for the businesses they brought and for their own.
 */
final readonly class AgentSpotlight
{
    public function __construct(private TenantDirectory $tenants, private TenantContext $context, private AuditLog $audit) {}

    /** @return list<array{id: string, name: string, allowed: bool}> businesses this person owns */
    public function owned(string $identityId): array
    {
        $out = [];
        foreach (DB::table('memberships')->where('identity_id', $identityId)->where('kind', 'staff')->where('status', 'active')->pluck('tenant_id') as $id) {
            $tenant = $this->tenants->find((string) $id);
            if ($tenant === null || $tenant->isDemo() || ! $tenant->isActive()) {
                continue;
            }
            $owner = $this->context->run($tenant, fn () => array_filter(app(TeamDirectory::class)->roster(),
                fn (array $m) => $m['identity_id'] === $identityId && $m['role'] === 'owner' && $m['active']) !== []);
            if ($owner) {
                $out[] = ['id' => $tenant->tenantId(), 'name' => $tenant->displayName(), 'allowed' => DB::table('agent_spotlights')->where('tenant_id', $tenant->tenantId())->exists()];
            }
        }

        return $out;
    }

    public function set(string $identityId, string $tenantId, bool $allowed): void
    {
        abort_unless(in_array($tenantId, array_column($this->owned($identityId), 'id'), true), 403);
        if ($allowed) {
            DB::table('agent_spotlights')->insertOrIgnore(['tenant_id' => $tenantId, 'allowed_by' => $identityId, 'created_at' => now()]);
        } else {
            DB::table('agent_spotlights')->where('tenant_id', $tenantId)->delete();
        }
        $this->audit->record($allowed ? 'agents.spotlight_allowed' : 'agents.spotlight_withdrawn', 'tenant', $tenantId, [], ['platform' => true, 'actor_id' => $identityId]);
    }

    /** @return list<array{tenant: string, name: string, site: string}> businesses this agent may spotlight */
    public function forAgent(Agent $agent): array
    {
        $ids = DB::table('agent_businesses')->where('agent_id', $agent->id)->pluck('tenant_id')
            ->merge(DB::table('memberships')->where('identity_id', $agent->identity_id)->where('kind', 'staff')->where('status', 'active')->pluck('tenant_id'))
            ->unique()->values();
        $out = [];
        foreach (DB::table('agent_spotlights')->whereIn('tenant_id', $ids)->orderByDesc('created_at')->limit(20)->pluck('tenant_id') as $id) {
            $t = $this->tenants->find((string) $id);
            if ($t !== null && $t->isActive() && ! $t->isDemo()) {
                $out[] = ['tenant' => $t->tenantId(), 'name' => $t->displayName(), 'site' => $t->handle().'.'.config('wurk.domains.root')];
            }
        }

        return $out;
    }
}
