<?php

declare(strict_types=1);

namespace Wurk\Reports\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Wurk\Access\Contracts\TeamDirectory;
use Wurk\Platform\Contracts\BusinessReports;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Platform\Support\ReportPeriod;
use Wurk\Reports\Mail\MonthlyReportMail;
use Wurk\Reports\Mail\ReportSummaryMail;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * The owners' summary email (Sprint 15.1b): weekly (Mondays, for the last 7 days) by default, monthly (the 1st, for the
 * month before), or off. Sent once per period, on the business's own calendar, to its owners.
 */
final readonly class ReportSummaries
{
    public function __construct(private TenantDirectory $tenants, private TenantContext $context, private BusinessReports $reports) {}

    public function setting(): string
    {
        return (string) (DB::connection($this->context->connectionName())->table('report_settings')->where('tenant_id', $this->context->id())->value('summary') ?? 'weekly');
    }

    public function save(string $summary): void
    {
        DB::connection($this->context->connectionName())->table('report_settings')->updateOrInsert(['tenant_id' => $this->context->id()], ['summary' => $summary, 'updated_at' => now()]);
    }

    /** Sprint 146: whether the monthly growth report goes out on the 1st. */
    public function monthlyReportOn(): bool
    {
        $v = DB::connection($this->context->connectionName())->table('report_settings')->where('tenant_id', $this->context->id())->value('monthly_report');

        return $v === null ? true : (bool) $v;
    }

    public function saveMonthlyReport(bool $on): void
    {
        DB::connection($this->context->connectionName())->table('report_settings')->updateOrInsert(['tenant_id' => $this->context->id()], ['monthly_report' => $on, 'updated_at' => now()]);
    }

    /** Sprint 146: on the 1st, after 07:00 in the business's time, "Your month" for the month before — once. */
    public function sendMonthIfDue(): bool
    {
        $local = CarbonImmutable::now($this->context->current()->timezone());
        $month = $local->subMonthNoOverflow()->startOfMonth();
        $db = DB::connection($this->context->connectionName());
        if ($local->day !== 1 || $local->hour < 7 || ! $this->monthlyReportOn()
            || $db->table('report_settings')->where('tenant_id', $this->context->id())->value('month_report_sent_for') === $month->format('Y-m')) {
            return false;
        }
        $owners = app(TeamDirectory::class)->emailsWithPermission('billing.manage');
        if ($owners === []) {
            return false;
        }
        $report = app(MonthlyReport::class)->build($month);
        $link = route('tenant.reports.month', ['tenant' => $this->context->current()->handle(), 'month' => $month->format('Y-m')]);
        foreach ($owners as $email) {
            Mail::to($email)->send(new MonthlyReportMail($this->context->current()->displayName(), $report, $link));
        }
        $db->table('report_settings')->updateOrInsert(['tenant_id' => $this->context->id()], ['month_report_sent_for' => $month->format('Y-m'), 'updated_at' => now()]);
        app(PushNotifications::class)->notify('brief', __('Your :month report is ready', ['month' => $month->format('F')]), $report['headline'], $link, 'billing.manage');

        return true;
    }

    /** Daily: send what's due. @return int businesses emailed */
    public function sendDue(): int
    {
        $sent = 0;
        foreach ($this->tenants->activeIds() as $id) {
            $tenant = $this->tenants->find($id);
            if ($tenant === null || $tenant->isDemo()) {
                continue;
            }
            $sent += (int) $this->context->run($tenant, fn (): bool => $this->sendIfDue());
            $this->context->run($tenant, fn (): bool => $this->sendMonthIfDue()); // 146
        }

        return $sent;
    }

    private function sendIfDue(): bool
    {
        $setting = $this->setting();
        $local = CarbonImmutable::now($this->context->current()->timezone());
        if ($local->hour < 7) {
            return false; // in the morning, the business's time
        }
        $today = $local->startOfDay();
        [$from, $span] = match (true) {
            $setting === 'weekly' && $today->isMonday() => [$today->subDays(7), 'weekly summary'],
            // 146: on the 1st the monthly growth report goes instead (unless the owner switched that off).
            $setting === 'monthly' && $today->day === 1 && ! $this->monthlyReportOn() => [$today->subMonth(), 'monthly summary'],
            default => [null, ''],
        };
        $db = DB::connection($this->context->connectionName());
        if ($from === null || $db->table('report_settings')->where('tenant_id', $this->context->id())->value('summary_sent_for') === $today->toDateString()) {
            return false;
        }
        $owners = app(TeamDirectory::class)->emailsWithPermission('billing.manage');
        if ($owners === []) {
            return false;
        }
        $stored = (string) config('app.timezone');
        $period = new ReportPeriod($from->setTimezone($stored), $today->setTimezone($stored), null, forOwners: true);
        $sections = $this->reports->sections($period);
        $highlights = array_values(array_merge(...array_map(fn ($s) => (array) ($s['highlights'] ?? []), $sections ?: [[]])));
        $lines = array_values(array_map(fn ($s) => ['title' => (string) $s['title'], 'lines' => array_values(array_map(fn ($m) => $m['label'].': '.ReportExport::value($m, 'value')
            .(empty($m['snapshot']) ? ' (was '.ReportExport::value($m, 'previous').')' : ''), (array) $s['metrics']))], $sections));
        $link = route('tenant.reports', ['tenant' => $this->context->current()->handle()]);
        foreach ($owners as $email) {
            Mail::to($email)->send(new ReportSummaryMail($this->context->current()->displayName(), $span, $highlights, $lines, $link));
        }
        $db->table('report_settings')->updateOrInsert(['tenant_id' => $this->context->id()], ['summary_sent_for' => $today->toDateString(), 'updated_at' => now()]);

        return true;
    }
}
