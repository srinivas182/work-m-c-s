<?php

declare(strict_types=1);

namespace Wurk\Growth\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Wurk\Tenancy\Contracts\CentralModel;

/**
 * A lender or funder WURK has vetted (Sprint 39). WURK earns `fee_bp` of what it funds, never interest.
 *
 * @property string $id
 * @property string $name
 * @property string $kind
 * @property string $blurb
 * @property string|null $ncr_number
 * @property int $min_months
 * @property int $min_monthly_cents
 * @property int|null $max_amount_cents
 * @property int $fee_bp
 * @property string $email
 * @property string|null $website
 * @property bool $active
 */
final class FundingPartner extends Model implements CentralModel
{
    use HasUlids;

    public const KINDS = ['cash_advance' => 'Cash advance (paid back from card sales)', 'loan' => 'Business loan', 'asset_finance' => 'Equipment finance',
        'invoice_finance' => 'Invoice finance'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'min_months' => 'integer', 'min_monthly_cents' => 'integer', 'max_amount_cents' => 'integer', 'fee_bp' => 'integer'];
    }
}
