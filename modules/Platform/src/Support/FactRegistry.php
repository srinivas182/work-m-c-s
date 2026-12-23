<?php

declare(strict_types=1);

namespace Wurk\Platform\Support;

use Wurk\Platform\Contracts\HqBusinessFacts;

final class FactRegistry implements HqBusinessFacts
{
    /** @var array<string, array{order: int, label: string, read: \Closure}> */
    private array $facts = [];

    public function register(string $key, int $order, string $label, \Closure $read): void
    {
        $this->facts[$key] = ['order' => $order, 'label' => $label, 'read' => $read];
    }

    public function columns(): array
    {
        $facts = $this->facts;
        uasort($facts, fn ($a, $b) => $a['order'] <=> $b['order']);

        return array_values(array_map(fn (string $k, array $f) => ['key' => $k, 'label' => $f['label']], array_keys($facts), $facts));
    }

    public function for(array $tenantIds): array
    {
        $out = array_fill_keys($tenantIds, []);
        if ($tenantIds === []) {
            return $out;
        }
        foreach ($this->facts as $key => $f) {
            /** @var array<string, array{value: string, tone?: string}> $values */
            $values = ($f['read'])($tenantIds);
            foreach ($tenantIds as $id) {
                if (isset($values[$id])) {
                    $out[$id][$key] = $values[$id];
                }
            }
        }

        return $out;
    }
}
