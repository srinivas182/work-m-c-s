<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

/**
 * Sprint 119.1: "Choose who" for a campaign — filters other modules offer (had a service, bought a product, visits,
 * spend, last visit, birthday month). Each gives the CRM contact ids it matches for a value; a campaign's rules are
 * combined (everyone matching all of them), and CRM still keeps only customers who agreed to marketing.
 */
interface AudienceFilters
{
    /**
     * @param  (\Closure(): array<int, array{value: string, label: string}>)|null  $options  the choices, or null for a number
     * @param  \Closure(string): array<int, string>  $contacts  the contact ids matching a value
     * @param  string  $unit  what a number means, in words ("visits", "R", "days")
     */
    public function register(string $key, string $label, ?\Closure $options, \Closure $contacts, string $unit = '', ?\Closure $applies = null): void;

    /** @return list<array{key: string, label: string, options: list<array{value: string, label: string}>|null, unit: string}> */
    public function available(): array;

    /**
     * Everyone matching every rule (null when a rule's filter doesn't apply here).
     *
     * @param  list<array{key: string, value: string}>  $rules
     * @return list<string>|null
     */
    public function contacts(array $rules): ?array;
}
