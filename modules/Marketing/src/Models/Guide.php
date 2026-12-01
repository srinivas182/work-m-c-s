<?php

declare(strict_types=1);

namespace Wurk\Marketing\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wurk\Tenancy\Contracts\CentralModel;

/**
 * A guide on WURK's site (Sprint 32).
 *
 * @property string $id
 * @property string $slug
 * @property string $title
 * @property string $description
 * @property string|null $industry
 * @property string $topic
 * @property string $body plain text: "## " headings, blank-line paragraphs, "- " list items
 * @property list<array{q: string, a: string}>|null $faq
 * @property string $status draft | published | rejected
 * @property string $source ai | staff
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
final class Guide extends Model implements CentralModel
{
    use HasUlids;

    protected $table = 'marketing_guides';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['faq' => 'array', 'published_at' => 'datetime'];
    }
}
