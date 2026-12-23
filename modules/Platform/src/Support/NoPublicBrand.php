<?php

declare(strict_types=1);

namespace Wurk\Platform\Support;

use Wurk\Platform\Contracts\PublicBrand;

/** Without the Website module there is no look to show: pages keep their plain style. */
final class NoPublicBrand implements PublicBrand
{
    public function current(): ?array
    {
        return null;
    }
}
