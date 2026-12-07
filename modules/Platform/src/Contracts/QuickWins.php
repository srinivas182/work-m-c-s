<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

/**
 * The first week's quick wins (Sprint 85): small things a new business does once that pay back quickly — put the website
 * live, use real photos, tell WURK a house rule, share the link. Each module adds its own, judged from the business's real
 * state where it can be; the owner can tick the rest. Today shows them for the first two weeks, each with a button that
 * does it with Ask WURK (`ask`) or opens the screen (`url`).
 *
 * A win: ['title' => string, 'detail' => string, 'ask' => string|null, 'url' => string|null, 'done' => \Closure(): bool]
 */
interface QuickWins
{
    /** @param array{title: string, detail: string, ask?: string|null, url?: string|null, done?: \Closure(): bool} $win */
    public function register(string $key, int $order, array $win): void;

    /**
     * In order, each with whether it's done by the business's real state (a win the owner ticked is decided by the caller).
     *
     * @return list<array{key: string, title: string, detail: string, ask: string|null, url: string|null, done: bool}>
     */
    public function all(): array;
}
