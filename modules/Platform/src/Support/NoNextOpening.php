<?php

declare(strict_types=1);

namespace Wurk\Platform\Support;

use Wurk\Platform\Contracts\NextOpening;

/** Without online booking there's no free time to show. */
final class NoNextOpening implements NextOpening
{
    public function next(int $days = 7): ?string
    {
        return null;
    }
}
