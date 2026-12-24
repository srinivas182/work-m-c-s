<?php

declare(strict_types=1);

namespace Wurk\Money\Support;

use Illuminate\Support\Facades\Gate;
use Wurk\Money\Models\CashUp;
use Wurk\Money\Models\Expense;
use Wurk\Money\Models\Invoice;
use Wurk\Platform\Contracts\GetStarted;

/** 128.3: "Get started with money" on Who owes me and Expenses — an invoice, an expense, a cash-up. */
final class MoneyGetStarted
{
    public static function register(GetStarted $g): void
    {
        $g->register('money', __('Get started with money'), ['tenant.money.owed', 'tenant.money.expenses'], [
            ['title' => __('Send your first invoice or quote'), 'url' => fn () => route('tenant.money.owed'), 'done' => fn (): bool => Invoice::query()->exists()],
            ['title' => __('Add an expense, so you see what you really made'), 'url' => fn () => route('tenant.money.expenses'), 'done' => fn (): bool => Expense::query()->exists()],
            ['title' => __('Count the till at closing (cash-up)'), 'url' => fn () => route('tenant.money.cash-up'), 'done' => fn (): bool => CashUp::query()->exists()],
        ], fn (): bool => Gate::allows('money.manage') && Gate::allows('use-module', 'money'));
    }
}
