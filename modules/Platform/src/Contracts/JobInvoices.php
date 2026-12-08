<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

/**
 * Turns finished work into an invoice in the current business (Sprint 103: a job card becomes an invoice in one click),
 * with the business's VAT, numbering, pay link and delivery.
 */
interface JobInvoices
{
    /**
     * @param  list<array{description: string, quantity: int|float|string, unit_cents: int}>  $lines
     * @return array{id: string, label: string, link: string, sent_by: string|null}
     */
    public function create(string $customerName, ?string $phone, ?string $email, array $lines, bool $send, ?string $by): array;

    /** Whether the invoice is paid. */
    public function paid(string $invoiceId): bool;
}
