<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

/** The current business's own photos (its website's media library), newest first — for social posts (Sprint 33). */
interface SitePhotos
{
    /** @return list<array{url: string, alt: string}> */
    public function list(int $limit = 60): array;
}
