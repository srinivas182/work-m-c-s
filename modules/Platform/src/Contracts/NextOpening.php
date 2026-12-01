<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

/** The current business's next free time to book (any service), for the WURK Directory (Sprint 34/35). */
interface NextOpening
{
    /** UTC ISO time within $days, or null. */
    public function next(int $days = 7): ?string;
}
