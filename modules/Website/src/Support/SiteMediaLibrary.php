<?php

declare(strict_types=1);

namespace Wurk\Website\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Contracts\MediaLibrary;
use Wurk\Website\Jobs\DescribePhoto;
use Wurk\Website\Models\SiteAsset;

/** The business's photo library — used by the website editor and, through the contract, by other modules. */
final readonly class SiteMediaLibrary implements MediaLibrary
{
    public function __construct(private SiteAssets $assets, private TenantContext $context, private Entitlements $entitlements) {}

    public function library(): array
    {
        return [
            'photos' => array_values(SiteAsset::query()->where('kind', 'photo')->latest()->limit(200)->get()
                ->map(fn (SiteAsset $a) => [...$this->assets->photo($a, (string) $a->description), 'id' => $a->id, 'name' => $a->name, 'ai' => $a->ai_generated])->all()),
            'used_mb' => round($this->assets->usedBytes() / 1048576, 1),
            'limit_mb' => (int) ($this->entitlements->limits($this->context->id())['storage_mb'] ?? 0),
        ];
    }

    public function upload(UploadedFile $file, ?string $by, string $alt = '', bool $describeNow = false): array
    {
        // 82: what the owner said about the photo is its description; otherwise WURK AI describes it (now, when asked from Ask WURK).
        $asset = $this->assets->store($file, $by, false, trim($alt) === '' ? null : $alt);
        if ($describeNow && $asset->description === null) {
            $context = app(TenantContext::class);
            $asset->update(['description' => DescribePhoto::describe($asset, $context->id(), $context->current()->displayName())]);
        }

        return $this->assets->photo($asset, $alt !== '' ? $alt : (string) ($asset->description ?? ''));
    }

    public function smallCopy(string $src): ?string
    {
        $disk = Storage::disk((string) config('wurk.site_assets_disk'));
        foreach (SiteAsset::query()->where('kind', 'photo')->latest()->limit(500)->get(['id', 'variants']) as $asset) {
            $variants = (array) $asset->variants;
            if ($variants === [] || ! in_array($src, array_map(fn ($path) => $disk->url((string) $path), $variants), true)) {
                continue;
            }
            $bytes = $disk->get((string) $variants[min(array_map('intval', array_keys($variants)))]);

            return is_string($bytes) && $bytes !== '' ? $bytes : null;
        }

        return null;
    }
}
