<?php

declare(strict_types=1);

namespace Wurk\Counter\Drivers;

use Wurk\Counter\Models\CounterCharge;
use Wurk\Counter\Models\CounterSettings;

/** A QR payment provider at the counter (Sprint 40). */
interface QrProvider
{
    /** Whether the business has filled in what this provider needs. */
    public function ready(CounterSettings $s): bool;

    /**
     * What the QR code says, for the exact amount and reference.
     *
     * @return array{code: string, provider_ref: string|null}
     *
     * @throws QrProviderError
     */
    public function create(CounterSettings $s, string $reference, int $cents): array;

    /** Whether the provider has a completed payment of at least the amount for this charge. */
    public function paid(CounterSettings $s, CounterCharge $charge): bool;
}
