<?php

declare(strict_types=1);

namespace Wurk\Platform\Support;

use Wurk\Platform\Contracts\HqBreakdowns;

final class BreakdownRegistry implements HqBreakdowns
{
    /** @var array<string, array{order: int, label: string, parts: \Closure}> */
    private array $items = [];

    public function register(string $key, int $order, string $label, \Closure $parts): void
    {
        $this->items[$key] = ['order' => $order, 'label' => $label, 'parts' => $parts];
    }

    public function all(): array
    {
        $items = $this->items;
        uasort($items, fn ($a, $b) => $a['order'] <=> $b['order']);
        $out = [];
        foreach ($items as $key => $i) {
            /** @var list<array{label: string, value: int}>|null $parts */
            $parts = ($i['parts'])();
            if ($parts !== null) {
                $out[] = ['key' => (string) $key, 'label' => $i['label'], 'parts' => $parts];
            }
        }

        return $out;
    }
}
