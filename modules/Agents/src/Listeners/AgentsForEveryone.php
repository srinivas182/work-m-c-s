<?php

declare(strict_types=1);

namespace Wurk\Agents\Listeners;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Wurk\Agents\Events\AgentJoinedTeam;
use Wurk\Agents\Mail\AgentTeamJoinedMail;
use Wurk\Agents\Models\Agent;
use Wurk\Agents\Support\AgentRoster;
use Wurk\Identity\Contracts\PeopleDirectory;
use Wurk\Identity\Events\MembershipGranted;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * Sprint 132: every business owner is a WURK agent — under the agent who brought their business, when there was one —
 * and an agent hears when someone joins their team.
 */
final readonly class AgentsForEveryone
{
    public function __construct(private AgentRoster $roster, private TenantDirectory $tenants, private PeopleDirectory $people) {}

    public function owner(MembershipGranted $e): void
    {
        if ($e->role !== 'owner' || $e->kind !== 'staff') {
            return;
        }
        try {
            $tenant = $this->tenants->find($e->tenantId);
            if ($tenant === null || $tenant->isDemo()) {
                return;
            }
            $sponsor = DB::table('agent_businesses')->where('tenant_id', $e->tenantId)->value('agent_id');
            $sponsor = is_string($sponsor) && Agent::query()->whereKey($sponsor)->where('identity_id', '!=', $e->identityId)->exists() ? $sponsor : null;
            $this->roster->enrol($e->identityId, $sponsor, 'owner');
        } catch (\Throwable $ex) { // never in the way of a business being made
            Log::warning('Owner not enrolled as an agent', ['tenant' => $e->tenantId, 'error' => $ex->getMessage()]);
        }
    }

    public function joined(AgentJoinedTeam $e): void
    {
        $agent = Agent::query()->find($e->agentId);
        $sponsor = Agent::query()->find($e->sponsorId);
        if ($agent === null || $sponsor === null || $sponsor->status !== 'active') {
            return;
        }
        $people = $this->people->contacts([$agent->identity_id, $sponsor->identity_id]);
        $to = $people[$sponsor->identity_id] ?? null;
        if (($to['email'] ?? null) === null) {
            return;
        }
        Mail::to((string) $to['email'])->queue(new AgentTeamJoinedMail((string) ($to['name'] ?? ''), (string) ($people[$agent->identity_id]['name'] ?? 'Someone'),
            $agent->status === 'pending', 'https://'.config('wurk.domains.app').'/agent/team'));
    }
}
