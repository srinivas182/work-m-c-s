<?php

declare(strict_types=1);

namespace Wurk\Growth\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Growth\Models\FundingPartner;
use Wurk\Growth\Models\FundingRequest;
use Wurk\Growth\Support\Funding;
use Wurk\Tenancy\Contracts\TenantDirectory;

/** Admin → Funding (Sprint 39): partners, their terms and WURK's fee; requests and what the lenders reported. */
final readonly class FundingAdminController
{
    public function index(TenantDirectory $tenants): Response
    {
        $requests = FundingRequest::query()->with('partner:id,name')->latest()->limit(200)->get();

        return Inertia::render('Growth::Admin/Funding', [
            'kinds' => FundingPartner::KINDS,
            'partners' => FundingPartner::query()->orderBy('name')->get()->map(fn (FundingPartner $p) => $p->only(['id', 'name', 'kind', 'blurb', 'ncr_number', 'min_months',
                'min_monthly_cents', 'max_amount_cents', 'fee_bp', 'email', 'website', 'active']))->all(),
            'requests' => $requests->map(fn (FundingRequest $r) => ['id' => $r->id, 'business' => $tenants->find($r->tenant_id)?->displayName() ?? '—', 'partner' => $r->partner->name ?? '',
                'amount_cents' => $r->amount_cents, 'purpose' => $r->purpose, 'status' => $r->status, 'funded_cents' => $r->funded_cents, 'fee_cents' => $r->fee_cents,
                'note' => $r->note, 'date' => $r->created_at->toDateString()])->all(),
            'fees' => ['earned_cents' => (int) FundingRequest::query()->where('status', 'funded')->sum('fee_cents'), 'funded_cents' => (int) FundingRequest::query()->where('status', 'funded')->sum('funded_cents')],
        ]);
    }

    public function savePartner(Request $request, AuditLog $audit, ?string $partner = null): RedirectResponse
    {
        $d = $request->validate(['name' => ['required', 'string', 'max:120'], 'kind' => ['required', Rule::in(array_keys(FundingPartner::KINDS))], 'blurb' => ['required', 'string', 'max:500'],
            'ncr_number' => ['nullable', 'string', 'max:40'], 'min_months' => ['required', 'integer', 'min:0', 'max:120'], 'min_monthly' => ['required', 'integer', 'min:0', 'max:100000000'],
            'max_amount' => ['nullable', 'integer', 'min:1', 'max:100000000'], 'fee_pct' => ['required', 'numeric', 'min:0', 'max:20'], 'email' => ['required', 'email', 'max:190'],
            'website' => ['nullable', 'url:https', 'max:255'], 'active' => ['required', 'boolean']]);
        $row = ['name' => strip_tags($d['name']), 'kind' => $d['kind'], 'blurb' => strip_tags($d['blurb']), 'ncr_number' => $d['ncr_number'] ?? null, 'min_months' => (int) $d['min_months'],
            'min_monthly_cents' => (int) $d['min_monthly'] * 100, 'max_amount_cents' => isset($d['max_amount']) ? (int) $d['max_amount'] * 100 : null,
            'fee_bp' => (int) round((float) $d['fee_pct'] * 100), 'email' => $d['email'], 'website' => $d['website'] ?? null, 'active' => (bool) $d['active']];
        $saved = $partner === null ? FundingPartner::query()->create($row) : tap(FundingPartner::query()->findOrFail($partner))->update($row);
        $audit->record('growth.partner_saved', 'funding_partner', $saved->id, ['by' => $request->user()?->getAuthIdentifier()]);

        return back()->with('status', 'Partner saved.');
    }

    public function updateRequest(Request $request, string $fundingRequest): RedirectResponse
    {
        $d = $request->validate(['status' => ['required', Rule::in(['contacted', 'approved', 'funded', 'declined'])], 'funded' => ['nullable', 'required_if:status,funded', 'integer', 'min:1', 'max:100000000'],
            'note' => ['nullable', 'string', 'max:500']]);
        $r = FundingRequest::query()->findOrFail($fundingRequest);
        if ($r->status === 'withdrawn') {
            return back()->with('warning', 'The business withdrew this request.');
        }
        Funding::update($r, $d['status'], isset($d['funded']) ? (int) $d['funded'] * 100 : null, isset($d['note']) ? strip_tags($d['note']) : null, (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', 'Updated. The business has been told.');
    }
}
