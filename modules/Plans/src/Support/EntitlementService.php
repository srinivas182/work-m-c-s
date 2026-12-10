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
        return $this->mostComplete()->modules ?? [];
    }

    /** The public package on sale with the most modules: what a trial is (30.3), its limits included (Sprint 107). */
    private function mostComplete(): ?PackageVersion
    {
        $best = null;
        foreach (PackageVersion::query()->whereIn('id', Package::query()->where('status', 'active')->where('visibility', 'public')->pluck('current_version_id'))->get() as $v) {
            if ($best === null || count($v->modules) > count($best->modules)) {
                $best = $v;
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
        $modules = array_diff($modules, app(PlatformModules::class)->off());
        if ($subscription?->status === 'cancelled') {
            $modules = []; // 30.4: closed; Billing stays open to start again
        }

        $limits = $version === null ? null : self::limitsOf($version, $modules);
        // Sprint 107: a trial tries the most complete package's limits too (branches, own domain, staff, storage), so
        // nothing it shows is locked behind "upgrade". Credits stay the business's own package's: they cost WURK money.
        if ($limits !== null && $subscription?->status === 'trial' && self::trialHasEverything() && ($best = $this->mostComplete()) !== null) {
            $top = self::limitsOf($best, $modules);
            $limits = [...$limits,
                'storage_mb' => max($limits['storage_mb'], $top['storage_mb']),
                'staff_limit' => self::higher($limits['staff_limit'], $top['staff_limit']),
                'multi_branch' => $limits['multi_branch'] || $top['multi_branch'],
                'max_branches' => max($limits['max_branches'], $top['max_branches']),
                'custom_domain' => $limits['custom_domain'] || $top['custom_domain'],
                'referral_max_levels' => max($limits['referral_max_levels'], $top['referral_max_levels']),
                'referral_max_commission_bp' => max($limits['referral_max_commission_bp'], $top['referral_max_commission_bp']),
            ];
        }

        return $this->memo[$tenantId] = ['modules' => array_values($modules), 'limits' => $limits];
    }

    /**
     * @param  array<string>  $modules
     * @return array{storage_mb: int, staff_limit: int, multi_branch: bool, max_branches: int, custom_domain: bool, monthly_credits: int, credit_packs_allowed: bool, referral_max_levels: int, referral_max_commission_bp: int}
     */
    private static function limitsOf(PackageVersion $version, array $modules): array
    {
        return [
            'storage_mb' => (int) $version->storage_mb,
            'staff_limit' => (int) $version->staff_limit,
            'multi_branch' => (bool) $version->multi_branch || in_array('multi-branch', $modules, true),
            'max_branches' => (int) $version->max_branches,
            'custom_domain' => (bool) $version->custom_domain,
            'monthly_credits' => (int) $version->monthly_credits,
            'credit_packs_allowed' => (bool) $version->credit_packs_allowed,
            'referral_max_levels' => (int) $version->referral_max_levels,
            'referral_max_commission_bp' => (int) $version->referral_max_commission_bp,
        ];
    }

    /** The more generous of two staff limits, where 0 means no limit. */
    private static function higher(int $a, int $b): int
    {
        return $a === 0 || $b === 0 ? 0 : max($a, $b);
    }
}
