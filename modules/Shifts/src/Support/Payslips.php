<?php

declare(strict_types=1);

namespace Wurk\Shifts\Support;

use Carbon\CarbonImmutable;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Payslips (Sprint 37): a monthly salary or hours × rate, plus commission and tips (26.4); UIF of 1% from the employee
 * and 1% from the employer up to the ceiling (Admin can change it when the Minister does); PAYE as the owner works it
 * out from SARS's tables (WURK doesn't calculate income tax); and annual leave by the Basic Conditions of Employment Act:
 * 1 day for every 17 days worked, less approved leave.
 */
final readonly class Payslips
{
    /** UIF: 1% each, on pay up to the ceiling (R17,712 a month since 1 June 2021). */
    public const UIF_BP = 100;

    public function __construct(private TenantContext $context, private Earnings $earnings, private AuditLog $audit) {}

    public static function uifCeilingCents(): int
    {
        return (int) config('wurk.payroll.uif_ceiling_cents', 1771200);
    }

    /** @return array<string, array{kind: string, amount_cents: int, paye_cents: int, uif: bool, started_on: string|null}> by member id */
    public function settings(): array
    {
        return $this->db()->table('pay_settings')->where('tenant_id', $this->context->id())->get()
            ->mapWithKeys(fn ($r) => [(string) $r->member_id => ['kind' => (string) $r->kind, 'amount_cents' => (int) $r->amount_cents, 'paye_cents' => (int) $r->paye_cents,
                'uif' => (bool) $r->uif, 'started_on' => $r->started_on === null ? null : substr((string) $r->started_on, 0, 10)]])->all();
    }

    /** @param array{kind: string, amount_cents: int, paye_cents: int, uif: bool, started_on: string|null} $s */
    public function save(string $memberId, array $s, string $by): void
    {
        $this->db()->table('pay_settings')->updateOrInsert(['tenant_id' => $this->context->id(), 'member_id' => $memberId], [...$s, 'uif' => (int) $s['uif'], 'updated_at' => now(), 'created_at' => now()]);
        $this->audit->record('shifts.pay_settings', 'member', $memberId, ['kind' => $s['kind'], 'by' => $by]);
    }

    /**
     * Everyone's payslip for the month.
     *
     * @return list<array{member_id: string, name: string, kind: string, hours: float, basic_cents: int, commission_cents: int, tips_cents: int, gross_cents: int, uif_cents: int, uif_employer_cents: int, paye_cents: int, paye_capped: bool, net_cents: int, leave_days: float}>
     */
    public function month(CarbonImmutable $start): array
    {
        $settings = $this->settings();
        $out = [];
        foreach ($this->earnings->month($start)['rows'] as $row) {
            $s = $settings[$row['member_id']] ?? null;
            if ($s === null) {
                continue; // not paid through WURK
            }
            $basic = $s['kind'] === 'hourly' ? (int) round($row['hours'] * $s['amount_cents']) : $s['amount_cents'];
            $gross = $basic + $row['commission_cents'] + $row['tips_cents'];
            $uif = $s['uif'] ? intdiv(min($gross, self::uifCeilingCents()) * self::UIF_BP + 5000, 10000) : 0;
            // Sprint 112: tax is taken from pay, never more than there is — a payslip never shows less than nothing (T-09).
            $paye = min($s['paye_cents'], max(0, $gross - $uif));
            $out[] = ['member_id' => $row['member_id'], 'name' => $row['name'], 'kind' => $s['kind'], 'hours' => $row['hours'], 'basic_cents' => $basic,
                'commission_cents' => $row['commission_cents'], 'tips_cents' => $row['tips_cents'], 'gross_cents' => $gross, 'uif_cents' => $uif, 'uif_employer_cents' => $uif,
                'paye_cents' => $paye, 'paye_capped' => $paye < $s['paye_cents'], 'net_cents' => $gross - $uif - $paye, 'leave_days' => $this->leaveBalance($row['member_id'], $start->endOfMonth())];
        }

        return $out;
    }

    /** Annual leave left (BCEA s20(2)(b)): 1 day for every 17 days worked (days clocked in), less approved leave days taken. */
    public function leaveBalance(string $memberId, CarbonImmutable $asOf): float
    {
        $worked = $this->db()->table('clock_entries')->where('tenant_id', $this->context->id())->where('member_id', $memberId)->whereNotNull('out_at')
            ->where('in_at', '<=', $asOf)->get(['in_at'])->map(fn ($e) => substr((string) $e->in_at, 0, 10))->unique()->count();
        $taken = 0;
        foreach ($this->db()->table('shift_requests')->where('tenant_id', $this->context->id())->where('member_id', $memberId)->where('kind', 'leave')->where('status', 'approved')
            ->whereNotNull('from')->get(['from', 'until']) as $l) {
            $from = CarbonImmutable::parse((string) $l->from);
            $until = CarbonImmutable::parse((string) ($l->until ?? $l->from));
            for ($d = $from; $d->lessThanOrEqualTo($until) && $d->lessThanOrEqualTo($asOf); $d = $d->addDay()) {
                $taken += $d->isWeekend() ? 0 : 1; // working days
            }
        }

        return round($worked / 17 - $taken, 1);
    }

    private function db(): Connection
    {
        return DB::connection($this->context->connectionName());
    }
}
