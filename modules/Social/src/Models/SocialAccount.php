<?php

declare(strict_types=1);

namespace Wurk\Social\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wurk\Tenancy\Contracts\BelongsToTenant;

/**
 * The business's Facebook Page and Instagram account, and its posting plan (Sprint 33).
 *
 * @property string $tenant_id
 * @property string|null $page_token
 * @property string|null $page_id
 * @property string|null $page_name
 * @property string|null $ig_user_id
 * @property string|null $ig_username
 * @property Carbon|null $connected_at
 * @property array{tone?: string, goals?: string, per_week?: int, auto_approve?: bool}|null $plan
 */
final class SocialAccount extends Model
{
    use BelongsToTenant;

    public $incrementing = false;

    protected $primaryKey = 'tenant_id';

    protected $keyType = 'string';

    protected $guarded = [];

    protected $hidden = ['page_token'];

    protected function casts(): array
    {
        return ['page_token' => 'encrypted', 'connected_at' => 'datetime', 'plan' => 'array'];
    }
}
