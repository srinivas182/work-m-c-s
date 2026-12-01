<?php

declare(strict_types=1);

namespace Wurk\Growth\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wurk\Tenancy\Contracts\BelongsToTenant;

/**
 * One week's coaching note (Sprint 39).
 *
 * @property string $id
 * @property string $tenant_id
 * @property Carbon $week_of
 * @property list<string> $tips
 * @property array<string, mixed> $facts
 * @property int $sent_to
 * @property string|null $helpful
 */
final class CoachNote extends Model
{
    use BelongsToTenant;
    use HasUlids;

    protected $table = 'growth_coach_notes';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['week_of' => 'date', 'tips' => 'array', 'facts' => 'array', 'sent_to' => 'integer'];
    }
}
