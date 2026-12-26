<?php

declare(strict_types=1);

namespace Wurk\Security\Contracts;

/**
 * Sprint 130: things for WURK HQ to look at (Admin → Trust and safety). Other modules raise them; HQ approves, rejects
 * or dismisses them, which fires Events\TrustFlagResolved for the module that raised it.
 */
interface TrustFlags
{
    public const REPORT = 'report';

    public const SITE_BLOCKED = 'site_blocked';

    public const CAMPAIGN_REVIEW = 'campaign_review';

    /**
     * Raise one (or return the open one already raised for the same thing). Returns its id.
     *
     * @param  array<string, mixed>  $details
     */
    public function raise(string $kind, ?string $tenantId, string $summary, array $details = [], ?string $subjectId = null, ?string $site = null, ?string $contact = null): string;

    /** Whether one is open for this business's page or campaign. */
    public function isOpen(string $kind, string $tenantId, string $subjectId): bool;
}
