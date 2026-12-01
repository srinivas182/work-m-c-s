<?php

declare(strict_types=1);

namespace Wurk\Regulars\Models;

use Illuminate\Database\Eloquent\Model;
use Wurk\Tenancy\Contracts\BelongsToTenant;

/**
 * Gift voucher settings (Sprint 36).
 *
 * @property bool $vouchers_on
 * @property list<int>|null $amounts cents
 */
final class RegularsSettings extends Model
{
    use BelongsToTenant;

    protected $table = 'regulars_settings';

    protected $primaryKey = 'tenant_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['vouchers_on' => 'boolean', 'amounts' => 'array'];
    }
}
