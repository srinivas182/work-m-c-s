<?php

declare(strict_types=1);

namespace Wurk\Money\Growth;

use Wurk\Money\Models\Invoice;
use Wurk\Platform\Money\Money;

/**
 * Money waiting in quotes and invoices (Sprint 87): quotes sent three days ago or more that nobody has accepted (a short
 * follow-up wins many of them), and invoices past their due date.
 */
final class QuotesFinder
{
    public const FOLLOW_UP_DAYS = 3;

    /** @return array{title: string, detail: string, cents: int, label: string, url: string}|null */
    public function quotes(): ?array
    {
        $quotes = Invoice::query()->where('quote', true)->where('status', 'quote')->where('sent_at', '<=', now()->subDays(self::FOLLOW_UP_DAYS))
            ->whereDate('due_on', '>=', now()->toDateString())->get(['customer_name', 'total_cents']);
        if ($quotes->isEmpty()) {
            return null;
        }
        $cents = (int) $quotes->sum('total_cents');

        return ['title' => trans_choice('{1} A quote for :amount is waiting for an answer|[2,*] :count quotes worth :amount are waiting for an answer', $quotes->count(),
            ['count' => $quotes->count(), 'amount' => Money::format($cents)]),
            'detail' => __('Sent :days days ago or more. A short follow-up message wins many of them: :who.', ['days' => self::FOLLOW_UP_DAYS,
                'who' => $quotes->pluck('customer_name')->take(3)->implode(', ')]),
            'cents' => $cents, 'label' => __('Follow up'), 'url' => route('tenant.money.owed')];
    }

    /** @return array{title: string, detail: string, cents: int, label: string, url: string}|null */
    public function overdue(): ?array
    {
        $late = Invoice::query()->where('status', 'sent')->whereDate('due_on', '<', now()->toDateString())->get(['total_cents', 'refunded_cents']);
        if ($late->isEmpty()) {
            return null;
        }
        $cents = (int) $late->sum('total_cents');

        return ['title' => trans_choice('{1} An invoice for :amount is overdue|[2,*] :count invoices worth :amount are overdue', $late->count(), ['count' => $late->count(), 'amount' => Money::format($cents)]),
            'detail' => __('WURK reminds customers on its own on days 1, 7 and 14 — or send a reminder now.'), 'cents' => $cents, 'label' => __('Send reminders'), 'url' => route('tenant.money.owed')];
    }
}
