<?php

declare(strict_types=1);

namespace Wurk\Counter\Models;

use Illuminate\Database\Eloquent\Model;
use Wurk\Tenancy\Contracts\BelongsToTenant;

/**
 * The business's own QR and card accounts (Sprint 40). Keys are encrypted and never sent back to the browser.
 *
 * @property string $tenant_id
 * @property string|null $snapscan_code
 * @property string|null $snapscan_key
 * @property int|null $zapper_merchant_id
 * @property int|null $zapper_site_id
 * @property string|null $zapper_token
 * @property string|null $tap_partner
 */
final class CounterSettings extends Model
{
    use BelongsToTenant;

    protected $table = 'counter_settings';

    protected $primaryKey = 'tenant_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected $hidden = ['snapscan_key', 'zapper_token'];

    protected function casts(): array
    {
        return ['snapscan_key' => 'encrypted', 'zapper_token' => 'encrypted', 'zapper_merchant_id' => 'integer', 'zapper_site_id' => 'integer'];
    }
}
