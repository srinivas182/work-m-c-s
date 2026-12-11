<?php

declare(strict_types=1);

namespace Wurk\Shifts\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Access\Contracts\TeamDirectory;
use Wurk\Shifts\Support\Earnings;
use Wurk\Shifts\Support\Payslips;
use Wurk\Tenancy\Contracts\TenantContext;

/** Team → Payslips (Sprint 37): pay, UIF, PAYE and leave for each person, a month at a time; printable payslips. */
final readonly class PayslipsController
{
    public function __construct(private Payslips $payslips, private Earnings $earnings, private TenantContext $context) {}

    public function show(Request $request, TeamDirectory $team): Response
    {
        $start = $this->earnings->monthStart($request->query('month'));

        return Inertia::render('Shifts::Payslips', [
            'month' => ['value' => $start->format('Y-m'), 'label' => $start->format('F Y'), 'previous' => $start->subMonth()->format('Y-m'), 'next' => $start->addMonth()->format('Y-m')],
            'business' => $this->context->current()->displayName(),
            'payslips' => $this->payslips->month($start),
            'settings' => $this->payslips->settings(),
            'members' => array_values(array_map(fn (array $m) => ['id' => $m['id'], 'name' => $m['name'], 'role' => $m['role']], array_filter($team->roster(), fn (array $m) => $m['active']))),
            'uifCeilingCents' => Payslips::uifCeilingCents(),
        ]);
    }

    public function save(Request $request, TeamDirectory $team, string $member): RedirectResponse
    {
        abort_unless(in_array($member, array_column($team->roster(), 'id'), true), 404);
        $d = $request->validate(['kind' => ['required', 'in:monthly,hourly'], 'amount' => ['required', 'numeric', 'min:0', 'max:1000000'], 'paye' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'uif' => ['required', 'boolean'], 'started_on' => ['nullable', 'date']]);
        if ($d['kind'] === 'monthly' && (float) $d['paye'] >= (float) $d['amount'] && (float) $d['paye'] > 0) { // Sprint 112 (T-09)
            throw ValidationException::withMessages(['paye' => 'PAYE must be less than the monthly pay — check SARS’s tables for this salary.']);
        }
        $this->payslips->save($member, ['kind' => $d['kind'], 'amount_cents' => (int) round((float) $d['amount'] * 100), 'paye_cents' => (int) round((float) $d['paye'] * 100),
            'uif' => (bool) $d['uif'], 'started_on' => $d['started_on'] ?? null], (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', 'Saved.');
    }
}
