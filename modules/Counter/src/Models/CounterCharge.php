<?php

declare(strict_types=1);

namespace Wurk\Counter\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wurk\Tenancy\Contracts\BelongsToTenant;

/**
 * One QR code shown at the counter for an exact amount (Sprint 40).
 *
 * @property string $id
 * @property string $tenant_id
 * @property string $reference
 * @property string $provider
 * @property int $amount_cents
 * @property string $status
 * @property string $code
 * @property string|null $provider_ref
 * @property string|null $branch_id
 * @property string|null $created_by
 * @property string|null $claimed_type
 * @property string|null $claimed_id
 * @property Carbon|null $paid_at
 * @property Carbon $created_at
 */
final class CounterCharge extends Model
{
    use BelongsToTenant, HasUlids;

    protected $table = 'counter_charges';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['amount_cents' => 'integer', 'paid_at' => 'datetime'];
    }
}
