<?php

declare(strict_types=1);

namespace Wurk\Ai\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Wurk\Tenancy\Contracts\BelongsToTenant;

/**
 * Sprint 84: one thing WURK AI always keeps to for this business.
 *
 * @property string $id
 * @property string $tenant_id
 * @property string $rule
 * @property string|null $added_by
 */
final class HouseRule extends Model
{
    use BelongsToTenant;
    use HasUlids;

    protected $table = 'assistant_rules';

    protected $guarded = [];
}
