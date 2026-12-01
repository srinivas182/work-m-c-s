<?php

declare(strict_types=1);

namespace Wurk\Platform\Support;

use Wurk\Platform\Contracts\PlatformCredit;

/** The credit from config (wurk.credit), used until the Marketing module's admin setting takes over. */
final readonly class ConfiguredPlatformCredit implements PlatformCredit
{
    public function get(): ?array
    {
        $text = trim((string) config('wurk.credit.text', ''));

        return $text === '' ? null : ['text' => $text, 'url' => (string) config('wurk.credit.url', '')];
    }
}
