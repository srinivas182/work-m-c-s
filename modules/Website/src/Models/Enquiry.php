<?php

declare(strict_types=1);

namespace Wurk\Website\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wurk\Tenancy\Contracts\BelongsToTenant;

/**
 * @property string $id
 * @property string $form
 * @property string $name
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $service
 * @property string $message
 * @property Carbon $consented_at
 * @property string $ip_hash
 * @property string $status
 * @property Carbon $created_at
 * @property string|null $contact_id
 * @property string|null $lead_id
 * @property list<array{q: string, a: string}>|null $answers
 * @property Carbon|null $marketing_consent_at
 * @property Carbon|null $answered_at first answered by the business (Sprint 138)
 * @property string|null $auto_reply email | whatsapp | both — the instant reply the visitor got
 * @property Carbon|null $nudged_at when the team was reminded someone is waiting
 */
final class Enquiry extends Model
{
    use BelongsToTenant;
    use HasUlids;

    public const UPDATED_AT = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['answers' => 'array', 'consented_at' => 'datetime', 'created_at' => 'datetime', 'answered_at' => 'datetime', 'nudged_at' => 'datetime'];
    }
}
