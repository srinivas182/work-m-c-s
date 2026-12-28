<?php

declare(strict_types=1);

namespace Wurk\Shop\Support;

use Illuminate\Support\Collection;
use Wurk\Payments\Contracts\BusinessPayments;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Shop\Growth\BoughtTogether;
use Wurk\Shop\Models\Product;
use Wurk\Shop\Models\ShopCategory;
use Wurk\Shop\Models\Variant;
use Wurk\Tenancy\Contracts\BranchDirectory;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Contracts\ProductCatalog;

/** The Shop's published products, for the website's shop sections. */
final class ShopCatalog implements ProductCatalog
{
    public function published(): array
    {
        // Only while the business's package includes the shop: after a downgrade, grids hide and product pages go.
        if (! app(Entitlements::class)->entitled(app(TenantContext::class)->id(), 'shop')) {
            return [];
        }
        $products = Product::query()->where('status', 'published')->orderBy('position')->orderBy('name')->get();
        $variants = Variant::query()->whereIn('product_id', $products->pluck('id'))->get()->groupBy('product_id');
        $categories = ShopCategory::query()->pluck('name', 'id');
        $parents = ShopCategory::query()->whereNotNull('parent_id')->pluck('parent_id', 'id'); // 117.1
        $out = [];
        foreach ($products as $p) {
            $vs = $variants[$p->id] ?? collect();
            if ($vs->isEmpty()) {
                continue;
            }
            $cheapest = $vs->sortBy('price_cents')->first();
            $out[] = [
                'id' => $p->id, 'name' => $p->name, 'slug' => $p->slug,
                'category' => $p->category_id !== null ? ($categories[$p->category_id] ?? null) : null,
                // 117.1: its category and the category that holds it, so "Women" also finds "Women › Dresses".
                'categories' => array_values(array_filter([$p->category_id !== null ? ($categories[$p->category_id] ?? null) : null,
                    isset($parents[$p->category_id ?? '']) ? ($categories[$parents[$p->category_id]] ?? null) : null])),
                'price_cents' => $cheapest->price_cents, 'varies' => $vs->pluck('price_cents')->unique()->count() > 1,
                'compare_at_cents' => $cheapest->compare_at_cents, 'photo' => ($p->photos ?? [])[0] ?? null,
                'in_stock' => $vs->contains(fn (Variant $v) => $v->stock === null || $v->stock > 0),
                'sizes' => self::sizes($vs), // 134a: the sizes in stock, shown on the product's card
            ];
        }

        return $out;
    }

    public function pages(): array
    {
        $summaries = [];
        foreach ($this->published() as $p) {
            $summaries[$p['id']] = $p;
        }
        $out = [];
        $together = app(BoughtTogether::class); // 89: "Often bought together"
        foreach (Product::query()->whereIn('id', array_keys($summaries))->orderBy('position')->orderBy('name')->get() as $p) {
            $s = $summaries[$p->id];
            $out[] = [
                'id' => $p->id, 'name' => $p->name, 'slug' => $p->slug, 'description' => $p->description,
                'summary' => $p->summary, 'price_breaks' => PriceBreaks::clean($p->price_breaks), // 123.2 / 123.3
                'photos' => array_values($p->photos ?? []), 'options' => array_values($p->options ?? []),
                'price_cents' => $s['price_cents'], 'varies' => $s['varies'], 'compare_at_cents' => $s['compare_at_cents'], 'in_stock' => $s['in_stock'],
                'variants' => array_values(Variant::query()->where('product_id', $p->id)->orderBy('position')->get()->map(fn (Variant $v) => [
                    'id' => $v->id, 'label' => $v->label, 'price_cents' => $v->price_cents, 'compare_at_cents' => $v->compare_at_cents,
                    'in_stock' => $v->stock === null || $v->stock > 0,
                    // 123.2: the choice as values (Colour: Black) for colour circles and size buttons, and its own photo.
                    'values' => (array) ($v->values ?? []), 'photo' => $v->photo,
                    // 123.5: a few left (when stock is kept): "Only 2 left".
                    'left' => $v->stock !== null && $v->stock > 0 && $v->stock <= 5 ? (int) $v->stock : null,
                ])->all()),
                // 123.5: "You may also like" — others in the same category first, then the newest.
                'related' => $this->related($p, $summaries),
                'together' => $together->forPage($p->id, $summaries),
            ];
        }

        return $out;
    }

    public function canOrder(): bool
    {
        return $this->published() !== [] && $this->canGetPaid();
    }

    /** Sprint 116.1: the business, or any open branch, can take payment (card, mobile money or EFT). */
    public function canGetPaid(): bool
    {
        $payments = app(BusinessPayments::class);
        $branches = [null, ...array_column(app(BranchDirectory::class)->open(), 'id')];

        return collect($branches)->contains(fn (?string $b) => $payments->available($b) !== [] || $payments->eftInstructions($b) !== null);
    }

    /**
     * 123.5: up to four other products — from the same category first, then others — in stock first.
     *
     * @param  array<string, array<string, mixed>>  $summaries
     * @return list<array{name: string, slug: string, price_cents: int, photo: string|null}>
     */
    private function related(Product $p, array $summaries): array
    {
        $others = array_filter($summaries, fn (array $s) => $s['id'] !== $p->id);
        uasort($others, fn (array $a, array $b) => [($b['category'] ?? null) === ($summaries[$p->id]['category'] ?? null), $b['in_stock']]
            <=> [($a['category'] ?? null) === ($summaries[$p->id]['category'] ?? null), $a['in_stock']]);

        return array_values(array_map(fn (array $s) => ['name' => (string) $s['name'], 'slug' => (string) $s['slug'], 'price_cents' => (int) $s['price_cents'], 'photo' => $s['photo'] ?? null],
            array_slice($others, 0, 4)));
    }

    /**
     * 134a: a product's sizes still in stock, in the shop's own order ("S", "M", "L") — from each variant's "Size" choice.
     *
     * @param  Collection<int, Variant>  $variants
     * @return list<string>
     */
    private static function sizes(Collection $variants): array
    {
        $out = [];
        foreach ($variants->sortBy('position') as $v) {
            if ($v->stock !== null && $v->stock <= 0) {
                continue;
            }
            foreach ((array) ($v->values ?? []) as $option => $value) {
                if (is_string($option) && strcasecmp(trim($option), 'size') === 0 && is_scalar($value) && trim((string) $value) !== '') {
                    $out[trim((string) $value)] = true;
                }
            }
        }

        return array_slice(array_keys($out), 0, 8);
    }
}
