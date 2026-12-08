<?php

declare(strict_types=1);

namespace Wurk\Ideas\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Wurk\Tenancy\Contracts\CentralModel;

/**
 * What one owner asked for (Sprint 102), in their words, with the industry and template their site was set up with.
 *
 * @property string $id
 * @property string|null $tenant_id
 * @property string $source
 * @property string|null $identity_id
 * @property string|null $category_key
 * @property string|null $template_key
 * @property string $area
 * @property string $need
 * @property string|null $why
 * @property array<string, string>|null $answers
 * @property bool $may_name
 * @property string $name_as
 * @property string|null $theme_id
 * @property string|null $matched_by
 * @property string $state
 * @property string|null $reply
 * @property Carbon|null $replied_at
 * @property string|null $follow_up_of
 * @property Carbon|null $created_at
 * @property-read IdeaTheme|null $theme
 */
final class Idea extends Model implements CentralModel
{
    use HasUlids;

    public const AREAS = ['website', 'bookings', 'shop', 'payments', 'marketing', 'other'];

    protected $guarded = [];

    protected $attributes = ['state' => 'open', 'source' => 'owner'];

    protected function casts(): array
    {
        return ['answers' => 'array', 'may_name' => 'boolean', 'replied_at' => 'datetime'];
    }

    /** @return BelongsTo<IdeaTheme, $this> */
    public function theme(): BelongsTo
    {
        return $this->belongsTo(IdeaTheme::class, 'theme_id');
    }
}
