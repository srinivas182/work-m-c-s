<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

use Closure;
use Illuminate\Http\Request;

/**
 * Search in the back office's top bar (Sprint 99): each module adds what it can find — its screens come from the menu,
 * customers from the address book, and so on. A source answers only what the person may see (it checks their
 * permissions itself) and never throws: a source that fails is left out of the results.
 *
 * A source: Closure(string $query, Request $request): list<array{title: string, detail: string|null, href: string}>
 */
interface GlobalSearch
{
    /**
     * @param  'business'|'hq'  $surface  the business back office or WURK HQ
     * @param  Closure(string, Request): array<int, array{title: string, detail: string|null, href: string}>  $source
     */
    public function register(string $surface, string $group, int $order, Closure $source): void;

    /** @return list<array{group: string, items: list<array{title: string, detail: string|null, href: string}>}> */
    public function search(string $surface, string $query, Request $request): array;
}
