<?php

declare(strict_types=1);

namespace Wurk\Marketing\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wurk\Tenancy\Contracts\CentralModel;

/**
 * A business asks an influencer to promote it (Sprint 69); accepted, the influencer becomes the business's partner.
 *
 * @property string $id
 * @property string $influencer_id
 * @property string $tenant_id
 * @property string $business_name
 * @property string $message
 * @property int|null $rate_bp
 * @property int|null $new_customer_cents
 * @property string $status sent | accepted | declined | withdrawn | ended
 * @property string|null $member_code
 * @property Carbon|null $answered_at
 * @property Carbon $created_at
 */
final class InfluencerRequest extends Model implements CentralModel
{
    use HasUlids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['rate_bp' => 'integer', 'new_customer_cents' => 'integer', 'answered_at' => 'datetime'];
    }
}
