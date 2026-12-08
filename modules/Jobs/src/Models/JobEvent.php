<?php

declare(strict_types=1);

namespace Wurk\Jobs\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Wurk\Tenancy\Contracts\BelongsToTenant;

/**
 * Something that happened on a job (Sprint 103). Those the customer sees make the timeline on their job page.
 *
 * @property string $id
 * @property string $job_id
 * @property string $type
 * @property bool $from_customer
 * @property bool $customer_sees
 * @property string|null $by
 * @property string|null $body
 * @property array<string, mixed>|null $data
 * @property Carbon $created_at
 */
final class JobEvent extends Model
{
    use BelongsToTenant, HasUlids;

    public const UPDATED_AT = null;

    protected $table = 'work_job_events';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['from_customer' => 'boolean', 'customer_sees' => 'boolean', 'data' => 'array', 'created_at' => 'datetime'];
    }
}
