<?php

declare(strict_types=1);

namespace Wurk\Marketing\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wurk\Tenancy\Contracts\CentralModel;

/**
 * An influencer in WURK's influencer directory (Sprint 69).
 *
 * @property string $id
 * @property string $slug
 * @property string|null $identity_id
 * @property string $name
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $photo
 * @property string|null $bio
 * @property string|null $city
 * @property string|null $suburb
 * @property list<string>|null $niches
 * @property list<array{platform: string, handle: string, url: string, followers: int}>|null $platforms
 * @property list<string>|null $languages
 * @property string|null $rates
 * @property list<array{url: string, caption: string}>|null $samples
 * @property array<string, string>|null $payout
 * @property string $plan
 * @property Carbon|null $plan_until
 * @property string|null $plan_requested
 * @property Carbon|null $plan_reminded_for
 * @property string $status draft | live | paused
 * @property bool $verified
 * @property bool $sample
 * @property Carbon|null $approved_at
 * @property Carbon $created_at
 */
final class Influencer extends Model implements CentralModel
{
    use HasUlids;

    protected $guarded = [];

    public const NICHES = ['beauty', 'hair', 'fashion', 'food', 'fitness', 'health', 'kids', 'family', 'events', 'weddings', 'cars', 'home', 'business', 'faith', 'comedy', 'music', 'travel', 'tech'];

    public const PLATFORMS = ['instagram', 'tiktok', 'facebook', 'youtube', 'x', 'whatsapp'];

    protected function casts(): array
    {
        return ['niches' => 'array', 'platforms' => 'array', 'languages' => 'array', 'samples' => 'array', 'payout' => 'encrypted:array',
            'plan_until' => 'datetime', 'plan_reminded_for' => 'datetime', 'verified' => 'boolean', 'sample' => 'boolean', 'approved_at' => 'datetime'];
    }

    /**
     * What a profile still needs before HQ can approve it (empty = 100% complete).
     *
     * @return list<string>
     */
    public function missing(): array
    {
        return array_values(array_filter([
            ($this->photo === null || $this->photo === '') && ! $this->sample ? 'a photo' : null, // samples show initials, never a real person's face
            mb_strlen(trim((string) $this->bio)) < 40 ? 'a short bio (at least 40 characters)' : null,
            $this->city === null || $this->city === '' ? 'their town' : null,
            ($this->niches ?? []) === [] ? 'what they post about' : null,
            ($this->platforms ?? []) === [] ? 'at least one platform with followers' : null,
            count($this->samples ?? []) < 3 && ! $this->sample ? 'three samples of their work' : null,
            ($this->payout ?? []) === [] && ! $this->sample ? 'payout details' : null,
        ]));
    }

    /** How complete the profile is, as a percentage (seven parts). */
    public function completeness(): int
    {
        return (int) round((7 - count($this->missing())) / 7 * 100);
    }

    public function followers(): int
    {
        return (int) array_sum(array_map(fn ($p) => (int) ($p['followers'] ?? 0), $this->platforms ?? []));
    }
}
