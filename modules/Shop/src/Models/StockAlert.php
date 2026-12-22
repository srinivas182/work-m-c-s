<?php

declare(strict_types=1);

namespace Wurk\Shop\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wurk\Tenancy\Contracts\BelongsToTenant;

/**
 * "Tell me when it's back" (123.5): a shopper's email or number for one sold-out choice. Told once, then kept for the
 * owner's counts ("3 people waiting").
 *
 * @property string $id
 * @property string $tenant_id
 * @property string $variant_id
 * @property string|null $email
 * @property string|null $phone
 * @property Carbon|null $notified_at
 * @property Carbon|null $created_at
 */
final class StockAlert extends Model
{
    use BelongsToTenant;
    use HasUlids;

    protected $table = 'shop_stock_alerts';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['notified_at' => 'datetime'];
    }
}
