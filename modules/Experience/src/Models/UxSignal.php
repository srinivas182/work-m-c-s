<?php

declare(strict_types=1);

namespace Wurk\Experience\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Wurk\Tenancy\Contracts\CentralModel;

/**
 * A signal from a real visit (Sprint 127): page speed, a tap's response, a save that worked or didn't, a crash.
 *
 * @property int $id
 * @property string|null $tenant_id
 * @property string $surface
 * @property string $kind
 * @property string $page
 * @property float|null $value
 * @property string $device
 * @property Carbon $created_at
 */
final class UxSignal extends Model implements CentralModel
{
    public const UPDATED_AT = null;

    protected $table = 'ux_signals';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['value' => 'float', 'created_at' => 'datetime'];
    }
}
