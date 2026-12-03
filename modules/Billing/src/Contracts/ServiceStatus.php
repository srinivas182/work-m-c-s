<?php

declare(strict_types=1);

namespace Wurk\Billing\Contracts;

/**
 * For the website renderer (Sprint 5): a business suspended for non-payment shows its public visitors a neutral page
 * (PRD §11.1) — since Sprint 66 the holding page with the business's own contact details.
 */
interface ServiceStatus
{
    public function suspendedForNonPayment(string $tenantId): bool;

    /**
     * Whether the website shows its holding page now (Sprint 66): a week after an unpaid trial ended, or when the
     * business is suspended or closed. Paying switches the website back at once.
     */
    public function websiteOnHold(string $tenantId): bool;
}
