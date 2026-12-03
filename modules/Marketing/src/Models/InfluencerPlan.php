<?php

declare(strict_types=1);

namespace Wurk\Marketing\Models;

use Illuminate\Database\Eloquent\Model;
use Wurk\Tenancy\Contracts\CentralModel;

/**
 * An influencer plan (Sprint 69): never shown publicly — influencers see and choose it in their own back office.
 *
 * @property string $key
 * @property string $name
 * @property int $monthly_cents
 * @property int $businesses
 * @property int $samples
 * @property bool $verified
 * @property bool $featured
 * @property bool $can_apply
 * @property bool $team
 * @property bool $active
 * @property int $display_order
 */
final class InfluencerPlan extends Model implements CentralModel
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['monthly_cents' => 'integer', 'businesses' => 'integer', 'samples' => 'integer', 'verified' => 'boolean', 'featured' => 'boolean',
            'can_apply' => 'boolean', 'team' => 'boolean', 'active' => 'boolean', 'display_order' => 'integer'];
    }
}
