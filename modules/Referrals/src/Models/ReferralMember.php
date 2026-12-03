<?php

declare(strict_types=1);

namespace Wurk\Referrals\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wurk\Tenancy\Contracts\BelongsToTenant;

/**
 * @property string $id
 * @property string $contact_id
 * @property string $code
 * @property string|null $referrer_id
 * @property Carbon|null $referred_at
 * @property Carbon $created_at
 * @property string $kind customer | staff | affiliate | partner (Sprint 68)
 * @property string $status active | pending | paused
 * @property int|null $rate_bp
 * @property int|null $new_customer_cents
 * @property string|null $business_name
 * @property array<string, mixed>|null $application
 * @property Carbon|null $approved_at
 */
final class ReferralMember extends Model
{
    use BelongsToTenant, HasUlids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['referred_at' => 'datetime', 'application' => 'array', 'approved_at' => 'datetime', 'rate_bp' => 'integer', 'new_customer_cents' => 'integer'];
    }

    public const KINDS = ['customer', 'staff', 'affiliate', 'partner'];

    /** Whether they earn now: an affiliate waiting for approval, or paused, earns nothing. */
    public function earns(): bool
    {
        return ($this->status ?? 'active') === 'active';
    }
}
