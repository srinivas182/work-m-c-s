<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

/**
 * The developer credit at the foot of every WURK page and every business website (Sprint 28.3), for example
 * "Developed by Mayura Consultancy Services". Only WURK's staff change it (Admin → Marketing site); businesses can't.
 */
interface PlatformCredit
{
    /** @return array{text: string, url: string}|null null when switched off (empty text) */
    public function get(): ?array;
}
