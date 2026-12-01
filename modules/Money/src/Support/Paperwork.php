<?php

declare(strict_types=1);

namespace Wurk\Money\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Wurk\Money\Models\Expense;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Paperwork done for them (Sprint 37): the business's SARS, CIPC, B-BBEE and POPIA deadlines from what it tells us,
 * with reminders; and tax-ready summaries for a VAT period or a provisional-tax half-year, from its own takings and
 * expenses. Figures for the owner and their accountant — WURK doesn't file anything or calculate income tax.
 */
final readonly class Paperwork
{
    /** VAT in South Africa: 15% (the rate since 1 April 2018). */
    public const VAT_BP = 1500;

    public const LINKS = ['sars' => 'https://www.sarsefiling.co.za', 'cipc' => 'https://www.cipc.co.za', 'bbbee' => 'https://www.thedtic.gov.za',
        'popia' => 'https://inforegulator.org.za', 'ufiling' => 'https://www.ufiling.co.za'];

    public function __construct(private TenantContext $context, private MoneyBook $book) {}

    /** @return array{vat_registered: bool, vat_cycle: string, employees: bool, turnover_tax: bool, company: bool, registered_on: string|null, bbbee_signed_on: string|null, popia_registered: bool} */
    public function profile(): array
    {
        $p = DB::connection($this->context->connectionName())->table('money_tax_profiles')->where('tenant_id', $this->context->id())->first();

        return ['vat_registered' => (bool) ($p->vat_registered ?? false), 'vat_cycle' => (string) ($p->vat_cycle ?? 'even'), 'employees' => (bool) ($p->employees ?? false),
            'turnover_tax' => (bool) ($p->turnover_tax ?? false), 'company' => (bool) ($p->company ?? false), 'registered_on' => $p->registered_on ?? null,
            'bbbee_signed_on' => $p->bbbee_signed_on ?? null, 'popia_registered' => (bool) ($p->popia_registered ?? false)];
    }

    /** @param array<string, mixed> $p */
    public function saveProfile(array $p): void
    {
        DB::connection($this->context->connectionName())->table('money_tax_profiles')->updateOrInsert(['tenant_id' => $this->context->id()], [...$p, 'updated_at' => now(), 'created_at' => now()]);
    }

    /**
     * What's due in the next $months months, earliest first.
     *
     * @return list<array{key: string, title: string, due_on: string, what: string, link: string, done: bool}>
     */
    public function deadlines(int $months = 12, ?CarbonImmutable $today = null): array
    {
        $p = $this->profile();
        $today ??= CarbonImmutable::now($this->context->current()->timezone())->startOfDay();
        $until = $today->addMonths($months);
        $out = [];
        $add = function (string $key, string $title, CarbonImmutable $due, string $what, string $link) use (&$out, $today, $until): void {
            if ($due->greaterThanOrEqualTo($today) && $due->lessThanOrEqualTo($until)) {
                $out[] = ['key' => $key, 'title' => $title, 'due_on' => $due->toDateString(), 'what' => $what, 'link' => $link, 'done' => false];
            }
        };
        for ($m = 0; $m <= $months; $m++) {
            $month = $today->startOfMonth()->addMonths($m);
            if ($p['employees']) {
                // EMP201 (PAYE, UIF, SDL) by the 7th, or the last business day before it.
                $add('emp201', 'EMP201: PAYE and UIF for '.$month->subMonth()->format('F'), self::businessDayOnOrBefore($month->setDay(7)),
                    'Pay what you deducted from staff last month (PAYE and UIF) and declare it on eFiling; UIF also on uFiling.', self::LINKS['sars']);
            }
            if ($p['vat_registered']) {
                $ends = $month->subMonth(); // the period that ended last month
                $due = match ($p['vat_cycle']) {
                    'monthly' => true,
                    'odd' => $ends->month % 2 === 1,
                    default => $ends->month % 2 === 0,
                };
                if ($due) {
                    $add('vat201', 'VAT201 for the period ending '.$ends->format('F Y'), self::businessDayOnOrBefore($month->endOfMonth()->startOfDay()),
                        'Submit and pay on eFiling by the last business day (WURK’s VAT summary below has the figures).', self::LINKS['sars']);
                }
            }
        }
        // Provisional tax: end of August and end of February (most small businesses' year ends in February).
        foreach ([$today->year, $today->year + 1] as $y) {
            $add('irp6_1', 'Provisional tax, first payment (IRP6)', self::businessDayOnOrBefore($today->setDate($y, 8, 31)->startOfDay()),
                'An estimate of this tax year’s profit, and half the tax on it. WURK’s half-year summary shows your profit so far.', self::LINKS['sars']);
            $add('irp6_2', 'Provisional tax, second payment (IRP6)', self::businessDayOnOrBefore($today->setDate($y, 2, 1)->endOfMonth()->startOfDay()),
                'Your estimate for the whole tax year, and the rest of the tax.', self::LINKS['sars']);
        }
        if ($p['company'] && $p['registered_on'] !== null) {
            $anniversary = CarbonImmutable::parse($p['registered_on'], $today->timezone)->setYear($today->year);
            foreach ([$anniversary, $anniversary->addYear()] as $a) {
                $add('cipc', 'CIPC annual return', self::addBusinessDays($a, 30), 'File your company’s annual return on the CIPC website, within 30 business days of its registration anniversary.', self::LINKS['cipc']);
            }
        }
        if ($p['bbbee_signed_on'] !== null) {
            $add('bbbee', 'B-BBEE affidavit renewal', CarbonImmutable::parse($p['bbbee_signed_on'], $today->timezone)->addYear(),
                'Your B-BBEE sworn affidavit is valid for 12 months: sign a new one so customers and tenders accept it.', self::LINKS['bbbee']);
        }
        if (! $p['popia_registered']) {
            $add('popia', 'Register your Information Officer (POPIA)', $today->addDays(14), 'Every business that keeps customers’ details must register its Information Officer with the Information Regulator (free, online). Mark it done once you have.', self::LINKS['popia']);
        }
        usort($out, fn ($a, $b) => strcmp($a['due_on'], $b['due_on']));
        $done = DB::connection($this->context->connectionName())->table('money_deadlines')->where('tenant_id', $this->context->id())->whereNotNull('done_at')
            ->get(['key', 'due_on'])->map(fn ($r) => $r->key.'@'.substr((string) $r->due_on, 0, 10))->flip()->all();

        return array_values(array_map(fn ($d) => [...$d, 'done' => isset($done[$d['key'].'@'.$d['due_on']])], $out));
    }

    public function markDone(string $key, string $dueOn, ?string $by): void
    {
        DB::connection($this->context->connectionName())->table('money_deadlines')->updateOrInsert(['tenant_id' => $this->context->id(), 'key' => $key, 'due_on' => $dueOn],
            ['done_by' => $by, 'done_at' => now()]);
        if ($key === 'popia') {
            $this->saveProfile(['popia_registered' => true]);
        }
    }

    /**
     * Deadlines to remind about today: 7 days before and the day before, once each.
     *
     * @return list<array{key: string, title: string, due_on: string, what: string, link: string, done: bool}>
     */
    public function dueForReminder(): array
    {
        $today = CarbonImmutable::now($this->context->current()->timezone())->startOfDay();
        $db = DB::connection($this->context->connectionName())->table('money_deadlines')->where('tenant_id', $this->context->id());
        $out = [];
        foreach ($this->deadlines(1, $today) as $d) {
            $days = (int) $today->diffInDays(CarbonImmutable::parse($d['due_on'], $today->timezone), false);
            if ($d['done'] || ! in_array($days, [7, 1], true)) {
                continue;
            }
            $row = (clone $db)->where('key', $d['key'])->where('due_on', $d['due_on'])->first();
            if ($row !== null && $row->reminded_at !== null && CarbonImmutable::parse((string) $row->reminded_at)->isSameDay($today)) {
                continue;
            }
            DB::connection($this->context->connectionName())->table('money_deadlines')->updateOrInsert(['tenant_id' => $this->context->id(), 'key' => $d['key'], 'due_on' => $d['due_on']], ['reminded_at' => now()]);
            $out[] = $d;
        }

        return $out;
    }

    /**
     * Figures for a period: takings, VAT on them (when VAT-registered: prices include VAT), expenses by category and the
     * VAT on slips that showed it, and the difference.
     *
     * @return array{from: string, to: string, took: int, output_vat: int, spent: int, input_vat: int, vat_payable: int, made: int, by_category: array<string, int>, slips_without_vat: int}
     */
    public function summary(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $p = $this->profile();
        $profit = $this->book->profit($from, $to);
        $tz = $this->context->current()->timezone();
        $expenses = Expense::query()->where('spent_on', '>=', $from->setTimezone($tz)->toDateString())->where('spent_on', '<', $to->setTimezone($tz)->toDateString());
        $inputVat = $p['vat_registered'] ? (int) (clone $expenses)->sum('vat_cents') : 0;
        $outputVat = $p['vat_registered'] ? intdiv($profit['took'] * self::VAT_BP + intdiv(10000 + self::VAT_BP, 2), 10000 + self::VAT_BP) : 0; // the VAT inside VAT-inclusive takings

        return ['from' => $from->toDateString(), 'to' => $to->subDay()->toDateString(), 'took' => $profit['took'], 'output_vat' => $outputVat, 'spent' => $profit['spent'],
            'input_vat' => $inputVat, 'vat_payable' => $outputVat - $inputVat, 'made' => $profit['made'], 'by_category' => $profit['by_category'],
            'slips_without_vat' => $p['vat_registered'] ? (clone $expenses)->whereNull('vat_cents')->count() : 0];
    }

    /**
     * The VAT period that ended most recently (two months, or one), and the provisional-tax half-year so far.
     *
     * @return array{vat: array{0: CarbonImmutable, 1: CarbonImmutable}|null, half: array{0: CarbonImmutable, 1: CarbonImmutable}}
     */
    public function periods(): array
    {
        $p = $this->profile();
        $now = CarbonImmutable::now($this->context->current()->timezone());
        $vat = null;
        if ($p['vat_registered']) {
            $end = $now->startOfMonth();
            if ($p['vat_cycle'] !== 'monthly') {
                while ((($end->subMonth()->month % 2 === 0) ? 'even' : 'odd') !== $p['vat_cycle']) {
                    $end = $end->subMonth();
                }
            }
            $vat = [$end->subMonths($p['vat_cycle'] === 'monthly' ? 1 : 2), $end];
        }
        // Tax year March–February: first half March–August, second September–February.
        $start = $now->month >= 3 && $now->month <= 8 ? $now->setDate($now->year, 3, 1)->startOfDay()
            : ($now->month >= 9 ? $now->setDate($now->year, 9, 1)->startOfDay() : $now->setDate($now->year - 1, 9, 1)->startOfDay());

        return ['vat' => $vat, 'half' => [$start, $now->addDay()->startOfDay()]];
    }

    public static function businessDayOnOrBefore(CarbonImmutable $d): CarbonImmutable
    {
        while ($d->isWeekend()) {
            $d = $d->subDay();
        }

        return $d;
    }

    public static function addBusinessDays(CarbonImmutable $d, int $days): CarbonImmutable
    {
        while ($days > 0) {
            $d = $d->addDay();
            if (! $d->isWeekend()) {
                $days--;
            }
        }

        return $d;
    }
}
