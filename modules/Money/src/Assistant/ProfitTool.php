<?php

declare(strict_types=1);

namespace Wurk\Money\Assistant;

use Carbon\CarbonImmutable;
use Wurk\Money\Support\MoneyBook;
use Wurk\Platform\Contracts\AssistantReadTool;
use Wurk\Platform\Contracts\AssistantRefused;
use Wurk\Platform\Money\Money;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Ask WURK (Sprint 86): "how much did I make this month?" — what came in (shop, bookings, in-store sales and paid
 * invoices, after refunds), what was spent (the expenses added, by kind), and what that leaves — as Money → Expenses shows it.
 */
final readonly class ProfitTool implements AssistantReadTool
{
    public const PERIODS = ['today', 'yesterday', 'this_week', 'last_week', 'this_month', 'last_month', 'this_year'];

    public function __construct(private MoneyBook $book, private TenantContext $context) {}

    public function name(): string
    {
        return 'profit';
    }

    public function description(): string
    {
        return 'How much the business made for a period: money in, expenses by kind, and what’s left (profit before tax). Only counts expenses that were added.';
    }

    public function parameters(): array
    {
        return ['period' => 'one of '.implode(', ', self::PERIODS).' — or leave out and give from/to', 'from' => 'first day, YYYY-MM-DD', 'to' => 'last day, YYYY-MM-DD'];
    }

    public function permission(): string
    {
        return 'money.manage';
    }

    public function entitlement(): string
    {
        return 'money';
    }

    public function read(array $params): string
    {
        $now = CarbonImmutable::now($this->context->current()->timezone());
        [$from, $to] = match ((string) ($params['period'] ?? '')) {
            'today' => [$now->startOfDay(), $now->startOfDay()->addDay()],
            'yesterday' => [$now->startOfDay()->subDay(), $now->startOfDay()],
            'this_week' => [$now->startOfWeek(), $now->startOfWeek()->addWeek()],
            'last_week' => [$now->startOfWeek()->subWeek(), $now->startOfWeek()],
            'last_month' => [$now->startOfMonth()->subMonth(), $now->startOfMonth()],
            'this_year' => [$now->startOfYear(), $now->startOfYear()->addYear()],
            'this_month' => [$now->startOfMonth(), $now->startOfMonth()->addMonth()],
            default => $this->between($params, $now),
        };
        $p = $this->book->profit($from, $to);
        $lines = ['Period: '.$from->toDateString().' to '.$to->subDay()->toDateString(), 'Money in: '.Money::format($p['took']), 'Expenses added: '.Money::format($p['spent'])];
        foreach ($p['by_category'] as $category => $cents) {
            $lines[] = '- '.(MoneyBook::CATEGORIES[$category] ?? $category).': '.Money::format($cents);
        }
        $lines[] = 'Made (before tax): '.Money::format($p['made']);
        if ($p['spent'] === 0) {
            $lines[] = 'No expenses have been added for this period, so this is everything that came in — say so.';
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function between(array $params, CarbonImmutable $now): array
    {
        $date = fn (string $key) => is_string($params[$key] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $params[$key]) === 1
            ? CarbonImmutable::parse($params[$key], $now->timezone) : null;
        $from = $date('from');
        $to = $date('to');
        if ($from === null || $to === null) {
            return [$now->startOfMonth(), $now->startOfMonth()->addMonth()];
        }
        if ($to->lt($from) || $from->diffInDays($to) > 731) {
            throw new AssistantRefused('I can look at up to two years at a time.');
        }

        return [$from, $to->addDay()];
    }
}
