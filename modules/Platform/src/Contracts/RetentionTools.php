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
     * @param  array{title: string, why: string, url: string|\Closure(): ?string, on: \Closure(): bool, result?: \Closure(): ?string, applies?: \Closure(): bool, suggest?: \Closure(?string): bool, enable?: \Closure(?string): bool, step?: string}  $tool
     *                                                                                                                                                                                                                                                        `enable` (Sprint 145) switches it on with WURK's recommended settings, by the given person (false: not allowed);
     *                                                                                                                                                                                                                                                        `step` places it on the after-visit timeline (e.g. "2 hours after the visit")
     *                                                                                                                                                                                                                                                        `suggest` gets the business's industry and says whether to recommend it
     */
    public function register(string $key, int $order, array $tool): void;

    /** @return list<array{key: string, title: string, why: string, url: string|null, on: bool, result: string|null, suggested: bool, canEnable: bool, step: string|null}> */
    public function all(?string $industry): array;

    /** Sprint 145: switches a tool on with the recommended settings. False when it can't be switched on from here. */
    public function enable(string $key, ?string $by): bool;
}
