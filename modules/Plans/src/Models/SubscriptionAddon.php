<?php

declare(strict_types=1);

namespace Wurk\Plans\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wurk\Tenancy\Contracts\CentralModel;

/**
 * One module added to a business's package (Sprint 30b), at the monthly price on the day it was added.
 *
 * @property string $tenant_id
 * @property string $module_key
 * @property int $monthly_cents excl. VAT
 * @property Carbon $added_at
 * @property Carbon|null $ends_at
 */
final class SubscriptionAddon extends Model implements CentralModel
{
    public $incrementing = false;

    protected $primaryKey = 'tenant_id';

    protected $keyType = 'string';

    protected $fillable = ['tenant_id', 'module_key', 'monthly_cents', 'added_at', 'ends_at', 'added_by'];

    protected function casts(): array
    {
        return ['monthly_cents' => 'integer', 'added_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    /** Still on at $at (removed ones last until the end of the period they were paid for). */
    public function liveAt(\DateTimeInterface $at): bool
    {
        return $this->ends_at === null || $this->ends_at->greaterThan($at);
    }
}
