<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

/**
 * 125.4 — what HQ sees about each business beside its name (package, paying, health), from the modules that know:
 * a column in the Businesses list and a tile on a business's page. A fact is read for many businesses at once.
 */
interface HqBusinessFacts
{
    /**
     * @param  \Closure(list<string>): array<string, array{value: string, tone?: string}>  $read  by business id; a missing id shows "—"
     */
    public function register(string $key, int $order, string $label, \Closure $read): void;

    /** @return list<array{key: string, label: string}> */
    public function columns(): array;

    /**
     * @param  list<string>  $tenantIds
     * @return array<string, array<string, array{value: string, tone?: string}>> by business id, then by fact key
     */
    public function for(array $tenantIds): array;
}
