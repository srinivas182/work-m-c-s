<?php

declare(strict_types=1);

namespace Wurk\Ideas\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Wurk\Tenancy\Contracts\CentralModel;

/**
 * Credits owed to a business for an idea that shipped (Sprint 102): the first to ask gets more. Paid by HQ.
 *
 * @property string $id
 * @property string $theme_id
 * @property string $idea_id
 * @property string $tenant_id
 * @property string $kind
 * @property int $credits
 * @property string $status
 * @property string|null $note
 * @property Carbon|null $paid_at
 * @property string|null $paid_by
 * @property-read IdeaTheme $theme
 */
final class IdeaReward extends Model implements CentralModel
{
    use HasUlids;

    protected $guarded = [];

    protected $attributes = ['status' => 'owed'];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'credits' => 'integer'];
    }

    /** @return BelongsTo<IdeaTheme, $this> */
    public function theme(): BelongsTo
    {
        return $this->belongsTo(IdeaTheme::class, 'theme_id');
    }
}
