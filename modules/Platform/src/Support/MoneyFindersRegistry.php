<?php

declare(strict_types=1);

namespace Wurk\Platform\Support;

use Throwable;
use Wurk\Platform\Contracts\MoneyFinders;

final class MoneyFindersRegistry implements MoneyFinders
{
    /** @var array<string, \Closure> */
    private array $finders = [];

    public function register(string $key, \Closure $finder): void
    {
        $this->finders[$key] = $finder;
    }

    public function all(): array
    {
        $out = [];
        foreach ($this->finders as $key => $finder) {
            try {
                $f = $finder();
            } catch (Throwable $e) {
                report($e); // one module's trouble never hides the rest

                continue;
            }
            if (is_array($f)) {
                $out[] = ['key' => (string) $key, 'title' => (string) $f['title'], 'detail' => (string) $f['detail'], 'cents' => max(0, (int) $f['cents']),
                    'label' => (string) $f['label'], 'ask' => isset($f['ask']) ? (string) $f['ask'] : null, 'url' => isset($f['url']) ? (string) $f['url'] : null];
            }
        }
        usort($out, fn (array $a, array $b) => $b['cents'] <=> $a['cents']);

        return $out;
    }
}
