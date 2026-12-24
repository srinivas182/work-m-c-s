<?php

declare(strict_types=1);

namespace Wurk\Experience\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Wurk\Tenancy\Contracts\CentralModel;

/**
 * One timed task test run by WURK's team (Sprint 127), typed in by HQ.
 *
 * @property string $id
 * @property string $role
 * @property string $task
 * @property int $seconds
 * @property bool $success
 * @property bool $helped
 * @property string|null $tester
 * @property string|null $note
 * @property string $entered_by
 * @property Carbon $created_at
 */
final class UxTaskTest extends Model implements CentralModel
{
    use HasUlids;

    public const UPDATED_AT = null;

    protected $table = 'ux_task_tests';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['success' => 'boolean', 'helped' => 'boolean', 'seconds' => 'integer', 'created_at' => 'datetime'];
    }
}
