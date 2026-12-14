<?php

declare(strict_types=1);

namespace Wurk\Jobs\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wurk\Tenancy\Contracts\BelongsToTenant;

/**
 * A business's job settings (Sprint 103): on or off, and its own stages.
 *
 * @property string $tenant_id
 * @property bool|null $enabled
 * @property list<array{key: string, label: string, tell: bool}>|null $stages
 * @property Carbon|null $updated_at
 */
final class JobSettings extends Model
{
    use BelongsToTenant;

    protected $table = 'work_job_settings';

    protected $primaryKey = 'tenant_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'stages' => 'array'];
    }
}
