<?php

declare(strict_types=1);

namespace Wurk\Platform\Support;

use Carbon\CarbonImmutable;
use Throwable;
use Wurk\Platform\Contracts\WurkResults;

final class WurkResultsRegistry implements WurkResults
{
    /** @var array<string, \Closure> */
    private array $sources = [];

    public function register(string $key, \Closure $source): void
    {
        $this->sources[$key] = $source;
    }

    public function between(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $out = [];
        foreach ($this->sources as $key => $source) {
            try {
                foreach ((array) $source($from, $to) as $r) {
                    if ((int) ($r['count'] ?? 0) > 0) {
                        $out[] = ['key' => $key, 'label' => (string) $r['label'], 'count' => (int) $r['count'], 'cents' => max(0, (int) ($r['cents'] ?? 0))];
                    }
                }
            } catch (Throwable $e) {
                report($e); // one module's trouble never hides the rest
            }
        }

        return $out;
    }
}
