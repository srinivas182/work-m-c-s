<?php

declare(strict_types=1);

namespace Wurk\Regulars\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Wurk\Tenancy\Contracts\BelongsToTenant;

/**
 * Sprint 36: see the `regulars_payments` table.
 *
 * @property string $id
 * @property string $member_id
 * @property int $cents
 * @property string $status pending | paid
 */
final class MemberPayment extends Model
{
    use BelongsToTenant, HasUlids;

    protected $table = 'regulars_payments';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['cents' => 'integer'];
    }
}
