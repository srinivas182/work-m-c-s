<?php

declare(strict_types=1);

namespace Wurk\Reviews\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wurk\Tenancy\Contracts\BelongsToTenant;

/**
 * The business's own Google connection and the Business Profile listing it manages (Sprint 31).
 *
 * @property string $tenant_id
 * @property string|null $access_token
 * @property string|null $refresh_token
 * @property Carbon|null $expires_at
 * @property string|null $account_label
 * @property string|null $account accounts/123
 * @property string|null $location locations/456
 * @property string|null $title
 * @property string|null $place_id
 * @property string|null $verification verified | pending | unverified
 * @property Carbon|null $reviews_synced_at
 * @property Carbon|null $checked_at
 */
final class GoogleProfile extends Model
{
    use BelongsToTenant;

    public $incrementing = false;

    protected $primaryKey = 'tenant_id';

    protected $keyType = 'string';

    protected $guarded = [];

    protected $hidden = ['access_token', 'refresh_token'];

    protected function casts(): array
    {
        return ['access_token' => 'encrypted', 'refresh_token' => 'encrypted', 'expires_at' => 'datetime', 'reviews_synced_at' => 'datetime', 'checked_at' => 'datetime'];
    }
}
