<?php

declare(strict_types=1);

namespace Wurk\Website\Support;

use Wurk\Platform\Contracts\SitePhotos;
use Wurk\Website\Models\SiteAsset;

/** The business's uploaded and generated photos, for social posts (Sprint 33). */
final readonly class MediaPhotos implements SitePhotos
{
    public function __construct(private SiteAssets $assets) {}

    public function list(int $limit = 60): array
    {
        return array_values(SiteAsset::query()->where('kind', 'photo')->latest()->limit($limit)->get()
            ->map(fn (SiteAsset $a) => ['url' => $this->assets->photo($a)['src'], 'alt' => (string) ($a->description ?? $a->name)])->all());
    }
}
