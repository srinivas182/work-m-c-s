<?php

declare(strict_types=1);

namespace Wurk\Marketing\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wurk\Tenancy\Contracts\CentralModel;

/**
 * Sprint 77: a paid collaboration between a business and a creator (see CreatorCollaborations for the steps).
 *
 * @property string $id
 * @property string $influencer_id
 * @property string $tenant_id
 * @property string $business_name
 * @property string $title
 * @property string $deliverables
 * @property string $brief
 * @property Carbon $due_on
 * @property int $price_cents
 * @property int|null $counter_cents
 * @property string|null $counter_note
 * @property int $fee_bp
 * @property string $status
 * @property string|null $reference
 * @property string|null $provider
 * @property list<array{url: string}>|null $delivery
 * @property string|null $delivery_note
 * @property string|null $changes_asked
 * @property string|null $problem
 * @property string|null $payout_reference
 * @property Carbon|null $funded_at
 * @property Carbon|null $delivered_at
 * @property Carbon|null $approved_at
 * @property Carbon|null $paid_out_at
 * @property Carbon $created_at
 */
final class Collaboration extends Model implements CentralModel
{
    use HasUlids;

    protected $table = 'creator_collaborations';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'price_cents' => 'integer', 'counter_cents' => 'integer', 'fee_bp' => 'integer', 'delivery' => 'array',
            'funded_at' => 'datetime', 'delivered_at' => 'datetime', 'approved_at' => 'datetime', 'paid_out_at' => 'datetime'];
    }

    /** What the creator receives: the price less WURK's fee. */
    public function payoutCents(): int
    {
        return $this->price_cents - $this->feeCents();
    }

    public function feeCents(): int
    {
        return intdiv($this->price_cents * $this->fee_bp + 5000, 10000);
    }

    /** utm_source on the business's link the creator shares: website analytics count its visitors and bookings. */
    public function source(): string
    {
        return 'creator-'.mb_substr((string) Influencer::query()->whereKey($this->influencer_id)->value('slug'), 0, 50);
    }
}
