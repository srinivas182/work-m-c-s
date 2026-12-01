<?php

declare(strict_types=1);

namespace Wurk\Social\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wurk\Tenancy\Contracts\BelongsToTenant;

/**
 * One post on the calendar (Sprint 33).
 *
 * @property string $id
 * @property string $tenant_id
 * @property Carbon $scheduled_at
 * @property list<string> $channels facebook | instagram
 * @property string $caption
 * @property string|null $image_url
 * @property string|null $image_idea
 * @property string $kind post | reel
 * @property string $status draft | approved | published | failed
 * @property array<string, array{id?: string, error?: string}>|null $results
 * @property Carbon|null $published_at
 */
final class SocialPost extends Model
{
    use BelongsToTenant, HasUlids;

    public const CHANNELS = ['facebook', 'instagram'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'channels' => 'array', 'results' => 'array', 'published_at' => 'datetime'];
    }
}
