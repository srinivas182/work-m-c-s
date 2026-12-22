<?php

declare(strict_types=1);

namespace Wurk\Plans\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Plans\Actions\Subscriptions;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Plans\Models\EntitlementOverride;
use Wurk\Plans\Models\Package;
use Wurk\Plans\Models\TenantSubscription;
use Wurk\Plans\Support\ModuleCatalogue;
use Wurk\Plans\Support\PlatformModules;
use Wurk\Tenancy\Contracts\TenantDirectory;

/** A business's package and module overrides (WURK staff). */
final class BusinessPlanController
{
    public function __construct(private readonly Subscriptions $subscriptions, private readonly TenantDirectory $directory) {}

    public function show(string $tenant, Entitlements $entitlements, ModuleCatalogue $catalogue): Response
    {
        Gate::authorize('packages.view');
        $business = $this->directory->find($tenant) ?? abort(404);
        $subscription = TenantSubscription::query()->with(['package', 'version'])->find($tenant);
        $off = app(PlatformModules::class)->off();

        return Inertia::render('Plans::Admin/BusinessPlan', [
            'business' => ['id' => $business->tenantId(), 'name' => $business->displayName()],
            'subscription' => $subscription === null ? null : [
                'package' => $subscription->package?->name, 'package_id' => $subscription->package_id,
                'version' => $subscription->version?->version, 'status' => $subscription->status,
                'trial_ends_at' => $subscription->trial_ends_at?->toIso8601String(),
                'trial_days' => (int) ($subscription->version?->trial_days ?: 14),
                'latest' => $subscription->package?->current_version_id === $subscription->package_version_id,
                // 122.7: what the current version has that this business's version doesn't.
                'missing' => array_values(array_diff((array) ($subscription->package?->currentVersion?->modules ?? []), (array) ($subscription->version?->modules ?? []))),
            ],
            'packages' => Package::query()->where('status', 'active')->orderBy('display_order')->get(['id', 'name'])->toArray(),
            'modules' => array_map(fn (array $m, string $key) => [
                'key' => $key, 'name' => $m['name'], 'installed' => $m['installed'],
                'enabled' => $entitlements->entitled($tenant, $key),
                // 122.5: why a module is off, so HQ knows where to switch it on.
                'why_off' => $entitlements->entitled($tenant, $key) ? null : (in_array($key, $off, true) ? 'everyone' : 'package'),
                'override' => EntitlementOverride::query()->where('tenant_id', $tenant)->where('module_key', $key)->first()?->only(['granted', 'reason']),
            ], $catalogue->all(), array_keys($catalogue->all())),
            'canManage' => Gate::allows('packages.manage'),
        ]);
    }

    public function assign(Request $request, string $tenant): RedirectResponse
    {
        Gate::authorize('packages.manage');
        abort_if($this->directory->find($tenant) === null, 404);
        $data = $request->validate(['package_id' => ['required', 'string', 'exists:packages,id']]);
        $this->subscriptions->assign($tenant, Package::query()->whereKey((string) $data['package_id'])->firstOrFail());

        return back()->with('status', 'Package changed.');
    }

    public function override(Request $request, string $tenant): RedirectResponse
    {
        Gate::authorize('packages.manage');
        abort_if($this->directory->find($tenant) === null, 404);
        $data = $request->validate([
            'module' => ['required', 'string'],
            'state' => ['required', 'in:grant,revoke,package'],
            'reason' => ['required_unless:state,package', 'nullable', 'string', 'min:5', 'max:500'],
        ]);
        $granted = ['grant' => true, 'revoke' => false, 'package' => null][$data['state']];
        $this->subscriptions->override($tenant, $data['module'], $granted, (string) ($data['reason'] ?? ''), (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', 'Module access updated.');
    }

    /** 122.7: this business onto its package's current version. */
    public function moveToLatest(string $tenant): RedirectResponse
    {
        Gate::authorize('packages.manage');
        abort_if($this->directory->find($tenant) === null, 404);

        return back()->with('status', $this->subscriptions->moveToLatest($tenant) ? 'Moved to the current version of its package.' : 'Already on the current version.');
    }

    /**
     * 122.5: give an unpaid business a free trial (or more days on its trial) — for a tester, a demo, or an owner whose
     * free trial was used by an earlier business. Recorded in the audit log.
     */
    public function giveTrial(Request $request, string $tenant, AuditLog $audit): RedirectResponse
    {
        Gate::authorize('packages.manage');
        abort_if($this->directory->find($tenant) === null, 404);
        $data = $request->validate(['days' => ['required', 'integer', 'between:1,90']]);
        $subscription = TenantSubscription::query()->findOrFail($tenant);
        abort_unless(in_array($subscription->status, ['pending_payment', 'trial'], true), 422, 'Only an unpaid business or one on a trial can be given trial days.');
        $from = $subscription->status === 'trial' && $subscription->trial_ends_at?->isFuture() ? $subscription->trial_ends_at : now();
        $subscription->update(['status' => 'trial', 'trial_ends_at' => $from->copy()->addDays((int) $data['days'])]);
        app(Entitlements::class)->flush();
        $audit->record('subscription.trial_given', 'tenant', $tenant, ['tenant_id' => $tenant, 'days' => (int) $data['days'], 'by' => (string) $request->user()?->getAuthIdentifier()], ['platform' => true]);

        return back()->with('status', 'Free trial given. The business can use everything in its package until '.$subscription->trial_ends_at?->format('j M Y').'.');
    }
}
