<?php

declare(strict_types=1);

namespace Wurk\Calls\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wurk\Tenancy\Contracts\BelongsToTenant;

/**
 * A call that rang through to the business's WURK number (Sprint 35).
 *
 * @property string $id
 * @property string $session
 * @property string|null $caller
 * @property Carbon $started_at
 * @property int|null $seconds
 * @property string|null $followed_up whatsapp | sms | none
 * @property string|null $recording
 * @property string|null $transcript
 * @property string|null $summary
 * @property string|null $contact_id
 * @property Carbon|null $handled_at
 */
final class Call extends Model
{
    use BelongsToTenant, HasUlids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'seconds' => 'integer', 'handled_at' => 'datetime'];
    }
}
