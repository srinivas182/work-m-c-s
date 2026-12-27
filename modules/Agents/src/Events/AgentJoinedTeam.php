<?php

declare(strict_types=1);

namespace Wurk\Agents\Events;

/** 132: someone new joined an agent's team (directly under $sponsorId). */
final readonly class AgentJoinedTeam
{
    public function __construct(public string $agentId, public string $sponsorId) {}
}
