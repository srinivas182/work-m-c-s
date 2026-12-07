<?php

declare(strict_types=1);

namespace Wurk\Money\Assistant;

use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Wurk\Money\Models\Invoice;
use Wurk\Money\Support\Invoices;
use Wurk\Platform\Contracts\AssistantActionTool;
use Wurk\Platform\Contracts\AssistantRefused;
use Wurk\Platform\Money\Money;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Ask WURK (Sprint 86): "invoice Sipho R2 400 for the bathroom tiling, due Friday" or "send Thandi a quote for a wedding
 * package, R6 500, valid two weeks" — the same invoice as Money → Who owes me makes, with its pay link (a quote with
 * an Accept button that turns it into an invoice). Sent on WhatsApp, SMS or email — or kept as a draft. Undo cancels it
 * while it isn't paid.
 */
final readonly class SendInvoiceTool implements AssistantActionTool
{
    public function __construct(private Invoices $invoices, private TenantContext $context) {}

    public function name(): string
    {
        return 'send_invoice';
    }

    public function description(): string
    {
        return 'Make an invoice with a pay link (or a quote the customer accepts first) for a customer, and send it to them or keep it as a draft.';
    }

    public function parameters(): array
    {
        return ['customer' => 'the customer’s name', 'phone' => 'their mobile number', 'email' => 'their email (phone or email is needed to send it)',
            'lines' => 'list of {description, quantity, unit (price each in rand)}', 'due' => 'YYYY-MM-DD: when it’s due (a quote: valid until); leave out for 7 days',
            'quote' => 'true for a quote, false for an invoice', 'vat' => 'true to add VAT (only if the business is VAT-registered)', 'send' => 'false to keep it as a draft; true to send now'];
    }

    public function permission(): string
    {
        return 'money.manage';
    }

    public function entitlement(): string
    {
        return 'money';
    }

    public function preview(array $params): array
    {
        $d = $this->check($params);
        $total = array_sum(array_map(fn (array $l) => $l['quantity'] * (int) round($l['unit'] * 100), $d['lines']));
        $what = $d['quote'] ? 'a quote' : 'an invoice';
        $changes = array_map(fn (array $l) => $l['description'].($l['quantity'] > 1 ? " × {$l['quantity']}" : '').': '.Money::format($l['quantity'] * (int) round($l['unit'] * 100)), $d['lines']);
        $changes[] = 'Total '.Money::format($total).($d['vat'] ? ' + VAT' : '').' · '.($d['quote'] ? 'valid until ' : 'due ').CarbonImmutable::parse($d['due_on'])->format('j M');
        $changes[] = $d['send'] ? 'Sent to '.($d['customer_phone'] ?? $d['customer_email']).' with '.($d['quote'] ? 'an Accept button' : 'a pay link') : 'Kept as a draft — send it from Who owes me';

        return ['summary' => ($d['send'] ? 'Send ' : 'Make ').$d['customer_name']." {$what} for ".Money::format($total), 'changes' => $changes];
    }

    public function apply(array $params): array
    {
        $d = $this->check($params);
        $by = (string) auth()->id();
        try {
            $invoice = $this->invoices->create($d, $by);
            $how = $d['send'] ? $this->invoices->send($invoice, $by) : null;
        } catch (ValidationException $e) {
            throw new AssistantRefused((string) collect($e->errors())->flatten()->first());
        }
        $sent = match ($how) {
            null => 'saved as a draft.',
            'whatsapp' => 'sent on WhatsApp.',
            'sms' => 'sent by SMS.',
            'email' => 'sent by email.',
            default => 'made — share its link with the customer: '.$this->invoices->link($invoice),
        };

        return ['done' => $invoice->label().' for '.Money::format($invoice->total_cents).' '.$sent, 'link' => route('tenant.money.owed'), 'undo' => ['invoice_id' => $invoice->id]];
    }

    public function undo(array $undo): bool
    {
        $invoice = Invoice::query()->find((string) ($undo['invoice_id'] ?? ''));
        if ($invoice === null || $invoice->status === 'paid') {
            return false;
        }
        $this->invoices->void($invoice);

        return true;
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{customer_name: string, customer_phone: string|null, customer_email: string|null, lines: list<array{description: string, quantity: int, unit: float}>, due_on: string, vat: bool, quote: bool, send: bool}
     */
    private function check(array $params): array
    {
        $name = trim(mb_substr((string) ($params['customer'] ?? ''), 0, 120));
        if ($name === '') {
            throw new AssistantRefused('Who is it for?');
        }
        $phone = Invoices::phone(is_string($params['phone'] ?? null) ? $params['phone'] : null);
        if ($phone !== null && preg_match('/^\+\d{8,15}$/', $phone) !== 1) {
            throw new AssistantRefused('That phone number doesn’t look right. What is it?');
        }
        $email = trim((string) ($params['email'] ?? '')) ?: null;
        if ($email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new AssistantRefused('That email doesn’t look right. What is it?');
        }
        $send = filter_var($params['send'] ?? true, FILTER_VALIDATE_BOOL);
        if ($send && $phone === null && $email === null) {
            throw new AssistantRefused("What’s {$name}’s mobile number or email, so I can send it?");
        }
        $lines = [];
        foreach (array_slice(is_array($params['lines'] ?? null) ? $params['lines'] : [], 0, Invoices::MAX_LINES) as $l) {
            $description = is_array($l) ? trim(mb_substr((string) ($l['description'] ?? ''), 0, 200)) : '';
            $unit = is_array($l) && is_numeric($l['unit'] ?? null) ? round((float) $l['unit'], 2) : 0.0;
            $quantity = is_array($l) && is_numeric($l['quantity'] ?? null) ? max(1, min(10000, (int) $l['quantity'])) : 1;
            if ($description === '' || $unit <= 0 || $unit > 1_000_000) {
                throw new AssistantRefused('What is it for, and how much?');
            }
            $lines[] = ['description' => $description, 'quantity' => $quantity, 'unit' => $unit];
        }
        if ($lines === []) {
            throw new AssistantRefused('What is it for, and how much?');
        }
        $today = CarbonImmutable::now($this->context->current()->timezone())->startOfDay();
        $due = is_string($params['due'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $params['due']) === 1 ? CarbonImmutable::parse($params['due']) : $today->addDays(7);
        if ($due->lt($today) || $due->gt($today->addYear())) {
            throw new AssistantRefused('When should it be '.(filter_var($params['quote'] ?? false, FILTER_VALIDATE_BOOL) ? 'valid until' : 'paid by').'?');
        }

        return ['customer_name' => $name, 'customer_phone' => $phone, 'customer_email' => $email, 'lines' => $lines, 'due_on' => $due->toDateString(),
            'vat' => filter_var($params['vat'] ?? false, FILTER_VALIDATE_BOOL), 'quote' => filter_var($params['quote'] ?? false, FILTER_VALIDATE_BOOL), 'send' => $send];
    }
}
