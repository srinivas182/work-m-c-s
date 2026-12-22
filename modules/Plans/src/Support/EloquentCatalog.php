<?php

declare(strict_types=1);

namespace Wurk\Plans\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Plans\Contracts\PackageExtras;
use Wurk\Plans\Events\SubscriptionChanged;
use Wurk\Plans\Models\Package;
use Wurk\Plans\Models\SubscriptionAddon;
use Wurk\Plans\Models\TenantSubscription;

final readonly class EloquentCatalog implements Catalog
{
    public function __construct(private Entitlements $entitlements, private AuditLog $audit, private PackageExtras $extras) {}

    public function onSale(): array
    {
        return array_values(Package::query()->with('currentVersion')
            ->where('status', 'active')->where('visibility', 'public')->whereNotNull('current_version_id')
            ->orderBy('display_order')->orderBy('name')->get()
            ->map(function (Package $p): array {
                $v = $p->currentVersion;

                return [
                    'id' => $p->id, 'key' => $p->key, 'name' => $p->name, 'description' => $p->description, 'type' => $p->type,
                    'monthly_cents' => (int) $v?->monthly_price_cents, 'yearly_cents' => (int) $v?->yearly_price_cents,
                    'trial_days' => (int) $v?->trial_days, 'staff_limit' => (int) $v?->staff_limit,
                    'multi_branch' => (bool) $v?->multi_branch, 'max_branches' => (int) $v?->max_branches,
                    'custom_domain' => (bool) $v?->custom_domain, 'monthly_credits' => (int) $v?->monthly_credits,
                    'storage_mb' => (int) $v?->storage_mb, 'referral_max_levels' => (int) $v?->referral_max_levels, // 67: the pricing table
                    'modules' => $v === null ? [] : array_values(array_diff($v->modules, app(PlatformModules::class)->off())), // 67: switched-off modules aren't offered
                ];
            })->all());
    }

    public function subscriptionOf(string $tenantId): ?array
    {
        $s = TenantSubscription::query()->with(['package', 'version'])->find($tenantId);
        if ($s === null || $s->version === null || $s->package === null) {
            return null;
        }

        $addons = SubscriptionAddon::query()->where('tenant_id', $tenantId)->orderBy('module_key')->get();
        $pending = $s->pending_package_id === null && $s->pending_period === null ? null : [
            'package' => (string) (Package::query()->whereKey((string) ($s->pending_package_id ?? $s->package_id))->value('name') ?? ''),
            'period' => $s->pending_period ?? $s->billing_period,
        ];

        return [
            'package_id' => $s->package_id,
            'package' => $s->package->name,
            'package_key' => $s->package->key,
            'package_type' => $s->package->type,
            'version' => $s->version->version,
            'status' => $s->status,
            'period' => $s->billing_period,
            'period_cents' => $s->billing_period === 'yearly' ? $s->version->yearly_price_cents : $s->version->monthly_price_cents,
            'monthly_credits' => $s->version->monthly_credits,
            'prepaid' => (bool) $s->version->prepaid, // pay as you go (Sprint 22.5)
            'monthly_cents' => $s->version->monthly_price_cents,
            'trial_ends_at' => $s->trial_ends_at?->toIso8601String(),
            'current_period_start' => $s->current_period_start?->toIso8601String(),
            'current_period_end' => $s->current_period_end?->toIso8601String(),
            'past_due_since' => $s->past_due_since?->toIso8601String(),
            'pending' => $pending,
            'cancel_at' => $s->cancel_at?->toIso8601String(),
            'paused_from' => $s->paused_from?->toIso8601String(),
            'paused_until' => $s->paused_until?->toIso8601String(),
            'paused' => self::pausedAt($s, now()),
            'addons' => array_values($addons->map(fn (SubscriptionAddon $a) => ['module' => $a->module_key, 'monthly_cents' => $a->monthly_cents, 'ends_at' => $a->ends_at?->toIso8601String()])->all()),
            'package_modules' => array_values($s->version->modules), // what the package itself includes (add-ons aside)
            ...$this->nextCharge($s, $addons),
        ];
    }

    /** @return bool the subscription is paused at $at (30b) */
    private static function pausedAt(TenantSubscription $s, \DateTimeInterface $at): bool
    {
        return $s->paused_from !== null && $s->paused_until !== null && $s->paused_from->lessThanOrEqualTo($at) && $s->paused_until->greaterThan($at);
    }

    /**
     * What the next payment takes: the pause price for a paused month, otherwise the package and the add-ons still on
     * at that moment (a yearly period pays 10 months of each add-on, like the package).
     *
     * @param  Collection<int, SubscriptionAddon>  $addons
     * @return array{charge_cents: int, charge_kind: string}
     */
    private function nextCharge(TenantSubscription $s, Collection $addons): array
    {
        $version = $s->version;
        $yearly = $s->billing_period === 'yearly';
        $at = ($s->status === 'trial' ? $s->trial_ends_at : $s->current_period_end) ?? now();
        if (self::pausedAt($s, $at)) {
            return ['charge_cents' => $this->extras->all()['pause']['monthly_cents'], 'charge_kind' => 'pause'];
        }
        $base = $version === null ? 0 : ($yearly ? $version->yearly_price_cents : $version->monthly_price_cents);
        $extra = $addons->filter(fn (SubscriptionAddon $a) => $a->liveAt($at))->sum(fn (SubscriptionAddon $a) => $a->monthly_cents * ($yearly ? 10 : 1));

        return ['charge_cents' => $base + (int) $extra, 'charge_kind' => 'package'];
    }

    public function suspendForNonPayment(string $tenantId): void
    {
        TenantSubscription::query()->whereKey($tenantId)->where('status', 'past_due')->update(['status' => 'suspended']);
        $this->audit->record('subscription.suspended', 'tenant', $tenantId, ['reason' => 'non-payment'], ['platform' => true]);
    }

    public function inDunning(): array
    {
        return TenantSubscription::query()->whereIn('status', ['past_due', 'suspended'])->whereNotNull('past_due_since')->get()
            ->mapWithKeys(fn (TenantSubscription $s) => [$s->tenant_id => ['status' => $s->status, 'since' => $s->past_due_since?->toIso8601String() ?? '']])->all();
    }

    public function priceOf(string $packageId, string $period): ?array
    {
        $p = Package::query()->with('currentVersion')->whereKey($packageId)->where('status', 'active')->first();
        $v = $p?->currentVersion;
        if ($p === null || $v === null || ! in_array($period, ['monthly', 'yearly'], true)) {
            return null;
        }

        return ['package_id' => $p->id, 'key' => $p->key, 'name' => $p->name, 'period_cents' => $period === 'yearly' ? $v->yearly_price_cents : $v->monthly_price_cents, 'monthly_credits' => $v->monthly_credits];
    }

    public function changePackage(string $tenantId, string $packageId, string $period, ?\DateTimeInterface $periodStart = null, ?\DateTimeInterface $periodEnd = null): void
    {
        $package = Package::query()->with('currentVersion')->whereKey($packageId)->where('status', 'active')->firstOrFail();
        $before = TenantSubscription::query()->findOrFail($tenantId);
        TenantSubscription::query()->whereKey($tenantId)->update(array_filter([
            'package_id' => $package->id, 'package_version_id' => $package->current_version_id, 'billing_period' => $period,
            'current_period_start' => $periodStart, 'current_period_end' => $periodEnd,
            'pending_package_id' => null, 'pending_period' => null,
        ], fn ($v, $k) => $v !== null || in_array($k, ['pending_package_id', 'pending_period'], true), ARRAY_FILTER_USE_BOTH));
        $this->entitlements->flush();
        $this->audit->record('subscription.package_changed', 'tenant', $tenantId, ['from' => $before->package_id, 'to' => $package->key, 'period' => $period], ['platform' => true]);
    }

    public function scheduleChange(string $tenantId, ?string $packageId, ?string $period): void
    {
        TenantSubscription::query()->whereKey($tenantId)->update(['pending_package_id' => $packageId, 'pending_period' => $period]);
        $this->audit->record($packageId === null && $period === null ? 'subscription.change_cancelled' : 'subscription.change_scheduled', 'tenant', $tenantId, ['package_id' => $packageId, 'period' => $period], ['platform' => true]);
    }

    public function applyScheduledChange(string $tenantId): bool
    {
        $s = TenantSubscription::query()->find($tenantId);
        if ($s === null || ($s->pending_package_id === null && $s->pending_period === null)) {
            return false;
        }
        $this->changePackage($tenantId, $s->pending_package_id ?? $s->package_id, $s->pending_period ?? $s->billing_period);

        return true;
    }

    public function markPaid(string $tenantId, \DateTimeInterface $periodStart, \DateTimeInterface $periodEnd): void
    {
        TenantSubscription::query()->whereKey($tenantId)->update([
            'status' => 'active', 'current_period_start' => $periodStart, 'current_period_end' => $periodEnd, 'past_due_since' => null,
            'cancel_at' => null, 'closure_warned_at' => null, // paying again after cancelling (or closing) carries on (30.4)
        ]);
        $this->entitlements->flush();
        $this->audit->record('subscription.paid', 'tenant', $tenantId, ['until' => $periodEnd->format(DATE_ATOM)], ['platform' => true]);
    }

    public function markPastDue(string $tenantId): void
    {
        TenantSubscription::query()->whereKey($tenantId)->where('status', 'active')->update(['status' => 'past_due', 'past_due_since' => now()]);
        $this->audit->record('subscription.past_due', 'tenant', $tenantId, [], ['platform' => true]);
    }

    public function dueForRenewal(\DateTimeInterface $before): array
    {
        return array_values(array_map('strval', TenantSubscription::query()->where('status', 'active')->whereNull('cancel_at') // 30.4: closing, not renewing
            ->whereNotNull('current_period_end')->where('current_period_end', '<=', $before)
            ->whereHas('version', fn ($q) => $q->where('prepaid', false)) // pay as you go is taken daily from credits, never invoiced
            ->pluck('tenant_id')->all()));
    }

    public function trialsEnding(\DateTimeInterface $before): array
    {
        return array_values(array_map('strval', TenantSubscription::query()->where('status', 'trial')->whereNull('cancel_at')
            ->whereNotNull('trial_ends_at')->where('trial_ends_at', '<=', $before)->pluck('tenant_id')->all()));
    }

    public function trialsToRemind(\DateTimeInterface $before): array
    {
        return array_values(array_map('strval', TenantSubscription::query()->where('status', 'trial')->whereNull('cancel_at')->whereNull('trial_reminded_at')
            ->whereNotNull('trial_ends_at')->where('trial_ends_at', '>', now())->where('trial_ends_at', '<=', $before)->pluck('tenant_id')->all()));
    }

    public function markTrialReminded(string $tenantId): void
    {
        TenantSubscription::query()->whereKey($tenantId)->update(['trial_reminded_at' => now()]);
    }

    public function cancel(string $tenantId, ?string $by): ?\DateTimeInterface
    {
        $s = TenantSubscription::query()->find($tenantId);
        if ($s === null || in_array($s->status, ['cancelled'], true)) {
            return null;
        }
        // At the end of what's been given or paid for; a business that never paid closes now.
        $at = match (true) {
            $s->status === 'trial' && $s->trial_ends_at !== null => $s->trial_ends_at,
            $s->current_period_end !== null && $s->current_period_end->isFuture() => $s->current_period_end,
            default => now(),
        };
        $s->update(['cancel_at' => $at, 'pending_package_id' => null, 'pending_period' => null]);
        $this->audit->record('subscription.cancelled', 'tenant', $tenantId, ['at' => $at->toIso8601String(), 'by' => $by], ['platform' => true]);

        return $at;
    }

    public function closeUnpaidTrial(string $tenantId): bool
    {
        $s = TenantSubscription::query()->find($tenantId);
        if ($s === null || $s->status !== 'trial' || $s->trial_ends_at === null || $s->trial_ends_at->isFuture()) {
            return false;
        }
        $s->update(['status' => 'cancelled', 'cancel_at' => now(), 'pending_package_id' => null, 'pending_period' => null]);
        $this->audit->record('subscription.closed', 'tenant', $tenantId, ['reason' => 'trial_unpaid', 'trial_ended' => $s->trial_ends_at->toIso8601String()], ['platform' => true]);
        $this->entitlements->flush();

        return true;
    }

    public function keep(string $tenantId, ?string $by): void
    {
        $updated = TenantSubscription::query()->whereKey($tenantId)->whereNotNull('cancel_at')->where('status', '!=', 'cancelled')->update(['cancel_at' => null]);
        if ($updated > 0) {
            $this->audit->record('subscription.kept', 'tenant', $tenantId, ['by' => $by], ['platform' => true]);
        }
    }

    public function closeCancelled(\DateTimeInterface $now): int
    {
        $closed = 0;
        foreach (TenantSubscription::query()->whereNotNull('cancel_at')->where('cancel_at', '<=', $now)->where('status', '!=', 'cancelled')->get() as $s) {
            $s->update(['status' => 'cancelled']);
            $this->audit->record('subscription.closed', 'tenant', $s->tenant_id, [], ['platform' => true]);
            $closed++;
        }
        $this->entitlements->flush();

        return $closed;
    }

    public function prepaidSubscribers(): array
    {
        return array_values(array_map('strval', TenantSubscription::query()->whereIn('status', ['active', 'past_due', 'suspended'])
            ->whereHas('version', fn ($q) => $q->where('prepaid', true))->pluck('tenant_id')->all()));
    }

    public function subscribe(string $tenantId, string $packageId, string $period, bool $allowTrial): array
    {
        $package = Package::query()->with('currentVersion')->whereKey($packageId)
            ->where('status', 'active')->where('visibility', 'public')->first();
        $version = $package?->currentVersion;
        if ($package === null || $version === null || ! in_array($period, ['monthly', 'yearly'], true)) {
            throw ValidationException::withMessages(['package' => 'That package isn’t available. Choose another one.']);
        }

        $trial = $allowTrial && $version->trial_days > 0;
        $subscription = TenantSubscription::query()->create([
            'tenant_id' => $tenantId,
            'package_id' => $package->id,
            'package_version_id' => $version->id,
            'status' => $trial ? 'trial' : 'pending_payment',
            'billing_period' => $period,
            'started_at' => now(),
            'trial_ends_at' => $trial ? now()->addDays($version->trial_days) : null,
        ]);

        $this->entitlements->flush();
        // Credits only once the business is live: on trial now, otherwise when the first payment lands (Sprint 3.2).
        event(new SubscriptionChanged($tenantId, $package->key, true, $trial ? $version->monthly_credits : 0));
        $this->audit->record('subscription.started', 'tenant', $tenantId, ['package' => $package->key, 'version' => $version->version, 'period' => $period, 'status' => $subscription->status], ['platform' => true]);

        return ['status' => $subscription->status, 'trial_ends_at' => $subscription->trial_ends_at?->toIso8601String()];
    }

    public function pause(string $tenantId, int $months, ?string $by): array
    {
        $s = TenantSubscription::query()->with('version')->find($tenantId);
        $why = match (true) {
            ! $this->extras->all()['pause']['on'] => 'Pausing isn’t available at the moment.',
            $s === null || $s->status !== 'active' || $s->current_period_end === null => 'Only a paid package can be paused. During a trial, cancel instead — you pay nothing.',
            $s->billing_period !== 'monthly' || (bool) $s->version?->prepaid => 'A yearly or pay-as-you-go package can’t be paused.',
            $s->cancel_at !== null => 'Your business is closing; keep it first if you want to pause.',
            $s->paused_until !== null && $s->paused_until->isFuture() => 'Your business is already paused.',
            $months < 1 || $months > PackageExtras::MAX_PAUSE_MONTHS => 'Pause for 1 to '.PackageExtras::MAX_PAUSE_MONTHS.' months.',
            default => null,
        };
        if ($why !== null || $s === null || $s->current_period_end === null) {
            throw new \DomainException((string) $why);
        }
        $from = $s->current_period_end->toImmutable();
        $until = $from->addMonthsNoOverflow($months);
        $s->update(['paused_from' => $from, 'paused_until' => $until, 'pending_package_id' => null, 'pending_period' => null]);
        $this->audit->record('subscription.paused', 'tenant', $tenantId, ['from' => $from->toIso8601String(), 'until' => $until->toIso8601String(), 'by' => $by], ['platform' => true]);

        return ['from' => $from, 'until' => $until];
    }

    public function resume(string $tenantId, ?string $by): void
    {
        $s = TenantSubscription::query()->find($tenantId);
        if ($s === null || $s->paused_until === null || $s->paused_until->isPast()) {
            return;
        }
        if ($s->paused_from !== null && $s->paused_from->isFuture()) {
            $s->update(['paused_from' => null, 'paused_until' => null]); // called off before it started
        } else {
            // Back now: the pause ends and the package is charged at the next renewal run (within the hour).
            $s->update(['paused_until' => now(), 'current_period_end' => now()]);
        }
        $this->entitlements->flush();
        $this->audit->record('subscription.resumed', 'tenant', $tenantId, ['by' => $by], ['platform' => true]);
    }

    public function repriceAddon(string $moduleKey, int $monthlyCents): int
    {
        return SubscriptionAddon::query()->where('module_key', $moduleKey)->where('monthly_cents', '!=', $monthlyCents)
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))->update(['monthly_cents' => $monthlyCents]);
    }

    public function addAddon(string $tenantId, string $moduleKey, ?string $by): void
    {
        $price = $this->extras->addonPrice($moduleKey);
        $s = TenantSubscription::query()->with('version')->find($tenantId);
        if ($price === null || $s === null || in_array($s->status, ['cancelled'], true)) {
            throw new \DomainException('This feature can’t be added to your package.');
        }
        if (in_array($moduleKey, $s->version->modules ?? [], true)) {
            throw new \DomainException('Your package already includes this.');
        }
        SubscriptionAddon::query()->updateOrCreate(['tenant_id' => $tenantId, 'module_key' => $moduleKey], ['monthly_cents' => $price, 'added_at' => now(), 'ends_at' => null, 'added_by' => $by]);
        $this->entitlements->flush();
        $this->audit->record('subscription.addon_added', 'tenant', $tenantId, ['module' => $moduleKey, 'monthly' => $price / 100, 'by' => $by], ['platform' => true]);
    }

    public function removeAddon(string $tenantId, string $moduleKey, ?string $by): ?\DateTimeInterface
    {
        $a = SubscriptionAddon::query()->where('tenant_id', $tenantId)->where('module_key', $moduleKey)->first();
        $s = TenantSubscription::query()->find($tenantId);
        if ($a === null || $s === null) {
            return null;
        }
        $at = $s->status !== 'trial' && $s->current_period_end !== null && $s->current_period_end->isFuture() ? $s->current_period_end : now();
        SubscriptionAddon::query()->where('tenant_id', $tenantId)->where('module_key', $moduleKey)->update(['ends_at' => $at]);
        $this->entitlements->flush();
        $this->audit->record('subscription.addon_removed', 'tenant', $tenantId, ['module' => $moduleKey, 'at' => $at->toIso8601String(), 'by' => $by], ['platform' => true]);

        return $at;
    }

    public function closedBusinesses(): array
    {
        return array_values(TenantSubscription::query()->where('status', 'cancelled')
            ->whereIn('tenant_id', DB::table('tenants')->where('status', '!=', 'deleted')->select('id'))->get() // removed already: done
            ->map(fn (TenantSubscription $s) => ['tenant_id' => $s->tenant_id, 'closed_at' => ($s->cancel_at ?? $s->updated_at ?? now())->toIso8601String(), 'warned' => $s->closure_warned_at !== null])
            ->all());
    }

    public function markClosureWarned(string $tenantId): void
    {
        TenantSubscription::query()->whereKey($tenantId)->update(['closure_warned_at' => now()]);
    }
}
