<?php

declare(strict_types=1);

namespace Wurk\Platform\Support;

use Wurk\Platform\Contracts\BusinessFacts;

/** Without the Website module there's nothing published to tell. */
final class NoBusinessFacts implements BusinessFacts
{
    public function collect(): array
    {
        return ['name' => '', 'description' => '', 'image' => null, 'contact' => ['address' => '', 'phone' => '', 'whatsapp' => '', 'email' => ''], 'hours' => null, 'services' => [], 'pages' => []];
    }

    public function category(): ?string
    {
        return null;
    }

    public function template(): ?string
    {
        return null;
    }
}
