<?php

declare(strict_types=1);

namespace Wurk\Growth\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Wurk\Tenancy\Contracts\CentralModel;

/**
 * A business asking one partner for funding, with its consent and exactly what was shared (Sprint 39).
 *
 * @property string $id
 * @property string $tenant_id
 * @property string $partner_id
 * @property string $identity_id
 * @property int $amount_cents
 * @property string $purpose
 * @property array<string, mixed> $snapshot
 * @property string $consent
 * @property Carbon $consented_at
 * @property string $status
 * @property int|null $funded_cents
 * @property int|null $fee_cents
 * @property string|null $note
 * @property Carbon $created_at
 * @property-read FundingPartner|null $partner
 */
final class FundingRequest extends Model implements CentralModel
{
    use HasUlids;

    public const STATUSES = ['sent', 'contacted', 'approved', 'funded', 'declined', 'withdrawn'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['snapshot' => 'array', 'consented_at' => 'datetime', 'amount_cents' => 'integer', 'funded_cents' => 'integer', 'fee_cents' => 'integer'];
    }

    /** @return BelongsTo<FundingPartner, $this> */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(FundingPartner::class, 'partner_id');
    }
}
