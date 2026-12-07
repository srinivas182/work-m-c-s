<?php

declare(strict_types=1);

namespace Wurk\Crm\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Customers' birthdays (Sprint 89): day and month only. Whose birthday falls in the coming days — only those who agreed
 * to hear from the business, since a birthday treat is marketing. 29 February is celebrated on 28 February in other years.
 */
final readonly class Birthdays
{
    public function __construct(private TenantContext $context) {}

    public static function valid(int $month, int $day): bool
    {
        return $month >= 1 && $month <= 12 && $day >= 1 && checkdate($month, $day, 2028); // 2028: a leap year, so 29 Feb counts
    }

    /** Whether any customer has a birthday on their record. */
    public function any(): bool
    {
        return DB::connection($this->context->connectionName())->table('contacts')->where('tenant_id', $this->context->id())->whereNull('deleted_at')->whereNotNull('birth_month')->exists();
    }

    /**
     * The (month, day) pairs from today for `$days` days, in the business's time.
     *
     * @return list<array{0: int, 1: int}>
     */
    public function window(int $days, ?CarbonImmutable $from = null): array
    {
        $from ??= CarbonImmutable::now($this->context->current()->timezone());
        $out = [];
        for ($i = 0; $i < $days; $i++) {
            $d = $from->startOfDay()->addDays($i);
            $out[] = [$d->month, $d->day];
            if ($d->month === 2 && $d->day === 28 && ! $d->isLeapYear()) {
                $out[] = [2, 29];
            }
        }

        return $out;
    }

    /**
     * Customers who agreed to marketing and have a birthday in the coming days.
     *
     * @return list<array{id: string, name: string, month: int, day: int}>
     */
    public function upcoming(int $days = 7, ?CarbonImmutable $from = null): array
    {
        $pairs = $this->window($days, $from);
        $q = DB::connection($this->context->connectionName())->table('contacts')->where('tenant_id', $this->context->id())->whereNull('deleted_at')
            ->whereNotNull('marketing_consent_at')->whereNotNull('birth_month')
            ->where(function ($q) use ($pairs): void {
                foreach ($pairs as [$m, $d]) {
                    $q->orWhere(fn ($w) => $w->where('birth_month', $m)->where('birth_day', $d));
                }
            });

        return array_values($q->orderBy('birth_month')->orderBy('birth_day')->get(['id', 'name', 'birth_month', 'birth_day'])
            ->map(fn ($c) => ['id' => (string) $c->id, 'name' => (string) $c->name, 'month' => (int) $c->birth_month, 'day' => (int) $c->birth_day])->all());
    }
}
