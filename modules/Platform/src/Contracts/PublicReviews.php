<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

/**
 * The current business's reviews as its website shows them (Sprint 25.3): every review counts in the average (hidden
 * ones too); the list has only the shown ones, newest first, never sorted by stars.
 */
interface PublicReviews
{
    /**
     * @return array{count: int, average: float|null, reviews: list<array{name: string, rating: int, comment: string|null, reply: string|null, date: string}>}
     */
    public function summary(int $limit = 12): array;

    /**
     * Sprint 70: the business's Google rating, from its own connected Business Profile — the average and count only
     * (Google's review text stays on Google), with a link there and whether Google has verified the profile.
     *
     * @return array{rating: float|null, count: int, url: string|null, verified: bool}
     */
    public function google(): array;
}
