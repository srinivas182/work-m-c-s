<?php

declare(strict_types=1);

namespace Wurk\Ideas\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Wurk\Tenancy\Contracts\CentralModel;

/**
 * One numbered idea (Sprint 102): what owners asked for, grouped by HQ (or Ask WURK) into a single need.
 *
 * @property string $id
 * @property string $code
 * @property string $title
 * @property string|null $summary
 * @property string|null $how_it_works
 * @property string|null $category_key
 * @property string $area
 * @property string $status
 * @property string|null $live_in
 * @property Carbon|null $live_at
 * @property Carbon|null $created_at
 */
final class IdeaTheme extends Model implements CentralModel
{
    use HasUlids;

    public const STATUSES = ['new', 'planned', 'building', 'live', 'declined'];

    protected $guarded = [];

    protected $attributes = ['status' => 'new', 'area' => 'other'];

    protected function casts(): array
    {
        return ['live_at' => 'datetime'];
    }

    /** @return HasMany<Idea, $this> */
    public function ideas(): HasMany
    {
        return $this->hasMany(Idea::class, 'theme_id');
    }
}
