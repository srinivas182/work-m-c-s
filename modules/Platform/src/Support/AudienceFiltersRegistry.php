<?php

declare(strict_types=1);

namespace Wurk\Platform\Support;

use Throwable;
use Wurk\Platform\Contracts\AudienceFilters;

/** Sprint 119.1: the filters modules offer for "Choose who". */
final class AudienceFiltersRegistry implements AudienceFilters
{
    /** @var array<string, array{label: string, options: \Closure|null, contacts: \Closure, unit: string, applies: \Closure|null}> */
    private array $filters = [];

    public function register(string $key, string $label, ?\Closure $options, \Closure $contacts, string $unit = '', ?\Closure $applies = null): void
    {
        $this->filters[$key] = ['label' => $label, 'options' => $options, 'contacts' => $contacts, 'unit' => $unit, 'applies' => $applies];
    }

    public function available(): array
    {
        $out = [];
        foreach ($this->filters as $key => $f) {
            try {
                if ($f['applies'] !== null && ! (bool) ($f['applies'])()) {
                    continue;
                }
                $options = $f['options'] === null ? null : array_values((array) ($f['options'])());
                if ($options === []) {
                    continue; // nothing to choose yet (no services, no products)
                }
                $out[] = ['key' => $key, 'label' => $f['label'], 'options' => $options, 'unit' => $f['unit']];
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $out;
    }

    public function contacts(array $rules): ?array
    {
        $ids = null;
        foreach ($rules as $rule) {
            $f = $this->filters[$rule['key']] ?? null;
            if ($f === null || ($f['applies'] !== null && ! (bool) ($f['applies'])())) {
                return null;
            }
            $matched = array_values(array_unique(array_map('strval', (array) ($f['contacts'])((string) $rule['value']))));
            $ids = $ids === null ? $matched : array_values(array_intersect($ids, $matched));
        }

        return $ids ?? [];
    }
}
