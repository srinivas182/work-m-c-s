<?php

declare(strict_types=1);

namespace Wurk\Regulars\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Wurk\Tenancy\Contracts\BelongsToTenant;

/**
 * Sprint 36: see the `regulars_members` table.
 *
 * @property string $id
 * @property string $plan_id
 * @property string|null $contact_id
 * @property string $name
 * @property string|null $phone
 * @property string|null $email
 * @property string $status pending | active | overdue | ended
 * @property int|null $sessions_left
 * @property Carbon|null $paid_until
 * @property Carbon|null $reminded_at
 * @property-read MemberPlan|null $plan
 */
final class Member extends Model
{
    use BelongsToTenant, HasUlids;

    protected $table = 'regulars_members';

    protected $guarded = [];

    /** @return BelongsTo<MemberPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(MemberPlan::class, 'plan_id');
    }

    protected function casts(): array
    {
        return ['sessions_left' => 'integer', 'paid_until' => 'datetime', 'reminded_at' => 'datetime'];
    }
}
