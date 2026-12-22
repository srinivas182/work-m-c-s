<?php

declare(strict_types=1);

namespace Wurk\Website\Support;

use Illuminate\Support\Facades\Storage;
use Wurk\Platform\Money\Money;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Contracts\ProductCatalog;
use Wurk\Website\Models\Page;
use Wurk\Website\Models\PageVersion;
use Wurk\Website\Models\ProductRender;

/**
 * Product pages (/shop/{slug}): the site's own header and footer (from the published home page) around
 * the product's details, rendered ahead of time like every page. Pages of products no longer published
 * are removed.
 */
final readonly class ProductPages
{
    /**
     * The cart page is stored alongside product pages under the business's own id: product_id is unique
     * across the whole shard (shared by many businesses), so one fixed id would let only one business per
     * shard have a cart. Business ids are globally unique and never equal a product id.
     */
    public static function cartId(string $tenantId): string
    {
        return $tenantId;
    }

    public function __construct(private TenantContext $context, private PageRenderer $renderer, private ProductCatalog $catalog) {}

    /** @return int product pages rendered */
    public function renderAll(): int
    {
        $products = $this->catalog->pages();
        $disk = Storage::disk((string) config('wurk.site_pages_disk', 'local'));
        $canOrder = $this->catalog->canOrder();
        $keep = [...array_column($products, 'id'), ...($canOrder ? [self::cartId($this->context->id())] : [])];
        $stale = ProductRender::query()->whereNotIn('product_id', $keep)->get();
        foreach ($stale as $old) {
            $disk->delete($old->path);
            $old->delete();
        }
        $home = Page::query()->where('is_home', true)->whereNotNull('published_version_id')->first();
        if ($home === null) {
            return 0; // nothing published yet: product pages wait for the site
        }
        $document = (array) json_decode((string) PageVersion::query()->whereKey($home->published_version_id)->value('content'), true);
        $frame = array_values(array_filter((array) ($document['blocks'] ?? []), fn ($b) => in_array($b['type'] ?? null, ['Header', 'Footer'], true)));
        $header = array_values(array_filter($frame, fn ($b) => $b['type'] === 'Header'))[0] ?? null;
        $footer = array_values(array_filter($frame, fn ($b) => $b['type'] === 'Footer'))[0] ?? null;
        $business = $this->context->current()->displayName();
        // Sprint 107: "Ask about this product" went to /contact, which most sites don't have (Page not found).
        $contact = Page::query()->whereNotNull('published_version_id')->whereIn('slug', ['contact', 'contact-us', 'get-in-touch', 'enquire'])->value('slug');

        foreach ($products as $product) {
            $out = $this->renderer->renderDocument([
                ...$document,
                'blocks' => array_values(array_filter([$header, ['id' => 'product', 'type' => 'ProductDetail', 'version' => 1, 'props' => []], $footer])),
            ], ['product' => [...$product, 'can_order' => $canOrder, 'contact_href' => $contact === null ? null : '/'.$contact]]);
            $path = 'rendered/'.$this->context->id().'/products/'.$product['id'].'.json';
            $disk->put($path, (string) json_encode([
                'body' => $out['html'], 'fonts' => $out['fonts'], 'blocks' => $out['blocks'],
                'title' => $product['name'].' · '.$business,
                // 123.4: the short description first — it's what a shared link and Google show.
                'description' => ($text = $product['summary'] ?? $product['description'] ?? null) !== null ? mb_substr(trim(strip_tags((string) $text)), 0, 155) : null,
                'image' => $product['photos'][0] ?? null,
                // 123.4: what Google reads: name, photos, price and whether it's in stock (the address is added when shown).
                'ld' => ['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $product['name'],
                    'description' => ($product['summary'] ?? $product['description'] ?? null) !== null ? mb_substr(trim(strip_tags((string) ($product['summary'] ?? $product['description']))), 0, 500) : null,
                    'image' => array_values(array_slice((array) ($product['photos'] ?? []), 0, 5)),
                    'brand' => ['@type' => 'Brand', 'name' => $business],
                    'offers' => ['@type' => 'Offer', 'price' => number_format(((int) $product['price_cents']) / 100, 2, '.', ''), 'priceCurrency' => Money::business()->code,
                        'availability' => ! empty($product['in_stock']) ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock']],
            ]));
            ProductRender::query()->updateOrCreate(['product_id' => $product['id']], ['slug' => $product['slug'], 'path' => $path, 'rendered_at' => now()]);
        }

        if ($canOrder) {
            $out = $this->renderer->renderDocument([...$document, 'blocks' => array_values(array_filter([$header, ['id' => 'checkout', 'type' => 'Checkout', 'version' => 1, 'props' => []], $footer]))]);
            $path = 'rendered/'.$this->context->id().'/products/cart.json';
            $disk->put($path, (string) json_encode(['body' => $out['html'], 'fonts' => $out['fonts'], 'blocks' => $out['blocks'], 'title' => 'Your cart · '.$business, 'description' => null, 'image' => null]));
            ProductRender::query()->updateOrCreate(['product_id' => self::cartId($this->context->id())], ['slug' => 'cart', 'path' => $path, 'rendered_at' => now()]);
        }

        return count($products);
    }
}
