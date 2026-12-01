<?php

declare(strict_types=1);

namespace Wurk\Billing\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wurk\Tenancy\Contracts\CentralModel;

/**
 * A yearly payment's bonus (Sprint 30b): a free .co.za domain for the year and a website built by WURK.
 *
 * @property string $id
 * @property string $tenant_id
 * @property Carbon $period_start
 * @property string|null $domain
 * @property bool $wants_build
 * @property string|null $notes
 * @property string $status waiting | requested | done
 * @property Carbon|null $requested_at
 * @property Carbon|null $done_at
 */
final class YearlyBonus extends Model implements CentralModel
{
    use HasUlids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['period_start' => 'datetime', 'wants_build' => 'boolean', 'requested_at' => 'datetime', 'done_at' => 'datetime'];
    }
}
