<?php

declare(strict_types=1);

namespace Wurk\Payments\Contracts;

/** A business connected, changed or removed a way for customers to pay (Sprint 107): pages that sell follow. */
final readonly class PaymentMethodsChanged
{
    public function __construct(public string $tenantId) {}
}
