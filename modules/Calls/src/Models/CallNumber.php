<?php

declare(strict_types=1);

namespace Wurk\Calls\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wurk\Tenancy\Contracts\CentralModel;

/**
 * One of WURK's numbers and the business it answers for (Sprint 35).
 *
 * @property string $number
 * @property string|null $tenant_id
 * @property string $provider
 * @property Carbon|null $assigned_at
 */
final class CallNumber extends Model implements CentralModel
{
    protected $primaryKey = 'number';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['assigned_at' => 'datetime'];
    }
}
