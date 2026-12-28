<?php

declare(strict_types=1);

namespace Wurk\Reports\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Access\Contracts\TeamDirectory;
use Wurk\Platform\Contracts\BusinessReports;
use Wurk\Platform\Contracts\DashboardTrends;
use Wurk\Platform\Support\ReportPeriod;
use Wurk\Reports\Support\MonthlyReport;
use Wurk\Reports\Support\ReportExport;
use Wurk\Reports\Support\ReportSummaries;
use Wurk\Tenancy\Contracts\BranchDirectory;
use Wurk\Tenancy\Contracts\TenantContext;

/** Reports (Sprint 15.1): every module's section for a period, compared with the previous one. */
final class ReportsController
{
    public const PERIODS = ['month' => 'This month', '7d' => 'Last 7 days', '30d' => 'Last 30 days', 'quarter' => 'This quarter', 'year' => 'This year', 'custom' => 'Choose dates'];

    /** @return array{0: ReportPeriod, 1: list<array<string, mixed>>} the period and sections this person may see */
    private function report(Request $request, TenantContext $context, BranchDirectory $branches, TeamDirectory $team, BusinessReports $reports): array
    {
        $me = collect($team->roster())->firstWhere('identity_id', (string) Auth::id());
        $mine = $me === null || $me['all_branches'] ? null : $me['branches'];
        $visible = array_values(array_filter($branches->all(), fn ($b) => $mine === null || in_array($b['id'], $mine, true)));
        $branch = (string) $request->query('branch', '');
        $chosen = $branch !== '' && in_array($branch, array_column($visible, 'id'), true) ? [$branch] : $mine;
        $name = array_key_exists((string) $request->query('period'), self::PERIODS) ? (string) $request->query('period') : 'month';
        $period = ($name === 'custom' ? ReportPeriod::between((string) $request->query('from'), (string) $request->query('to'), $context->current()->timezone(), $chosen) : null)
            ?? ReportPeriod::named($name === 'custom' ? 'month' : $name, $context->current()->timezone(), $chosen); // a bad range falls back to this month

        return [$period, $reports->sections($period)];
    }

    /** CSV or PDF of the same report (Sprint 15.1b). */
    public function export(Request $request, string $format, TenantContext $context, BranchDirectory $branches, TeamDirectory $team, BusinessReports $reports, ReportExport $export): \Symfony\Component\HttpFoundation\Response
    {
        Gate::authorize('reports.view');
        [$period, $sections] = $this->report($request, $context, $branches, $team, $reports);
        $name = $context->current()->handle().'-report-'.$period->from->toDateString().'-to-'.$period->to->toDateString();
        if ($format === 'pdf') {
            $highlights = array_values(array_merge(...array_map(fn ($s) => (array) ($s['highlights'] ?? []), $sections ?: [[]])));

            return response($export->pdf($sections, $highlights, $context->current()->displayName(), $period), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => "attachment; filename=\"{$name}.pdf\""]);
        }

        return response($export->csv($sections), 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => "attachment; filename=\"{$name}.csv\""]);
    }

    public function summary(Request $request, ReportSummaries $summaries): RedirectResponse
    {
        Gate::authorize('billing.manage');
        $summaries->save((string) $request->validate(['summary' => ['required', 'in:weekly,monthly,off']])['summary']);

        return back()->with('status', 'Saved.');
    }

    public function __invoke(Request $request, TenantContext $context, BranchDirectory $branches, TeamDirectory $team, BusinessReports $reports): Response
    {
        Gate::authorize('reports.view');
        $me = collect($team->roster())->firstWhere('identity_id', (string) Auth::id());
        $mine = $me === null || $me['all_branches'] ? null : $me['branches']; // managers: their own branches only
        $visible = array_values(array_filter($branches->all(), fn ($b) => $mine === null || in_array($b['id'], $mine, true)));
        $branch = (string) $request->query('branch', '');
        $chosen = $branch !== '' && in_array($branch, array_column($visible, 'id'), true) ? [$branch] : $mine;
        $name = array_key_exists((string) $request->query('period'), self::PERIODS) ? (string) $request->query('period') : 'month';
        $period = ($name === 'custom' ? ReportPeriod::between((string) $request->query('from'), (string) $request->query('to'), $context->current()->timezone(), $chosen) : null)
            ?? ReportPeriod::named($name === 'custom' ? 'month' : $name, $context->current()->timezone(), $chosen); // a bad range falls back to this month
        $sections = $reports->sections($period);

        return Inertia::render('Reports::Overview', [
            'period' => $name, 'periods' => self::PERIODS, 'branch' => $chosen !== null && count($chosen) === 1 && $branch !== '' ? $branch : '',
            'branches' => $branches->several() ? array_map(fn ($b) => ['id' => $b['id'], 'name' => $b['name']], $visible) : [],
            'allBranches' => $mine === null,
            'range' => ['from' => $period->from->setTimezone($context->current()->timezone())->toDateString(), 'to' => $period->to->subSecond()->setTimezone($context->current()->timezone())->toDateString()],
            'highlights' => array_values(array_merge(...array_map(fn ($s) => (array) ($s['highlights'] ?? []), $sections ?: [[]]))),
            'sections' => $sections,
            // 125.2: the same 30-day trends as the home, drawn at the top of Reports.
            'trends' => app(DashboardTrends::class)->series(30, $context->current()->timezone(), $context->id()),
            'summary' => Gate::allows('billing.manage') ? app(ReportSummaries::class)->setting() : null,
            'monthlyReport' => Gate::allows('billing.manage') ? app(ReportSummaries::class)->monthlyReportOn() : null, // 146
        ]);
    }

    /** Sprint 146: "Your month" — last month by default, or any month this year and last (?month=2026-11). */
    public function month(Request $request, TenantContext $context, MonthlyReport $report): Response
    {
        Gate::authorize('billing.manage');
        $tz = $context->current()->timezone();
        $latest = CarbonImmutable::now($tz)->subMonthNoOverflow()->startOfMonth();
        $asked = is_string($m = $request->query('month')) && preg_match('/^\d{4}-\d{2}$/', $m) === 1 ? CarbonImmutable::createFromFormat('!Y-m', $m, $tz) : null;
        $month = $asked instanceof CarbonImmutable && $asked->lte($latest) && $asked->gte($latest->subMonths(23)) ? $asked : $latest;

        return Inertia::render('Reports::Month', [...$report->build($month), 'chosen' => $month->format('Y-m'),
            'months' => array_map(fn (int $i) => ['value' => $latest->subMonths($i)->format('Y-m'), 'label' => $latest->subMonths($i)->format('F Y')], range(0, 11))]);
    }

    public function monthlyReport(Request $request, ReportSummaries $summaries): RedirectResponse
    {
        Gate::authorize('billing.manage');
        $summaries->saveMonthlyReport($request->boolean('on'));

        return back()->with('status', 'Saved.');
    }
}
