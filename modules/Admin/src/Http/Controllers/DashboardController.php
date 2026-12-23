<?php

declare(strict_types=1);

namespace Wurk\Admin\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Wurk\Audit\Contracts\AuditFeed;
use Wurk\Identity\Contracts\PeopleDirectory;
use Wurk\Platform\Contracts\HqBreakdowns;
use Wurk\Platform\Contracts\HqTrends;
use Wurk\Tenancy\Contracts\TenantDirectory;

/** WURK staff home: how WURK is doing (125.4: trends and how businesses split), capacity and recent activity. */
final class DashboardController
{
    public function __invoke(TenantDirectory $tenants, PeopleDirectory $people, AuditFeed $audit): Response
    {
        return Inertia::render('Admin::Dashboard', [
            'businesses' => $tenants->summary(),
            'staff' => $people->staffCount(),
            'recent' => $audit->recentPlatform(),
            'trends' => app(HqTrends::class)->series(30, 'Africa/Johannesburg', 'hq'),
            'breakdowns' => app(HqBreakdowns::class)->all(),
        ]);
    }
}
