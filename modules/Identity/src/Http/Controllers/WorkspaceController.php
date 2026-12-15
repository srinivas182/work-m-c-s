<?php

declare(strict_types=1);

namespace Wurk\Identity\Http\Controllers;

use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Platform\Contracts\DashboardTiles;
use Wurk\Platform\Contracts\NeedsYouNow;
use Wurk\Platform\Contracts\ReadySteps;
use Wurk\Tenancy\Contracts\TenantContext;

/** Placeholder business home until the tenant dashboard is built. */
final class WorkspaceController
{
    public function __invoke(TenantContext $context): Response
    {
        $tenant = $context->current();

        return Inertia::render('Identity::Workspace', [
            'business' => ['name' => $tenant->displayName(), 'handle' => $tenant->handle()],
            'tiles' => app(DashboardTiles::class)->visible(), // modules' tiles this person may see
            'needs' => app(NeedsYouNow::class)->all(), // 26.3: what's waiting on them, newest first
            // 115.1: "Get your business ready", for the people who run the business (the coach's permission), until done.
            'ready' => Gate::allows('growth.coach') ? app(ReadySteps::class)->steps() : [],
        ]);
    }
}
