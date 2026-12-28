<?php

declare(strict_types=1);

namespace Wurk\Agents\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Wurk\Tenancy\Contracts\CentralModel;

/**
 * A ready-made post agents share (Sprint 132): an image and a caption, where {link} becomes the agent's own link.
 * "businesses" posts bring businesses to WURK; "agents" posts invite people to join the agent's team.
 *
 * @property string $id
 * @property string $title
 * @property string $caption
 * @property string|null $image_path
 * @property string $audience
 * @property string $tab
 * @property string|null $industry_group
 * @property list<string>|null $industries
 * @property array<string, mixed>|null $design
 * @property string|null $reply
 * @property string|null $seed_key
 * @property bool $published
 * @property int $position
 */
final class AgentPost extends Model implements CentralModel
{
    use HasUlids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['published' => 'boolean', 'position' => 'integer', 'industries' => 'array', 'design' => 'array'];
    }
}
