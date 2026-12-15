<?php

declare(strict_types=1);

namespace Wurk\Team;

use Wurk\Access\Contracts\TeamDirectory;
use Wurk\Platform\Contracts\ReadySteps;
use Wurk\Platform\Modules\ModuleServiceProvider;
use Wurk\Team\Contracts\BranchLedger;
use Wurk\Team\Support\Settlements;

final class TeamServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        parent::register();
        $this->app->bind(BranchLedger::class, Settlements::class);
        // Sprint 115.1: "Get your business ready" — the team, each with their own login (optional: some work alone).
        $this->callAfterResolving(ReadySteps::class, fn (ReadySteps $r) => $r->register('team', 60, ['group' => __('Your team'),
            'title' => __('Invite your team'), 'why' => __('Each person gets their own login and sees only what their role allows — and customers can book them by name.'),
            'optional' => true, 'url' => fn (): string => route('tenant.team'),
            'done' => fn (): bool => count(array_filter(app(TeamDirectory::class)->roster(), fn (array $m) => $m['active'])) > 1]));
    }

    public function menu(): array
    {
        return [
            ['label' => 'Team', 'route' => 'tenant.team', 'icon' => 'users', 'section' => 'Settings', 'permission' => 'team.view', 'order' => 800],
            ['label' => 'Branches', 'route' => 'tenant.branches', 'icon' => 'map-pin', 'section' => 'Settings', 'permission' => 'branches.view', 'order' => 805],
        ];
    }
}
