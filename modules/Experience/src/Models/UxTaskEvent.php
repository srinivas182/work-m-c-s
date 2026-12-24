<?php

declare(strict_types=1);

namespace Wurk\Experience\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Wurk\Tenancy\Contracts\CentralModel;

/**
 * A key task done in a business's back office (Sprint 127), how long it took and, if answered, how easy it was.
 *
 * @property string $id
 * @property string $tenant_id
 * @property string $task
 * @property string $who
 * @property string|null $role
 * @property int|null $seconds
 * @property int|null $score
 * @property string|null $comment
 * @property Carbon|null $rated_at
 * @property Carbon $created_at
 */
final class UxTaskEvent extends Model implements CentralModel
{
    use HasUlids;

    public const UPDATED_AT = null;

    protected $table = 'ux_task_events';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['rated_at' => 'datetime', 'created_at' => 'datetime', 'seconds' => 'integer', 'score' => 'integer'];
    }
}
