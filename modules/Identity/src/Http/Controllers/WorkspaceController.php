<?php

declare(strict_types=1);

namespace Wurk\Identity\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Identity\Support\HomeFocus;
use Wurk\Platform\Contracts\DashboardTiles;
use Wurk\Platform\Contracts\DashboardTrends;
use Wurk\Platform\Contracts\NeedsYouNow;
use Wurk\Platform\Contracts\ReadySteps;
use Wurk\Tenancy\Contracts\CustomDomains;
use Wurk\Tenancy\Contracts\TenantContext;

/** The business home: trends, tiles, what needs the owner now and getting ready (13.9a, 26.3, 115.1, 125.2). */
final class WorkspaceController
{
    /** 128.1: the periods the home can show, and the matching Reports period. */
    private const DAYS = [7 => '7d', 30 => '30d', 90 => null];

    public function __invoke(Request $request, TenantContext $context): Response
    {
        $tenant = $context->current();
        $days = array_key_exists((int) $request->query('days'), self::DAYS) ? (int) $request->query('days') : 30;
        $focus = app(HomeFocus::class)->pick(); // 128.4: a home that suits the kind of business

        return Inertia::render('Identity::Workspace', [
            'business' => ['name' => $tenant->displayName(), 'handle' => $tenant->handle()],
            'tiles' => app(DashboardTiles::class)->visible(), // modules' tiles this person may see
            'needs' => app(NeedsYouNow::class)->all(), // 26.3: what's waiting on them, newest first
            // 115.1: "Get your business ready", for the people who run the business (the coach's permission), until done.
            'ready' => Gate::allows('growth.coach') ? app(ReadySteps::class)->steps() : [],
            // 125.2: the last 30 days, day by day, with the 30 days before to compare — only what this person may see.
            // 128.1: …or the last 7 or 90 days, with "See the full report" for the same days.
            'trends' => HomeFocus::lead(app(DashboardTrends::class)->series($days, $tenant->timezone(), $tenant->tenantId()), $focus['lead']),
            'days' => $days,
            'report' => $this->report($tenant->handle(), $tenant->timezone(), $days),
            'focus' => $focus,
            'website' => $this->website($tenant->handle()), // 129: View website / Copy link
        ]);
    }

    /** 129: the business's website address — its own domain when that's its main address, else its WURK address. */
    private function website(string $handle): ?string
    {
        if (! Gate::allows('use-module', 'website')) {
            return null;
        }
        $scheme = parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https';
        $own = collect(app(CustomDomains::class)->list())->first(fn (array $d) => $d['primary'] && $d['status'] === 'active');
        $host = $own['host'] ?? $handle.'.'.config('wurk.domains.root');

        return $scheme.'://'.$host;
    }

    /** Reports for the same days, when this person may see them (else null, and the home shows no link). */
    private function report(string $handle, string $timezone, int $days): ?string
    {
        if (! Route::has('tenant.reports') || ! Gate::allows('reports.view') || ! Gate::allows('use-module', 'reports')) {
            return null;
        }
        $named = self::DAYS[$days];
        $today = CarbonImmutable::now($timezone);

        return route('tenant.reports', ['tenant' => $handle] + ($named !== null ? ['period' => $named]
            : ['period' => 'custom', 'from' => $today->subDays($days - 1)->toDateString(), 'to' => $today->toDateString()]));
    }
}
