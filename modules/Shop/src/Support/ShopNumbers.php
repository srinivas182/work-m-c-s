<?php

declare(strict_types=1);

namespace Wurk\Shop\Support;

use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Sprint 124.4/124.5: the shop's own numbers, counted on WURK — product views, added to cart, checkouts started,
 * orders, paid orders and money, per day, for the whole shop and per product; and visits and orders by where buyers
 * came from. No trackers, no personal data: only counts.
 */
final readonly class ShopNumbers
{
    public const FIELDS = ['views', 'adds', 'checkouts', 'orders', 'paid', 'revenue_cents', 'recovered_cents'];

    /** Where a visit came from, from ?ref= (our own share links) or the page it came from. */
    public const SOURCES = ['whatsapp', 'facebook', 'instagram', 'google', 'tiktok', 'x', 'qr', 'email', 'sms', 'direct', 'other'];

    public function __construct(private TenantContext $context) {}

    /** Count something for the shop today (and for the product, when given). */
    public function bump(string $field, ?string $productId = null, int $by = 1): void
    {
        if (! in_array($field, self::FIELDS, true) || $by <= 0) {
            return;
        }
        $day = $this->today();
        foreach (array_unique(['', (string) $productId]) as $product) {
            $this->add('shop_daily_stats', ['day' => $day, 'product_id' => $product], $field, $by);
        }
    }

    /** Count something for one product only (the shop's own total is counted once, separately). */
    public function bumpProduct(string $field, string $productId, int $by = 1): void
    {
        if (! in_array($field, self::FIELDS, true) || $by <= 0 || $productId === '') {
            return;
        }
        $this->add('shop_daily_stats', ['day' => $this->today(), 'product_id' => $productId], $field, $by);
    }

    /** A visit, an order or money from a source (whatsapp, google…). */
    public function bumpSource(?string $source, string $field, int $by = 1): void
    {
        if (! in_array($field, ['visits', 'orders', 'revenue_cents'], true) || $by <= 0) {
            return;
        }
        $this->add('shop_source_stats', ['day' => $this->today(), 'source' => self::source($source)], $field, $by);
    }

    /** A known source name, else "other" (anything a visitor sends is cut down to the list). */
    public static function source(?string $source): string
    {
        $s = strtolower(trim((string) $source));

        return in_array($s, self::SOURCES, true) ? $s : ($s === '' ? 'direct' : 'other');
    }

    /**
     * The funnel for a period, compared with the period before, plus each source and the products that need a look.
     *
     * @return array<string, mixed>
     */
    public function report(int $days = 30): array
    {
        $to = CarbonImmutable::parse($this->today());
        $from = $to->subDays($days - 1);
        $prevFrom = $from->subDays($days);
        $total = fn (CarbonImmutable $a, CarbonImmutable $b) => (array) $this->db()->table('shop_daily_stats')->where('tenant_id', $this->context->id())->where('product_id', '')
            ->whereBetween('day', [$a->toDateString(), $b->toDateString()])
            ->selectRaw(implode(', ', array_map(fn (string $f) => "COALESCE(SUM({$f}), 0) as {$f}", self::FIELDS)))->first();
        $now = array_map('intval', $total($from, $to));
        $before = array_map('intval', $total($prevFrom, $from->subDay()));
        $products = $this->db()->table('shop_daily_stats')->where('tenant_id', $this->context->id())->where('product_id', '!=', '')
            ->whereBetween('day', [$from->toDateString(), $to->toDateString()])
            ->groupBy('product_id')->selectRaw('product_id, SUM(views) as views, SUM(adds) as adds, SUM(orders) as orders')->get();
        $sources = $this->db()->table('shop_source_stats')->where('tenant_id', $this->context->id())
            ->whereBetween('day', [$from->toDateString(), $to->toDateString()])
            ->groupBy('source')->selectRaw('source, SUM(visits) as visits, SUM(orders) as orders, SUM(revenue_cents) as revenue_cents')->orderByDesc('revenue_cents')->get();

        return ['days' => $days, 'now' => $now, 'before' => $before,
            'products' => $products->map(fn ($p) => ['product_id' => (string) $p->product_id, 'views' => (int) $p->views, 'adds' => (int) $p->adds, 'orders' => (int) $p->orders])->all(),
            'sources' => $sources->map(fn ($s) => ['source' => (string) $s->source, 'visits' => (int) $s->visits, 'orders' => (int) $s->orders, 'revenue_cents' => (int) $s->revenue_cents])->all()];
    }

    /**
     * The day's row (made if it's the first count today), then the count added — atomic, so two at once both count.
     *
     * @param  array<string, string>  $key
     */
    private function add(string $table, array $key, string $field, int $by): void
    {
        $key = ['tenant_id' => $this->context->id(), ...$key];
        $this->db()->table($table)->insertOrIgnore($key);
        $this->db()->table($table)->where('tenant_id', $key['tenant_id'])->where($key)->increment($field, $by);
    }

    private function today(): string
    {
        return CarbonImmutable::now($this->context->current()->timezone())->toDateString();
    }

    private function db(): ConnectionInterface
    {
        return DB::connection($this->context->connectionName());
    }
}
