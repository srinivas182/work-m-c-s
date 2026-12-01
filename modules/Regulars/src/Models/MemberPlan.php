<?php

declare(strict_types=1);

namespace Wurk\Regulars\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Wurk\Tenancy\Contracts\BelongsToTenant;

/**
 * Sprint 36: see the `regulars_plans` table.
 *
 * @property string $id
 * @property string $kind membership | pack
 * @property string $name
 * @property string|null $description
 * @property int $price_cents
 * @property int|null $sessions
 * @property int|null $valid_days
 * @property bool $active
 */
final class MemberPlan extends Model
{
    use BelongsToTenant, HasUlids;

    protected $table = 'regulars_plans';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['price_cents' => 'integer', 'sessions' => 'integer', 'valid_days' => 'integer', 'active' => 'boolean'];
    }
}
