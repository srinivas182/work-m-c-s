<?php

declare(strict_types=1);

namespace Wurk\Plans\Support;

use Wurk\Plans\Contracts\Entitlements;
use Wurk\Plans\Contracts\PackageExtras;
use Wurk\Plans\Models\EntitlementOverride;
use Wurk\Plans\Models\Package;
use Wurk\Plans\Models\PackageVersion;
use Wurk\Plans\Models\SubscriptionAddon;
use Wurk\Plans\Models\TenantSubscription;
use Wurk\Security\Contracts\PlatformSettings;

final class EntitlementService implements Entitlements
{
    /** Modules that were on for every business until Sprint 28.2 made them switchable. */
    public const BEFORE_SWITCHES = ['chatbot', 'loyalty', 'reviews', 'money', 'shifts', 'customer-portal', 'reports', 'missed-calls', 'whatsapp-commands', 'owner-summary', 'memberships']; // + the parts split off in Sprint 67

    /** @var array<string, array{modules: list<string>, limits: array<string, mixed>|null}> */
    private array $memo = [];

    public function entitled(string $tenantId, string $moduleKey): bool
    {
        return in_array($moduleKey, $this->modules($tenantId), true);
    }

    public function modules(string $tenantId): array
    {
        return $this->load($tenantId)['modules'];
    }

    public function limits(string $tenantId): ?array
    {
        /** @var array{storage_mb: int, staff_limit: int, multi_branch: bool, max_branches: int, custom_domain: bool, monthly_credits: int, referral_max_levels: int, referral_max_commission_bp: int}|null */
        return $this->load($tenantId)['limits'];
    }

    public function subscribedSince(): array
    {
        return TenantSubscription::query()->get(['tenant_id', 'started_at'])
            ->mapWithKeys(fn (TenantSubscription $s) => [$s->tenant_id => $s->started_at->toIso8601String()])->all();
    }

    /** Admin → Billing settings → trials (Sprint 30): a trial has every feature of the most complete package on sale. */
    public static function trialHasEverything(): bool
    {
        try {
            return (bool) (((array) app(PlatformSettings::class)->get('trials', []))['all_features'] ?? config('wurk.trials.all_features', true));
        } catch (\Throwable) {
            return (bool) config('wurk.trials.all_features', true);
        }
    }

    /** @return list<string> the modules of the public package on sale with the most of them */
    private function everything(): array
    {
        $best = [];
        foreach (PackageVersion::query()->whereIn('id', Package::query()->where('status', 'active')->where('visibility', 'public')->pluck('current_version_id'))->get() as $v) {
            if (count($v->modules) > count($best)) {
                $best = $v->modules;
            }
        }

        return $best;
    }

    public function flush(): void
    {
        $this->memo = [];
    }

    /** @return array{modules: list<string>, limits: array<string, mixed>|null} */
    private function load(string $tenantId): array
    {
        if (isset($this->memo[$tenantId])) {
            return $this->memo[$tenantId];
        }

        $subscription = TenantSubscription::query()->with('version')->find($tenantId);
        $version = $subscription?->version;
        // A business without a package (made by WURK's staff, or from before packages) keeps the modules every business
        // had before they could be switched (28.2); a package decides from then on.
        $modules = $version === null ? self::BEFORE_SWITCHES : $version->modules;
        if ($subscription?->status === 'trial' && self::trialHasEverything()) {
            $modules = array_values(array_unique([...$modules, ...$this->everything()])); // 30.3: try every feature
        }

        foreach (EntitlementOverride::query()->where('tenant_id', $tenantId)->get() as $override) {
            $modules = $override->granted
                ? array_values(array_unique([...$modules, $override->module_key]))
                : array_values(array_diff($modules, [$override->module_key]));
        }
        // 30b: modules added to the package, and a pause keeping only the website and the customers it brings in.
        foreach (SubscriptionAddon::query()->where('tenant_id', $tenantId)->get() as $addon) {
            if ($addon->liveAt(now())) {
                $modules = array_values(array_unique([...$modules, $addon->module_key]));
            }
        }
        if ($subscription?->paused_from !== null && $subscription->paused_until !== null && $subscription->paused_from->isPast() && $subscription->paused_until->isFuture()) {
            $modules = array_values(array_intersect($modules, PackageExtras::PAUSED_MODULES));
        }
        // Sprint 67: modules WURK has switched off for everyone (Admin → Modules).
        $modules = array_values(array_diff($modules, app(PlatformModules::class)->off()));
        if ($subscription?->status === 'cancelled') {
            $modules = []; // 30.4: closed; Billing stays open to start again
        }

        $limits = $version === null ? null : [
            'storage_mb' => $version->storage_mb,
            'staff_limit' => $version->staff_limit,
            'multi_branch' => $version->multi_branch || in_array('multi-branch', $modules, true),
            'max_branches' => $version->max_branches,
            'custom_domain' => $version->custom_domain,
            'monthly_credits' => $version->monthly_credits,
            'credit_packs_allowed' => (bool) $version->credit_packs_allowed,
            'referral_max_levels' => $version->referral_max_levels,
            'referral_max_commission_bp' => $version->referral_max_commission_bp,
        ];

        return $this->memo[$tenantId] = ['modules' => array_values($modules), 'limits' => $limits];
    }
}
