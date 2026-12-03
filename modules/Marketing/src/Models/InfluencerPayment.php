<?php

declare(strict_types=1);

namespace Wurk\Marketing\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wurk\Tenancy\Contracts\CentralModel;

/**
 * An influencer paying WURK for a plan (Sprint 69).
 *
 * @property string $id
 * @property string $influencer_id
 * @property string $reference
 * @property string $plan
 * @property int $months
 * @property int $amount_cents
 * @property string $provider
 * @property string $status pending | paid | failed
 * @property Carbon|null $paid_at
 * @property Carbon|null $plan_until
 * @property Carbon $created_at
 */
final class InfluencerPayment extends Model implements CentralModel
{
    use HasUlids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['months' => 'integer', 'amount_cents' => 'integer', 'paid_at' => 'datetime', 'plan_until' => 'datetime'];
    }
}
