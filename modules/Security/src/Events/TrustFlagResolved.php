<?php

declare(strict_types=1);

namespace Wurk\Security\Events;

/** Sprint 130: WURK HQ decided on a flag — `approved` false means rejected or dismissed. */
final readonly class TrustFlagResolved
{
    public function __construct(public string $flagId, public string $kind, public ?string $tenantId, public ?string $subjectId, public bool $approved, public ?string $by) {}
}
