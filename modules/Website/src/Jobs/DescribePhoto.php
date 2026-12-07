<?php

declare(strict_types=1);

namespace Wurk\Website\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Storage;
use Wurk\Ai\Contracts\Ai;
use Wurk\Ai\Contracts\AiUnavailable;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;
use Wurk\Website\Models\SiteAsset;

/**
 * Sprint 82: a few plain words about an uploaded photo ("braids on a young woman, side view"), so Ask WURK can put the
 * right photo in the right section, and screen readers have something to say. Included in WURK (no credits): a small
 * look at the smallest size. The owner can always change it.
 */
final class DescribePhoto implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 2;

    public function __construct(public readonly string $tenantId, public readonly string $assetId) {}

    public function handle(TenantDirectory $tenants, TenantContext $context): void
    {
        $tenant = $tenants->find($this->tenantId);
        if ($tenant === null) {
            return;
        }
        $context->run($tenant, function () use ($context): void {
            $asset = SiteAsset::query()->find($this->assetId);
            if ($asset === null || $asset->kind !== 'photo' || ($asset->description ?? '') !== '') {
                return;
            }
            $asset->update(['description' => self::describe($asset, $context->id(), $context->current()->displayName())]);
        });
    }

    /** The description, or null when WURK AI couldn't look just now (it's tried again next time). */
    public static function describe(SiteAsset $asset, string $tenantId, string $business): ?string
    {
        $widths = array_map('intval', array_keys($asset->variants));
        if ($widths === []) {
            return null;
        }
        $bytes = Storage::disk((string) config('wurk.site_assets_disk'))->get($asset->variants[min($widths)]);
        if (! is_string($bytes) || $bytes === '') {
            return null;
        }
        try {
            $text = app(Ai::class)->see('photos', 'You describe a photo from the small business "'.$business.'" so it can be placed on its website. '
                .'One plain sentence, at most 15 words, saying what it shows (the work, product, people or place). No opinions, no names, no guesses about who people are.',
                'Describe this photo.', $bytes, 'image/webp', 120, $tenantId);
        } catch (AiUnavailable) {
            return null;
        }
        $text = trim(strip_tags($text), " \n\t\"'");

        return $text === '' ? null : mb_substr($text, 0, 140);
    }
}
