<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

/**
 * Money waiting to be found (Sprint 87): each module spots money the business is leaving on the table — free time
 * tomorrow, customers due back for their usual visit, customers not seen in a while, no-shows without deposits, quotes
 * not answered — with what it could be worth (a careful estimate) and the one tap that goes after it: Ask WURK with the
 * words already in (`ask`), or the screen that does it (`url`). Sources run inside the business, for the signed-in
 * person (they check their own permissions and package).
 *
 * A finding: ['title' => string, 'detail' => string, 'cents' => int (0 when it can't be valued), 'label' => string (the button),
 *   'ask' => string|null, 'url' => string|null]
 */
interface MoneyFinders
{
    /** @param \Closure(): (array{title: string, detail: string, cents: int, label: string, ask?: string|null, url?: string|null}|null) $finder null when there's nothing to find */
    public function register(string $key, \Closure $finder): void;

    /**
     * What's there now, most valuable first.
     *
     * @return list<array{key: string, title: string, detail: string, cents: int, label: string, ask: string|null, url: string|null}>
     */
    public function all(): array;
}
