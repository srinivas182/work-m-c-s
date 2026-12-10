<?php

declare(strict_types=1);

namespace Wurk\Payments\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Wurk\Payments\Contracts\PaymentMethodsChanged;
use Wurk\Tenancy\Contracts\BelongsToTenant;

/**
 * @property string $id
 * @property string $tenant_id
 * @property string $provider
 * @property string $mode
 * @property array<string, string> $credentials the current mode's keys (read-only)
 * @property array<string, string>|null $test_credentials
 * @property array<string, string>|null $live_credentials
 * @property string|null $webhook_secret
 * @property string|null $webhook_id
 * @property string|null $label
 * @property bool $active
 * @property string|null $branch_id
 * @property array<string, mixed>|null $options settings that aren't secret (Paystack: the channels customers see)
 */
final class PaymentAccount extends Model
{
    use BelongsToTenant;
    use HasPaymentKeys;
    use HasUlids;

    protected $guarded = [];

    protected static function booted(): void
    {
        // Sprint 107: how customers can pay changed, so the website's Add to cart and deposits follow at once.
        $changed = fn (self $account) => event(new PaymentMethodsChanged($account->tenant_id));
        self::saved($changed);
        self::deleted($changed);
    }

    protected $hidden = ['test_credentials', 'live_credentials', 'webhook_secret'];

    protected function casts(): array
    {
        return ['test_credentials' => 'encrypted:array', 'live_credentials' => 'encrypted:array', 'webhook_secret' => 'encrypted', 'active' => 'boolean', 'options' => 'array'];
    }
}
