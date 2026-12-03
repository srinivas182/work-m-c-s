<?php

declare(strict_types=1);

namespace Wurk\Billing\Support;

use Illuminate\Support\Facades\Cache;
use Wurk\Billing\Contracts\ServiceStatus;

final readonly class DunningServiceStatus implements ServiceStatus
{
    public function __construct(private Dunning $dunning, private TrialTimeline $timeline) {}

    public function suspendedForNonPayment(string $tenantId): bool
    {
        return $this->dunning->stage($tenantId) === 'suspended';
    }

    /** Asked on every public page view: kept for a minute, and forgotten as soon as a payment lands (PaidSubscriptions). */
    public function websiteOnHold(string $tenantId): bool
    {
        return (bool) Cache::remember(self::key($tenantId), 60, fn (): bool => $this->timeline->websiteOnHold($tenantId));
    }

    public static function key(string $tenantId): string
    {
        return 'billing.website-on-hold.'.$tenantId;
    }
}
