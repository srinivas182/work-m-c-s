<?php

declare(strict_types=1);

namespace Wurk\Platform\Support;

use Wurk\Platform\Contracts\SearchPings;

/** Used until the Marketing module's IndexNow takes over: nothing is sent. */
final readonly class NoSearchPings implements SearchPings
{
    public function key(): ?string
    {
        return null;
    }

    public function changed(array $urls): void {}
}
