<?php

declare(strict_types=1);

namespace Wurk\Plans\Support;

use Wurk\Platform\Modules\ModuleRegistry;

/**
 * Sellable modules: the planned catalogue (config/wurk.php "modules") plus any
 * installed module whose manifest declares an entitlement key.
 */
final readonly class ModuleCatalogue
{
    public function __construct(private ModuleRegistry $modules) {}

    /** @return array<string, array{name: string, installed: bool, about: string}> */
    public function all(): array
    {
        $catalogue = [];
        foreach ((array) config('wurk.modules', []) as $key => $module) {
            // 125.1: every planned module has shipped (some live inside another module, e.g. the chatbot in Website), so
            // HQ showed "Not built yet" on working features. A module not built yet says so with 'built' => false.
            $catalogue[(string) $key] = ['name' => (string) ($module['name'] ?? $key), 'installed' => (bool) ($module['built'] ?? true), 'about' => (string) ($module['about'] ?? '')];
        }

        foreach ($this->modules->all() as $manifest) {
            if ($manifest->entitlement !== null) {
                $catalogue[$manifest->entitlement] = ['name' => $catalogue[$manifest->entitlement]['name'] ?? $manifest->name, 'installed' => true,
                    'about' => ($catalogue[$manifest->entitlement]['about'] ?? '') !== '' ? $catalogue[$manifest->entitlement]['about'] : (string) $manifest->description];
            }
        }

        return $catalogue;
    }

    /** @return list<string> */
    public function keys(): array
    {
        return array_keys($this->all());
    }
}
