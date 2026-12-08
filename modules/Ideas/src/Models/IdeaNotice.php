<?php

declare(strict_types=1);

namespace Wurk\Ideas\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Wurk\Tenancy\Contracts\CentralModel;

/**
 * A thank-you pop-up for everyone in a business's back office (Sprint 102): an idea answered, planned, live, or credits
 * paid. Each person dismisses it for themselves.
 *
 * @property string $id
 * @property string $tenant_id
 * @property string|null $theme_id
 * @property string $kind
 * @property string $title
 * @property string $body
 * @property Carbon|null $created_at
 */
final class IdeaNotice extends Model implements CentralModel
{
    use HasUlids;

    protected $guarded = [];
}
