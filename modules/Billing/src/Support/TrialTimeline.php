<?php

declare(strict_types=1);

namespace Wurk\Billing\Support;

use Carbon\CarbonImmutable;
use Wurk\Plans\Contracts\Catalog;

/**
 * What happens after a free trial that isn't paid for (Sprint 66, approved 3 Dec 2026):
 *
 *  - trial end: the back office opens only Billing (BillingStatus); the website carries on as normal;
 *  - trial end + HOLD_DAYS: the website is paused — its name and logo and "temporarily unavailable", nothing else
 *    (no contact details, so it never replaces the website), and no word about payment (visitors are the owner's
 *    customers);
 *  - trial end + CLOSE_DAYS: the business closes; its data is kept for the days set in Admin → Packages, then removed
 *    (ClosedDataCommand) and its web address is free again.
 *
 * Paying at any point switches everything back on at once. A business suspended in dunning, or closed, is paused too.
 */
final readonly class TrialTimeline
{
    public const HOLD_DAYS = 7;

    public const CLOSE_DAYS = 30;

    public function __construct(private Catalog $catalog, private Dunning $dunning) {}

    /** When the business’s website is (or will be) paused, or null when it stays live. */
    public function websiteHoldsFrom(string $tenantId): ?CarbonImmutable
    {
        $sub = $this->catalog->subscriptionOf($tenantId);
        if ($sub === null) {
            return null;
        }
        if ($sub['status'] === 'cancelled') {
            return CarbonImmutable::parse($sub['cancel_at'] ?? 'now');
        }
        if ($this->dunning->stage($tenantId) === 'suspended') {
            return CarbonImmutable::now()->startOfMinute();
        }
        if ($sub['status'] === 'trial' && $sub['trial_ends_at'] !== null && ! $sub['prepaid']) {
            return CarbonImmutable::parse($sub['trial_ends_at'])->addDays(self::HOLD_DAYS);
        }

        return null;
    }

    /** Whether the website is paused now. */
    public function websiteOnHold(string $tenantId): bool
    {
        $from = $this->websiteHoldsFrom($tenantId);

        return $from !== null && $from->isPast();
    }

    /** When an unpaid trial's business closes, or null. */
    public function closesOn(string $tenantId): ?CarbonImmutable
    {
        $sub = $this->catalog->subscriptionOf($tenantId);

        return $sub !== null && $sub['status'] === 'trial' && $sub['trial_ends_at'] !== null && $sub['cancel_at'] === null && ! $sub['prepaid']
            ? CarbonImmutable::parse($sub['trial_ends_at'])->addDays(self::CLOSE_DAYS) : null;
    }
}
