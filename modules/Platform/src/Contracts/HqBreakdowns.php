<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

/** 125.4 — how WURK's businesses split right now (by package, by payment status), for HQ's dashboard. */
interface HqBreakdowns
{
    /** @param  \Closure(): (list<array{label: string, value: int}>|null)  $parts  null when this person may not see it */
    public function register(string $key, int $order, string $label, \Closure $parts): void;

    /** @return list<array{key: string, label: string, parts: list<array{label: string, value: int}>}> */
    public function all(): array;
}
