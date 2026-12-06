<?php

declare(strict_types=1);

namespace Wurk\Website\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wurk\Tenancy\Contracts\CentralModel;

/**
 * Sprint 81: a page or post that goes live at a set time (one per page; a new time replaces the old).
 *
 * @property string $id
 * @property string $tenant_id
 * @property string $page_id
 * @property Carbon $publish_at
 * @property string|null $scheduled_by
 */
final class ScheduledPublish extends Model implements CentralModel
{
    use HasUlids;

    protected $table = 'website_scheduled_publishes';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['publish_at' => 'datetime'];
    }
}
