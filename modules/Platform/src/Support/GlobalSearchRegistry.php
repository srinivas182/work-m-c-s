<?php

declare(strict_types=1);

namespace Wurk\Platform\Support;

use Closure;
use Illuminate\Http\Request;
use Throwable;
use Wurk\Platform\Contracts\GlobalSearch;

final class GlobalSearchRegistry implements GlobalSearch
{
    /** The most results one source shows. */
    public const PER_GROUP = 6;

    /** @var array<string, list<array{group: string, order: int, source: Closure}>> */
    private array $sources = [];

    public function register(string $surface, string $group, int $order, Closure $source): void
    {
        $this->sources[$surface][] = ['group' => $group, 'order' => $order, 'source' => $source];
    }

    public function search(string $surface, string $query, Request $request): array
    {
        $query = trim($query);
        if (mb_strlen($query) < 2) {
            return [];
        }
        $sources = $this->sources[$surface] ?? [];
        usort($sources, fn ($a, $b) => $a['order'] <=> $b['order']);
        $out = [];
        foreach ($sources as $s) {
            try {
                $items = array_slice(array_values((array) ($s['source'])($query, $request)), 0, self::PER_GROUP);
            } catch (Throwable $e) {
                report($e);

                continue;
            }
            if ($items !== []) {
                $out[] = ['group' => $s['group'], 'items' => array_map(fn (array $i) => ['title' => (string) $i['title'], 'detail' => isset($i['detail']) ? (string) $i['detail'] : null, 'href' => (string) $i['href']], $items)];
            }
        }

        return $out;
    }
}
