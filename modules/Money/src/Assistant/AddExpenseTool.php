<?php

declare(strict_types=1);

namespace Wurk\Money\Assistant;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Wurk\Money\Models\Expense;
use Wurk\Money\Support\MoneyBook;
use Wurk\Platform\Contracts\AssistantActionTool;
use Wurk\Platform\Contracts\AssistantRefused;
use Wurk\Platform\Money\Money;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Ask WURK (Sprint 86): "spent R350 on airtime" — or a photo of the till slip (🧾 in Ask WURK reads it first). Adds an
 * expense as Money → Expenses does, so profit is right; the slip photo is kept with it. Undo removes it.
 */
final readonly class AddExpenseTool implements AssistantActionTool
{
    public function __construct(private MoneyBook $book, private TenantContext $context) {}

    public function name(): string
    {
        return 'add_expense';
    }

    public function description(): string
    {
        return 'Add money the business spent (an expense), typed or read from a till slip photo, so profit is right.';
    }

    public function parameters(): array
    {
        return ['amount' => 'the total paid in rand', 'category' => 'one of '.implode(', ', array_keys(MoneyBook::CATEGORIES)),
            'date' => 'YYYY-MM-DD it was spent (leave out for today)', 'note' => 'where and what, in a few words', 'vat' => 'the VAT on the slip in rand, only if printed on it',
            'slip' => 'the slip’s id, when the message says it came from a slip photo'];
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
        $changes = [Money::format((int) round($d['amount'] * 100)).' · '.MoneyBook::CATEGORIES[$d['category']].' · '.CarbonImmutable::parse($d['spent_on'])->format('j M')];
        if ($d['note'] !== '') {
            $changes[] = $d['note'];
        }
        if ($d['slip'] !== null) {
            $changes[] = 'The slip photo is kept with it';
        }

        return ['summary' => 'Add an expense of '.Money::format((int) round($d['amount'] * 100)), 'changes' => $changes];
    }

    public function apply(array $params): array
    {
        $d = $this->check($params);
        $expense = $this->book->addExpense(['spent_on' => $d['spent_on'], 'amount' => $d['amount'], 'category' => $d['category'], 'note' => $d['note'], 'vat' => $d['vat']],
            (string) auth()->id(), $d['slip']);

        return ['done' => 'Expense added: '.Money::format($expense->amount_cents).' ('.mb_strtolower(MoneyBook::CATEGORIES[$expense->category]).').', 'link' => route('tenant.money.expenses'),
            'undo' => ['expense_id' => $expense->id]];
    }

    public function undo(array $undo): bool
    {
        $expense = Expense::query()->find((string) ($undo['expense_id'] ?? ''));
        if ($expense === null) {
            return false;
        }
        $this->book->deleteExpense($expense);

        return true;
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{amount: float, category: string, spent_on: string, note: string, vat: float|null, slip: string|null}
     */
    private function check(array $params): array
    {
        $amount = is_numeric($params['amount'] ?? null) ? round((float) $params['amount'], 2) : 0.0;
        if ($amount <= 0 || $amount >= 1_000_000) {
            throw new AssistantRefused('How much was it?');
        }
        $category = mb_strtolower(trim((string) ($params['category'] ?? 'other')));
        $category = array_key_exists($category, MoneyBook::CATEGORIES) ? $category : 'other';
        $today = CarbonImmutable::now($this->context->current()->timezone())->toDateString();
        $date = is_string($params['date'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $params['date']) === 1 ? $params['date'] : $today;
        if ($date > $today || $date < CarbonImmutable::parse($today)->subYear()->toDateString()) {
            throw new AssistantRefused('When was it spent?');
        }
        $slip = is_string($params['slip'] ?? null) && preg_match('/^[0-9A-HJKMNP-TV-Z]{26}$/i', $params['slip']) === 1 ? strtoupper($params['slip']) : null;
        if ($slip !== null && ! DB::connection($this->context->connectionName())->table('money_slips')->where('tenant_id', $this->context->id())->where('id', $slip)->exists()) {
            throw new AssistantRefused('That slip has already been added, or it’s gone. Take its photo again with 🧾.');
        }
        $vat = is_numeric($params['vat'] ?? null) && (float) $params['vat'] > 0 ? round((float) $params['vat'], 2) : null;

        return ['amount' => $amount, 'category' => $category, 'spent_on' => $date, 'note' => trim(mb_substr(strip_tags((string) ($params['note'] ?? '')), 0, 200)), 'vat' => $vat, 'slip' => $slip];
    }
}
