<?php

declare(strict_types=1);

namespace Wurk\Platform\Support;

use Wurk\Platform\Contracts\SitePhotos;

/** Without the Website module there's no media library. */
final class NoSitePhotos implements SitePhotos
{
    public function list(int $limit = 60): array
    {
        return [];
    }
}
