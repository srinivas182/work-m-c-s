<?php

declare(strict_types=1);

namespace Wurk\Jobs\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Wurk\Tenancy\Contracts\BelongsToTenant;

/**
 * A job card (Sprint 103): one piece of work for a customer.
 *
 * @property string $id
 * @property string $tenant_id
 * @property string|null $branch_id
 * @property int $number
 * @property string|null $contact_id
 * @property string $customer_name
 * @property string|null $customer_phone
 * @property string|null $customer_email
 * @property string $kind
 * @property string $subject
 * @property array<string, string>|null $details
 * @property string $problem
 * @property string $source
 * @property string $stage
 * @property string|null $assigned_to
 * @property Carbon|null $ready_by
 * @property string $quote_status
 * @property Carbon|null $quote_sent_at
 * @property string|null $invoice_id
 * @property Carbon|null $late_warned_at
 * @property Carbon|null $closed_at
 * @property Carbon|null $quote_reminded_at
 * @property Carbon|null $followed_up_at
 * @property Carbon|null $ready_at
 * @property string|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
final class Job extends Model
{
    use BelongsToTenant, HasUlids;

    protected $table = 'work_jobs';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['details' => 'array', 'ready_by' => 'datetime', 'quote_sent_at' => 'datetime', 'late_warned_at' => 'datetime', 'closed_at' => 'datetime', 'quote_reminded_at' => 'datetime', 'followed_up_at' => 'datetime', 'ready_at' => 'datetime', 'number' => 'integer'];
    }

    public function label(): string
    {
        return 'JOB-'.str_pad((string) $this->number, 4, '0', STR_PAD_LEFT);
    }

    /** @return HasMany<JobItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(JobItem::class)->orderBy('position')->orderBy('created_at');
    }

    /** @return HasMany<JobEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(JobEvent::class)->orderBy('created_at')->orderBy('id');
    }
}
