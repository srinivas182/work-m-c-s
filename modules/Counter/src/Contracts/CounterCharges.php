<?php

declare(strict_types=1);

namespace Wurk\Counter\Contracts;

use Illuminate\Validation\ValidationException;

/**
 * QR payments at the counter (Sprint 40), for the module recording what was paid for (a sale, an order, a booking).
 */
interface CounterCharges
{
    public const PROVIDERS = ['snapscan' => 'SnapScan', 'zapper' => 'Zapper'];

    /** The card app the business taps cards with on its phone (Yoco, iKhokha, Adumo), or null. */
    public function tapPartner(): ?string;

    /** @return list<string> the QR providers this business has set up (snapscan, zapper) */
    public function providers(): array;

    /**
     * Checks a QR charge can pay for this amount, before recording what it paid for.
     *
     * @throws ValidationException when it isn't paid, was already used, or the amount differs
     */
    public function assertClaimable(string $chargeId, int $cents): void;

    /**
     * Ties a paid QR charge to what it paid for, once. The amount must match.
     *
     * @throws ValidationException when it isn't paid, was already used, or the amount differs
     */
    public function claim(string $chargeId, int $cents, string $type, string $id): void;
}
