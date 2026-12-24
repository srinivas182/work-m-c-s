<?php

declare(strict_types=1);

namespace Wurk\Experience\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Wurk\Tenancy\Contracts\CentralModel;

/**
 * One person's SUS survey (Sprint 127); score null means they said "not now".
 *
 * @property string $id
 * @property string $tenant_id
 * @property string $who
 * @property string|null $role
 * @property int|null $score
 * @property list<int>|null $answers
 * @property Carbon $created_at
 */
final class UxSurvey extends Model implements CentralModel
{
    use HasUlids;

    public const UPDATED_AT = null;

    protected $table = 'ux_surveys';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['answers' => 'array', 'created_at' => 'datetime', 'score' => 'integer'];
    }
}
