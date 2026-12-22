<?php

declare(strict_types=1);

namespace Wurk\Shop\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wurk\Tenancy\Contracts\BelongsToTenant;

/**
 * A shopper's cart, saved once they give their details at checkout (124.1): what's in it, who they are, whether they
 * asked to be reminded, the reminders sent, and the order that brought them back.
 *
 * @property string $id
 * @property string $tenant_id
 * @property string $token
 * @property list<array{variant: string, quantity: int}> $lines
 * @property string|null $name
 * @property string|null $email
 * @property string|null $phone
 * @property bool $remind
 * @property int $subtotal_cents
 * @property string|null $source
 * @property int $reminders_sent
 * @property Carbon|null $last_reminded_at
 * @property string|null $coupon_code
 * @property string|null $order_id
 * @property bool $recovered
 * @property Carbon|null $stopped_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class Cart extends Model
{
    use BelongsToTenant;
    use HasUlids;

    protected $table = 'shop_carts';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['lines' => 'array', 'remind' => 'boolean', 'recovered' => 'boolean', 'subtotal_cents' => 'integer', 'reminders_sent' => 'integer',
            'last_reminded_at' => 'datetime', 'stopped_at' => 'datetime'];
    }
}
