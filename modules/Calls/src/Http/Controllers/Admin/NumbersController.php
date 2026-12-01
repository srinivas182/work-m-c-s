<?php

declare(strict_types=1);

namespace Wurk\Calls\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Calls\Models\CallNumber;
use Wurk\Tenancy\Contracts\TenantDirectory;

/** Admin → Call numbers (Sprint 35): WURK's numbers from the voice provider, and which business each answers for. */
final readonly class NumbersController
{
    public function __construct(private TenantDirectory $tenants, private AuditLog $audit) {}

    public function index(): Response
    {
        return Inertia::render('Calls::Admin/Numbers', ['numbers' => CallNumber::query()->orderBy('number')->get()->map(fn (CallNumber $n) => [
            'number' => $n->number, 'business' => $n->tenant_id === null ? null : $this->tenants->find($n->tenant_id)?->handle(),
        ])->all()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $request->validate(['number' => ['required', 'regex:/^\+27\d{9}$/', 'unique:call_numbers,number'], 'business' => ['nullable', 'string', 'max:63']],
            ['number.regex' => 'Enter the number as +27 and 9 digits.']);
        CallNumber::query()->create(['number' => $d['number']]);
        if (($d['business'] ?? '') !== '') {
            $this->assignTo($d['number'], (string) $d['business']);
        }

        return back()->with('status', 'Number added.');
    }

    public function assign(Request $request, string $number): RedirectResponse
    {
        $handle = (string) $request->validate(['business' => ['nullable', 'string', 'max:63']])['business'];
        $handle === '' ? CallNumber::query()->whereKey($number)->update(['tenant_id' => null, 'assigned_at' => null]) : $this->assignTo($number, $handle);
        $this->audit->record('calls.number_assigned', 'call_number', $number, ['business' => $handle ?: null], ['platform' => true]);

        return back()->with('status', $handle === '' ? 'Number freed.' : 'Assigned.');
    }

    private function assignTo(string $number, string $handle): void
    {
        $tenant = $this->tenants->findByHandle($handle) ?? throw ValidationException::withMessages(['business' => 'No business has that address.']);
        CallNumber::query()->where('tenant_id', $tenant->tenantId())->update(['tenant_id' => null, 'assigned_at' => null]);
        CallNumber::query()->whereKey($number)->update(['tenant_id' => $tenant->tenantId(), 'assigned_at' => now()]);
    }
}
