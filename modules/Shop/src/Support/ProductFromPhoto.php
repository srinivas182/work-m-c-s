<?php

declare(strict_types=1);

namespace Wurk\Shop\Support;

use Illuminate\Validation\ValidationException;
use Wurk\Ai\Contracts\Ai;
use Wurk\Ai\Contracts\AiActions;
use Wurk\Shop\Models\ShopCategory;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Contracts\MediaLibrary;

/**
 * Sprint 117.2: a product from its photo — WURK AI suggests the name, a short description and the category, from the
 * owner's own photo (charged as one AI action). Never a price or a stock count: those come from the owner.
 */
final readonly class ProductFromPhoto
{
    public function __construct(private TenantContext $context, private MediaLibrary $media, private AiActions $actions, private Ai $ai) {}

    /** @return array{name: string, description: string, category_id: string|null} */
    public function suggest(string $photo): array
    {
        $bytes = $this->media->smallCopy($photo);
        if ($bytes === null) {
            throw ValidationException::withMessages(['photo' => __('Choose a photo from your library first.')]);
        }
        $categories = ShopCategory::query()->orderBy('position')->get(['id', 'name'])->pluck('name', 'id')->all();
        $business = $this->context->current()->displayName();
        $raw = $this->actions->perform('product_from_photo', hash('sha256', $photo), fn (): string => $this->ai->see('photos',
            'You help the small business "'.$business.'" list a product it sells in its online shop, from the owner\'s photo. '
            .'Reply with JSON only: {"name": a short product name customers would search for, at most 6 words, '
            .'"description": two or three plain sentences on what it is, what it\'s made of or good for — only what the photo shows, no prices, no claims you can\'t see, '
            .'"category": '.($categories === [] ? '""' : 'one of '.json_encode(array_values($categories)).' or ""').'}. Write in South African English.',
            'Describe this product.', $bytes, 'image/webp', 400, $this->context->id()));
        $read = (array) json_decode((string) preg_replace('/^[^{]*|[^}]*$/s', '', $raw), true);
        $name = mb_substr(trim(strip_tags((string) ($read['name'] ?? ''))), 0, 120);
        $category = array_search((string) ($read['category'] ?? ''), $categories, true);

        return [
            'name' => $name,
            'description' => mb_substr(trim(strip_tags((string) ($read['description'] ?? ''))), 0, 1000),
            'category_id' => is_string($category) ? $category : null,
        ];
    }
}
