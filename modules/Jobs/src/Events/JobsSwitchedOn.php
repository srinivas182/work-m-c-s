<?php

declare(strict_types=1);

namespace Wurk\Jobs\Events;

/** Sprint 112: a business switched jobs on in Job settings — its website's footer gets "Track my job". */
final readonly class JobsSwitchedOn
{
    public function __construct(public string $tenantId) {}
}
