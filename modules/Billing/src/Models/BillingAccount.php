<?php

declare(strict_types=1);

namespace Wurk\Billing\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wurk\Tenancy\Contracts\CentralModel;

/**
 * @property string $tenant_id
 * @property string $billing_email
 * @property string|null $billing_phone
 * @property string|null $address
 * @property string|null $billing_name
 * @property string|null $vat_number
 * @property string|null $default_method_id
 * @property string $collection_method
 * @property string|null $default_mandate_id
 * @property bool $auto_top_up
 * @property string|null $auto_top_up_pack_id
 * @property int|null $auto_top_up_cap_cents
 * @property bool $usage_summary
 * @property string|null $usage_summary_for
 * @property string|null $prepaid_charged_on pay as you go: the last day taken from credits (Y-m-d)
 * @property string|null $prepaid_ran_out_on the day credits ran out (Y-m-d)
 * @property int|null $prepaid_warned_days the last "N days left" warning sent
 * @property Carbon|null $eft_sent_at when the owner last said they paid WURK by EFT (Sprint 90)
 * @property int|null $eft_sent_cents how much they said they paid
 */
final class BillingAccount extends Model implements CentralModel
{
    protected $primaryKey = 'tenant_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['auto_top_up' => 'boolean', 'auto_top_up_cap_cents' => 'integer', 'usage_summary' => 'boolean', 'prepaid_warned_days' => 'integer', 'eft_sent_at' => 'datetime', 'eft_sent_cents' => 'integer'];
    }
}
