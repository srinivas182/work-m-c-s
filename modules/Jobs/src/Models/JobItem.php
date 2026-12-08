<?php

declare(strict_types=1);

namespace Wurk\Jobs\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Wurk\Tenancy\Contracts\BelongsToTenant;

/**
 * A line on a job's quote (Sprint 103): labour or a part, approved or declined by the customer.
 *
 * @property string $id
 * @property string $job_id
 * @property string $kind
 * @property string $description
 * @property string $quantity
 * @property int $unit_cents
 * @property string $status
 * @property Carbon|null $decided_at
 * @property int $position
 */
final class JobItem extends Model
{
    use BelongsToTenant, HasUlids;

    protected $table = 'work_job_items';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['unit_cents' => 'integer', 'decided_at' => 'datetime', 'position' => 'integer'];
    }

    public function totalCents(): int
    {
        return (int) round((float) $this->quantity * $this->unit_cents);
    }
}
