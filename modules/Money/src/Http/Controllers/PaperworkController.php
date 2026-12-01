<?php

declare(strict_types=1);

namespace Wurk\Money\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Wurk\Money\Models\Expense;
use Wurk\Money\Support\MoneyBook;
use Wurk\Money\Support\Paperwork;
use Wurk\Tenancy\Contracts\TenantContext;

/** Money → Tax and deadlines (Sprint 37): what's due when, and the figures for VAT and provisional tax. */
final readonly class PaperworkController
{
    public function __construct(private Paperwork $paperwork, private TenantContext $context) {}

    public function show(): Response
    {
        $periods = $this->paperwork->periods();

        return Inertia::render('Money::Paperwork', [
            'profile' => $this->paperwork->profile(),
            'deadlines' => $this->paperwork->deadlines(),
            'vat' => $periods['vat'] === null ? null : $this->paperwork->summary(...$periods['vat']),
            'half' => $this->paperwork->summary(...$periods['half']),
            'categories' => MoneyBook::CATEGORIES,
        ]);
    }

    public function saveProfile(Request $request): RedirectResponse
    {
        $d = $request->validate(['vat_registered' => ['required', 'boolean'], 'vat_cycle' => ['required', 'in:even,odd,monthly'], 'employees' => ['required', 'boolean'],
            'turnover_tax' => ['required', 'boolean'], 'company' => ['required', 'boolean'], 'registered_on' => ['nullable', 'date', 'before_or_equal:today'],
            'bbbee_signed_on' => ['nullable', 'date', 'before_or_equal:today'], 'popia_registered' => ['required', 'boolean']]);
        $this->paperwork->saveProfile(array_map(fn ($v) => is_bool($v) ? (int) $v : $v, $d));

        return back()->with('status', 'Saved. Your deadlines are updated.');
    }

    public function done(Request $request): RedirectResponse
    {
        $d = $request->validate(['key' => ['required', 'string', 'max:40'], 'due_on' => ['required', 'date_format:Y-m-d']]);
        $this->paperwork->markDone($d['key'], $d['due_on'], (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', 'Marked as done.');
    }

    /** The period's figures and every expense in it, for the accountant (CSV). */
    public function export(Request $request): StreamedResponse
    {
        $d = $request->validate(['from' => ['required', 'date_format:Y-m-d'], 'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from']]);
        $tz = $this->context->current()->timezone();
        $from = CarbonImmutable::parse($d['from'], $tz);
        $to = CarbonImmutable::parse($d['to'], $tz)->addDay();
        $s = $this->paperwork->summary($from, $to);
        // Read now, inside the business's context: the download is written after the request has left it.
        $expenses = Expense::query()->where('spent_on', '>=', $from->toDateString())->where('spent_on', '<', $to->setTimezone($tz)->toDateString())->orderBy('spent_on')->get()
            ->map(fn ($e) => [$e->spent_on->toDateString(), MoneyBook::CATEGORIES[$e->category] ?? $e->category, $e->amount_cents, $e->vat_cents, (string) $e->note])->all();

        return response()->streamDownload(function () use ($s, $expenses): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            $r = fn (int $c) => number_format($c / 100, 2, '.', '');
            foreach ([['Period', $s['from'].' to '.$s['to']], ['Takings (incl. VAT)', $r($s['took'])], ['VAT in takings', $r($s['output_vat'])],
                ['Expenses', $r($s['spent'])], ['VAT on slips', $r($s['input_vat'])], ['VAT to pay', $r($s['vat_payable'])], ['Profit', $r($s['made'])], []] as $row) {
                fputcsv($out, $row, escape: '');
            }
            fputcsv($out, ['Date', 'Category', 'Amount', 'VAT', 'Note'], escape: '');
            foreach ($expenses as [$on, $category, $cents, $vat, $note]) {
                fputcsv($out, [$on, $category, $r($cents), $vat === null ? '' : $r($vat), $note], escape: '');
            }
            fclose($out);
        }, 'tax-'.$s['from'].'-to-'.$s['to'].'.csv', ['Content-Type' => 'text/csv']);
    }
}
