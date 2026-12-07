<?php

declare(strict_types=1);

namespace Wurk\Shop\Growth;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Wurk\Platform\Money\Money;
use Wurk\Shop\Models\Product;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Bought together (Sprint 89): from the business's own paid orders of the last year, which products customers buy in
 * the same order. A partner counts when it's in at least two of the same orders and in at least a fifth of the orders
 * with the first product. Shown as "Often bought together" on product pages, and behind the upsell money-finder:
 * customers who bought the first but never the second.
 */
final readonly class BoughtTogether
{
    public const MIN_ORDERS = 2;

    public const MIN_SHARE = 0.2;

    /** A suggestion to customers who bought the first product brings about this share to buy the partner. */
    public const TAKE_UP = 0.15;

    /** Worth suggesting: at least this many customers bought the first and not the partner. */
    public const MIN_CUSTOMERS = 3;

    public const PAID = ['paid', 'packed', 'ready', 'out_for_delivery', 'done'];

    public function __construct(private TenantContext $context) {}

    /**
     * Each product's partners, strongest first (up to three).
     *
     * @return array<string, list<array{product_id: string, together: int, share: float}>>
     */
    public function pairs(): array
    {
        /** @var array<string, list<array{product_id: string, together: int, share: float}>> */
        return Cache::remember('shop:together:'.$this->context->id(), now()->addHours(6), fn (): array => $this->work());
    }

    public function forget(): void
    {
        Cache::forget('shop:together:'.$this->context->id());
    }

    /**
     * The partners of one product that are on sale now, for its page.
     *
     * @param  array<string, array{name: string, slug: string, price_cents: int, photo: string|null}>  $published  by product id
     * @return list<array{name: string, slug: string, price_cents: int, photo: string|null}>
     */
    public function forPage(string $productId, array $published): array
    {
        $out = [];
        foreach ($this->pairs()[$productId] ?? [] as $p) {
            if (isset($published[$p['product_id']])) {
                $x = $published[$p['product_id']];
                $out[] = ['name' => $x['name'], 'slug' => $x['slug'], 'price_cents' => $x['price_cents'], 'photo' => $x['photo']];
            }
        }

        return $out;
    }

    /**
     * The best upsell: the pair with the most customers who bought the first product in the last 120 days and never its
     * partner — and who they are (by the phone and email on their orders).
     *
     * @return array{first: Product, second: Product, customers: list<array{phone: string, email: string|null}>, cents: int}|null
     */
    public function bestUpsell(): ?array
    {
        $best = null;
        foreach ($this->pairs() as $first => $partners) {
            foreach ($partners as $p) {
                $have = $this->buyers($p['product_id'], null)->pluck('customer_phone')->all();
                $customers = $this->buyers((string) $first, 120)->reject(fn ($c) => in_array($c->customer_phone, $have, true))->unique('customer_phone')
                    ->map(fn ($c) => ['phone' => (string) $c->customer_phone, 'email' => $c->customer_email === null ? null : (string) $c->customer_email])->values()->all();
                if (count($customers) >= self::MIN_CUSTOMERS && ($best === null || count($customers) > count($best['customers']))) {
                    $best = ['first' => (string) $first, 'second' => $p['product_id'], 'customers' => array_values($customers)];
                }
            }
        }
        if ($best === null) {
            return null;
        }
        $first = Product::query()->find($best['first']);
        $second = Product::query()->find($best['second']);
        if ($first === null || $second === null || $second->status !== 'published') {
            return null;
        }
        $price = (int) DB::connection($this->context->connectionName())->table('shop_variants')->where('tenant_id', $this->context->id())->where('product_id', $second->id)->min('price_cents');

        return ['first' => $first, 'second' => $second, 'customers' => $best['customers'], 'cents' => (int) round(count($best['customers']) * $price * self::TAKE_UP)];
    }

    /** @return array{title: string, detail: string, cents: int, label: string, ask: string}|null the upsell money-finder */
    public function finding(): ?array
    {
        $u = $this->bestUpsell();
        if ($u === null) {
            return null;
        }

        return ['title' => __(':count customers bought :first but not :second', ['count' => count($u['customers']), 'first' => $u['first']->name, 'second' => $u['second']->name]),
            'detail' => __('Customers often buy them together. If some buy it now, that’s about :amount.', ['amount' => Money::format($u['cents'])]),
            'cents' => $u['cents'], 'label' => __('Suggest it'),
            'ask' => __('Draft an SMS to customers who bought :first but not :second yet, suggesting :second with a link to it in my shop.', ['first' => $u['first']->name, 'second' => $u['second']->name])];
    }

    /** @return Collection<int, \stdClass> who bought a product (paid orders), optionally in the last days */
    private function buyers(string $productId, ?int $days): Collection
    {
        return DB::connection($this->context->connectionName())->table('shop_orders')->join('shop_order_items', 'shop_order_items.order_id', '=', 'shop_orders.id')
            ->join('shop_variants', 'shop_variants.id', '=', 'shop_order_items.variant_id')
            ->where('shop_orders.tenant_id', $this->context->id())->whereIn('shop_orders.status', self::PAID)->where('shop_variants.product_id', $productId)
            ->when($days !== null, fn ($q) => $q->where('shop_orders.created_at', '>=', now()->subDays((int) $days)))
            ->select('shop_orders.customer_phone', 'shop_orders.customer_email')->distinct()->get();
    }

    /** @return array<string, list<array{product_id: string, together: int, share: float}>> */
    private function work(): array
    {
        $rows = DB::connection($this->context->connectionName())->table('shop_order_items')
            ->join('shop_orders', 'shop_orders.id', '=', 'shop_order_items.order_id')->join('shop_variants', 'shop_variants.id', '=', 'shop_order_items.variant_id')
            ->where('shop_orders.tenant_id', $this->context->id())->whereIn('shop_orders.status', self::PAID)->where('shop_orders.created_at', '>=', now()->subYear())
            ->select('shop_orders.id as order_id', 'shop_variants.product_id')->distinct()->get();
        $orders = [];
        foreach ($rows as $r) {
            $orders[(string) $r->order_id][(string) $r->product_id] = true;
        }
        $alone = [];
        $pair = [];
        foreach ($orders as $products) {
            $ids = array_keys($products);
            foreach ($ids as $a) {
                $alone[$a] = ($alone[$a] ?? 0) + 1;
                foreach ($ids as $b) {
                    if ($a !== $b) {
                        $pair[$a][$b] = ($pair[$a][$b] ?? 0) + 1;
                    }
                }
            }
        }
        $out = [];
        foreach ($pair as $a => $partners) {
            arsort($partners);
            foreach ($partners as $b => $n) {
                if ($n >= self::MIN_ORDERS && $n / $alone[$a] >= self::MIN_SHARE && count($out[$a] ?? []) < 3) {
                    $out[(string) $a][] = ['product_id' => (string) $b, 'together' => $n, 'share' => round($n / $alone[$a], 2)];
                }
            }
        }

        return $out;
    }
}
