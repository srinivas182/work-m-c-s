<?php

declare(strict_types=1);

namespace Wurk\Security\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Security\Contracts\TrustFlags;
use Wurk\Security\Events\TrustFlagResolved;
use Wurk\Security\Support\TrustFlagStore;
use Wurk\Tenancy\Contracts\TenantDirectory;

/** Admin → Trust and safety (Sprint 130): reports, stopped pages and campaigns waiting for a check, across every business. */
final class TrustController
{
    public function index(TenantDirectory $tenants): Response
    {
        Gate::authorize('security.manage');
        $rows = DB::table('trust_flags')->orderByRaw("case when status = 'open' then 0 else 1 end")->orderByDesc('created_at')->limit(200)->get();
        $names = [];

        return Inertia::render('Security::Trust', [
            'flags' => $rows->map(function (\stdClass $r) use ($tenants, &$names): array {
                $tid = is_string($r->tenant_id) ? $r->tenant_id : null;
                if ($tid !== null && ! array_key_exists($tid, $names)) {
                    $names[$tid] = $tenants->find($tid)?->displayName();
                }

                return ['id' => (string) $r->id, 'kind' => (string) $r->kind, 'label' => TrustFlagStore::LABELS[$r->kind] ?? (string) $r->kind,
                    'summary' => (string) $r->summary, 'site' => $r->site, 'contact' => $r->contact, 'status' => (string) $r->status,
                    'business' => $tid === null ? null : ['id' => $tid, 'name' => $names[$tid] ?? null],
                    'details' => (array) json_decode((string) ($r->details ?? '[]'), true),
                    'created_at' => (string) $r->created_at, 'reviewed_at' => $r->reviewed_at];
            })->all(),
            'open' => $rows->where('status', 'open')->count(),
        ]);
    }

    public function resolve(Request $request, string $flag, AuditLog $audit): RedirectResponse
    {
        Gate::authorize('security.manage');
        $decision = (string) $request->validate(['decision' => ['required', 'in:approved,rejected,dismissed']])['decision'];
        $row = DB::table('trust_flags')->where('id', $flag)->first() ?? abort(404);
        if ($row->status !== 'open') {
            return back()->with('status', 'Someone has already dealt with this one.');
        }
        if ($decision === 'approved' && $row->kind !== TrustFlags::CAMPAIGN_REVIEW) {
            $decision = 'dismissed'; // only a campaign has something to let through
        }
        $by = (string) $request->user()?->getAuthIdentifier();
        $done = DB::table('trust_flags')->where('id', $flag)->where('status', 'open')->update(['status' => $decision, 'reviewed_by' => $by, 'reviewed_at' => now(), 'updated_at' => now()]);
        if ($done === 0) {
            return back()->with('status', 'Someone has already dealt with this one.');
        }
        $audit->record('security.trust_flag_'.$decision, 'trust_flag', $flag, ['kind' => $row->kind, 'tenant' => $row->tenant_id]);
        event(new TrustFlagResolved($flag, (string) $row->kind, $row->tenant_id, $row->subject_id, $decision === 'approved', $by));

        return back()->with('status', match ($decision) {
            'approved' => 'Approved — the campaign is sending now.',
            'rejected' => $row->kind === TrustFlags::CAMPAIGN_REVIEW ? 'Rejected — the campaign is back in the business’s drafts and won’t send.' : 'Marked as dealt with.',
            default => 'Marked as dealt with.',
        });
    }
}
