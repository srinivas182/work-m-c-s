<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

/**
 * 125.6 — the current business's look for the pages its customers open from a link (their booking, order, job,
 * account): its name, logo and main colour, so every page they see is clearly that business's. Null outside a business.
 */
interface PublicBrand
{
    /** @return array{name: string, logo: string|null, color: string, on: string}|null  on = the text colour that reads on `color` */
    public function current(): ?array;
}
