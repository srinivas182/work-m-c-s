<?php

declare(strict_types=1);

namespace Wurk\Plans\Support;

use Wurk\Security\Contracts\PlatformSettings;

/**
 * Admin → Modules (Sprint 67): WURK can switch a module off for every business at once — e.g. Funding in a country
 * with no lending partner yet. A module switched off is taken out of every business's entitlements and out of the
 * packages shown for sale (so the pricing page never offers it); switching it on brings everything back as it was.
 */
final readonly class PlatformModules
{
    private const KEY = 'modules_off';

    public function __construct(private PlatformSettings $settings) {}

    /** @return list<string> */
    public function off(): array
    {
        return array_values(array_filter((array) $this->settings->get(self::KEY, []), 'is_string'));
    }

    public function isOn(string $module): bool
    {
        return ! in_array($module, $this->off(), true);
    }

    public function set(string $module, bool $on, ?string $by): void
    {
        $off = array_values(array_unique($on ? array_diff($this->off(), [$module]) : [...$this->off(), $module]));
        $this->settings->set(self::KEY, $off, $by);
    }
}
