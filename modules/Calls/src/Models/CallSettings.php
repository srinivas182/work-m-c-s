<?php

declare(strict_types=1);

namespace Wurk\Calls\Models;

use Illuminate\Database\Eloquent\Model;
use Wurk\Tenancy\Contracts\BelongsToTenant;

/**
 * How missed calls are handled (Sprint 35).
 *
 * @property string $tenant_id
 * @property bool $follow_up
 * @property bool $voicemail
 * @property string|null $greeting
 */
final class CallSettings extends Model
{
    use BelongsToTenant;

    protected $table = 'call_settings';

    protected $primaryKey = 'tenant_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['follow_up' => 'boolean', 'voicemail' => 'boolean'];
    }
}
