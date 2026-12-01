<?php

declare(strict_types=1);

namespace Wurk\Marketing\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wurk\Tenancy\Contracts\CentralModel;

/**
 * A business in the WURK Directory (Sprint 34).
 *
 * @property string $tenant_id
 * @property string $handle
 * @property string $name
 * @property string|null $trade
 * @property string|null $summary
 * @property string|null $suburb
 * @property string|null $city
 * @property string|null $phone
 * @property string|null $whatsapp
 * @property string $website
 * @property string|null $photo
 * @property list<array{name: string, price: int, from: bool}>|null $services
 * @property string|null $search
 * @property string|null $rating
 * @property int $reviews
 * @property bool $bookable
 * @property Carbon|null $next_slot
 * @property bool $listed
 * @property bool $visible
 * @property bool $owner_set
 * @property Carbon|null $refreshed_at
 */
final class Listing extends Model implements CentralModel
{
    protected $table = 'directory_listings';

    protected $primaryKey = 'tenant_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['services' => 'array', 'reviews' => 'integer', 'bookable' => 'boolean', 'next_slot' => 'datetime', 'listed' => 'boolean', 'visible' => 'boolean', 'owner_set' => 'boolean', 'refreshed_at' => 'datetime'];
    }
}
