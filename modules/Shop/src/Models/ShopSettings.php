<?php

declare(strict_types=1);

namespace Wurk\Shop\Models;

use Illuminate\Database\Eloquent\Model;
use Wurk\Tenancy\Contracts\BelongsToTenant;

/**
 * @property string $tenant_id
 * @property bool $collection_enabled
 * @property string|null $collection_address
 * @property bool $delivery_enabled
 * @property int $delivery_fee_cents
 * @property string|null $delivery_note
 * @property bool $offline_enabled
 * @property string|null $offline_instructions
 * @property int $offline_hold_hours
 * @property int $next_order_number
 * @property string|null $ships_from_branch_id
 * @property bool $cart_reminders 124.2: remind shoppers who agreed about the cart they left
 * @property int|null $cart_coupon_percent 124.2: the last reminder's coupon (null = WURK's default, 0 = none)
 * @property int|null $low_stock_default 117.3: running low at, for products without their own level (null: off)
 */
final class ShopSettings extends Model
{
    use BelongsToTenant;

    public $incrementing = false;

    protected $primaryKey = 'tenant_id';

    protected $keyType = 'string';

    protected $table = 'shop_settings';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['collection_enabled' => 'boolean', 'delivery_enabled' => 'boolean', 'offline_enabled' => 'boolean',
            'delivery_fee_cents' => 'integer', 'offline_hold_hours' => 'integer', 'next_order_number' => 'integer', 'cart_reminders' => 'boolean'];
    }

    /** Sprint 117.3: the level a variant counts as running low at — its own, else the shop's (3 until changed). */
    public static function lowAt(?int $own): ?int
    {
        if ($own !== null) {
            return $own;
        }
        $settings = self::query()->first();

        return $settings === null ? 3 : $settings->low_stock_default;
    }
}
