<?php

declare(strict_types=1);

namespace Wurk\Portal\Contracts;

/**
 * Linking a WURK ID to a customer record at the current business (Sprint 69): an influencer who accepts a business's
 * request sees that business in My WURK at once, with what they earn there. Inside the business's context.
 */
interface PortalAccounts
{
    public function link(string $identityId, string $contactId): void;
}
