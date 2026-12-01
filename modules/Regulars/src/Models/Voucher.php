<?php

declare(strict_types=1);

namespace Wurk\Regulars\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wurk\Tenancy\Contracts\BelongsToTenant;

/**
 * Sprint 36: see the `gift_vouchers` table.
 *
 * @property string $id
 * @property string $code
 * @property int $amount_cents
 * @property int $balance_cents
 * @property string $buyer_name
 * @property string|null $buyer_email
 * @property string|null $buyer_phone
 * @property string|null $recipient_name
 * @property string|null $message
 * @property string $status pending | active | used | expired | cancelled
 * @property Carbon|null $expires_at
 * @property Carbon|null $created_at
 */
final class Voucher extends Model
{
    use BelongsToTenant, HasUlids;

    protected $table = 'gift_vouchers';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['amount_cents' => 'integer', 'balance_cents' => 'integer', 'expires_at' => 'datetime'];
    }
}
