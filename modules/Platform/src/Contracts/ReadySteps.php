<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

/**
 * "Get your business ready" (Sprint 115.1): the few things a new business must do before customers can find, book, buy
 * and pay — each module adds its own, judged from the business's real state, and says why it matters to customers.
 * Shown at the top of Home and Today until done; optional steps can be skipped. Unlike the first week's quick wins
 * (85), these stay until they're done, whenever the business started.
 *
 * A step: ['group' => string, 'title' => string, 'why' => string, 'url' => string|\Closure|null (a closure is resolved
 *   when read, for the business being shown), 'ask' => string|null,
 *   'applies' => \Closure(): bool (default: yes), 'done' => \Closure(): bool, 'optional' => bool]
 * Closures run when the list is read, inside the business — so a step follows the package and the business as they change.
 */
interface ReadySteps
{
    /**
     * @param  array{group: string, title: string, why: string, url?: string|(\Closure(): ?string)|null, ask?: string|null, applies?: \Closure(): bool, done: \Closure(): bool, optional?: bool}  $step
     */
    public function register(string $key, int $order, array $step): void;

    /** Where the keys the owner skipped are kept (the Growth module): read when the list is. @param \Closure(): list<string> $skipped */
    public function skipsFrom(\Closure $skipped): void;

    /**
     * The steps that apply to this business, in order, each done or not (a skipped optional step counts as done).
     *
     * @param  list<string>|null  $skipped  keys the owner skipped (default: from skipsFrom)
     * @return list<array{key: string, group: string, title: string, why: string, url: string|null, ask: string|null, optional: bool, done: bool, skipped: bool}>
     */
    public function steps(?array $skipped = null): array;
}
