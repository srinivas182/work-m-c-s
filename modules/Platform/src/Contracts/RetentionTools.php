<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

/**
 * Sprint 121.1: "Bring customers back" — one page with every way WURK keeps customers coming (loyalty card, memberships
 * and vouchers, review requests, referrals, automatic journeys). Each module adds its own: what it is, why it helps,
 * whether it's on, a line of results, and where to set it up.
 */
interface RetentionTools
{
    /**
     * @param  array{title: string, why: string, url: string|\Closure(): ?string, on: \Closure(): bool, result?: \Closure(): ?string, applies?: \Closure(): bool, suggest?: \Closure(?string): bool}  $tool
     *                                                                                                                                                                                                       `suggest` gets the business's industry and says whether to recommend it
     */
    public function register(string $key, int $order, array $tool): void;

    /** @return list<array{key: string, title: string, why: string, url: string|null, on: bool, result: string|null, suggested: bool}> */
    public function all(?string $industry): array;
}
