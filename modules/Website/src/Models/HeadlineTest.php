<?php

declare(strict_types=1);

namespace Wurk\Website\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wurk\Tenancy\Contracts\CentralModel;

/**
 * Sprint 137: one headline test on a business's home page hero.
 *
 * @property string $id
 * @property string $tenant_id
 * @property string $page_id
 * @property string $block_id
 * @property array{heading: string, text: string, primaryLabel: string} $a
 * @property array{heading: string, text: string, primaryLabel: string} $b
 * @property string $status running | won_a | won_b | no_winner | stopped
 * @property int $views_a
 * @property int $views_b
 * @property int $leads_a
 * @property int $leads_b
 * @property string|null $started_by
 * @property Carbon $started_at
 * @property Carbon|null $ended_at
 * @property bool $applied
 */
final class HeadlineTest extends Model implements CentralModel
{
    use HasUlids;

    protected $table = 'website_headline_tests';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['a' => 'array', 'b' => 'array', 'started_at' => 'datetime', 'ended_at' => 'datetime', 'applied' => 'boolean',
            'views_a' => 'integer', 'views_b' => 'integer', 'leads_a' => 'integer', 'leads_b' => 'integer'];
    }
}
