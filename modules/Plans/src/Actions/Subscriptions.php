<?php

declare(strict_types=1);

namespace Wurk\Plans\Actions;

use Illuminate\Validation\ValidationException;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Plans\Events\SubscriptionChanged;
use Wurk\Plans\Models\EntitlementOverride;
use Wurk\Plans\Models\Package;
use Wurk\Plans\Models\TenantSubscription;
use Wurk\Plans\Support\ModuleCatalogue;

/** Which package a business is on, and per-business module overrides. Billing arrives in Sprint 3. */
final readonly class Subscriptions
{
    public function __construct(private Entitlements $entitlements, private AuditLog $audit, private ModuleCatalogue $catalogue) {}

    public function assign(string $tenantId, Package $package): TenantSubscription
    {
        $version = $package->currentVersion;
        if ($version === null || $package->status !== 'active') {
            throw ValidationException::withMessages(['package' => 'That package is not available.']);
        }

        $before = TenantSubscription::query()->find($tenantId);
        $keep = $before !== null && in_array($before->status, ['pending_payment', 'trial'], true);
        $subscription = TenantSubscription::query()->updateOrCreate(['tenant_id' => $tenantId], [
            'package_id' => $package->id,
            'package_version_id' => $version->id,
            // 122.7: changing an unpaid or trial business's package keeps it unpaid or on its trial (never "paid" for free).
            'status' => $keep ? $before->status : ($version->trial_days > 0 && $before === null ? 'trial' : 'active'),
            'started_at' => now(),
            'trial_ends_at' => $keep ? $before->trial_ends_at : ($version->trial_days > 0 && $before === null ? now()->addDays($version->trial_days) : null),
        ]);

        $this->entitlements->flush();
        event(new SubscriptionChanged($tenantId, $package->key, $before === null, $version->monthly_credits));
        $this->audit->record('subscription.changed', 'tenant', $tenantId, [
            'from' => $before?->package_version_id, 'package' => $package->key, 'version' => $version->version,
        ], ['platform' => true]);

        return $subscription;
    }

    /**
     * 122.7: move a business to its package's current version (modules, limits; the price from its next payment) —
     * keeping whether it's on a trial, unpaid or paid.
     */
    public function moveToLatest(string $tenantId): bool
    {
        $sub = TenantSubscription::query()->with('package')->find($tenantId);
        $latest = $sub?->package?->current_version_id;
        if ($sub === null || $latest === null || $sub->package_version_id === $latest) {
            return false;
        }
        $from = $sub->package_version_id;
        $sub->update(['package_version_id' => $latest]);
        $this->entitlements->flush();
        $this->audit->record('subscription.moved_to_latest', 'tenant', $tenantId, ['from' => $from, 'to' => $latest], ['platform' => true]);

        return true;
    }

    public function override(string $tenantId, string $moduleKey, ?bool $granted, string $reason, ?string $by): void
    {
        if (! in_array($moduleKey, $this->catalogue->keys(), true)) {
            throw ValidationException::withMessages(['module' => 'Unknown module.']);
        }

        if ($granted === null) {
            EntitlementOverride::query()->where('tenant_id', $tenantId)->where('module_key', $moduleKey)->delete();
        } else {
            EntitlementOverride::query()->where('tenant_id', $tenantId)->where('module_key', $moduleKey)->delete();
            EntitlementOverride::query()->create(['tenant_id' => $tenantId, 'module_key' => $moduleKey, 'granted' => $granted, 'reason' => $reason, 'created_by' => $by]);
        }

        $this->entitlements->flush();
        $this->audit->record('entitlement.overridden', 'tenant', $tenantId, ['module' => $moduleKey, 'granted' => $granted, 'reason' => $reason], ['platform' => true]);
    }
}
