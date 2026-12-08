<?php

declare(strict_types=1);

namespace Wurk\Money\Support;

use Wurk\Money\Models\Invoice;
use Wurk\Platform\Contracts\JobInvoices;

/** Sprint 103: a job card becomes a Money invoice — same numbering, VAT, pay link and delivery as any other. */
final readonly class MoneyJobInvoices implements JobInvoices
{
    public function __construct(private Invoices $invoices, private Paperwork $paperwork) {}

    public function create(string $customerName, ?string $phone, ?string $email, array $lines, bool $send, ?string $by): array
    {
        $invoice = $this->invoices->create([
            'customer_name' => $customerName, 'customer_phone' => $phone, 'customer_email' => $email,
            // Invoices count whole units: 1.5 hours of labour becomes one line of its total, the hours in its words.
            'lines' => array_map(fn (array $l) => (float) $l['quantity'] === floor((float) $l['quantity'])
                ? ['description' => $l['description'], 'quantity' => (int) $l['quantity'], 'unit' => $l['unit_cents'] / 100]
                : ['description' => $l['description'].' ('.rtrim(rtrim(number_format((float) $l['quantity'], 2, '.', ''), '0'), '.').' × R'.number_format($l['unit_cents'] / 100, 2, '.', ' ').')', 'quantity' => 1,
                    'unit' => round((float) $l['quantity'] * $l['unit_cents']) / 100], $lines),
            'due_on' => now()->addDays(7)->toDateString(),
            'vat' => $this->paperwork->profile()['vat_registered'],
        ], $by);

        return ['id' => $invoice->id, 'label' => $invoice->label(), 'link' => $this->invoices->link($invoice), 'sent_by' => $send ? $this->invoices->send($invoice, $by) : null];
    }

    public function paid(string $invoiceId): bool
    {
        return Invoice::query()->whereKey($invoiceId)->value('status') === 'paid';
    }
}
