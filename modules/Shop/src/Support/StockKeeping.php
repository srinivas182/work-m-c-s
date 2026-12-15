<?php

declare(strict_types=1);

namespace Wurk\Shop\Support;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Shop\Models\ShopSettings;
use Wurk\Shop\Models\Variant;
use Wurk\Tenancy\Contracts\BranchDirectory;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Stock keeping (Sprint 38): find an item by its barcode or code, count or receive stock (works offline: the phone
 * sends it when the power and signal are back), a push when a branch runs low (once, until it's restocked), and a
 * reorder message per supplier for the owner's own WhatsApp.
 */
final readonly class StockKeeping
{
    public function __construct(private TenantContext $context, private BranchStock $stock, private BranchDirectory $branches) {}

    public function find(string $code): ?Variant
    {
        $code = trim($code);

        return $code === '' ? null : Variant::query()->whereNull('deleted_at')->where(fn ($q) => $q->where('barcode', $code)->orWhere('sku', $code))->first();
    }

    /** Received a delivery (+), or counted the shelf (the new total). Returns the branch's quantity now. */
    public function adjust(Variant $v, string $branchId, int $quantity, string $reason, ?string $by): int
    {
        if ($v->stock === null) {
            throw ValidationException::withMessages(['quantity' => 'This item’s stock isn’t tracked. Switch tracking on in the product first.']);
        }
        $have = (int) $this->stock->at($v, $branchId);
        $delta = $reason === 'counted' ? $quantity - $have : $quantity;
        if ($delta > 0) {
            $this->stock->give($v, $branchId, $delta);
        } elseif ($delta < 0 && $this->stock->take($v, $branchId, -$delta) !== null) {
            throw ValidationException::withMessages(['quantity' => 'There isn’t that much in stock.']);
        }
        $this->db()->table('shop_stock_moves')->insert(['id' => (string) Str::ulid(), 'tenant_id' => $this->context->id(), 'variant_id' => $v->id, 'branch_id' => $branchId,
            'delta' => $delta, 'reason' => $reason, 'by' => $by, 'created_at' => now(), 'updated_at' => now()]);
        $now = $have + $delta;
        if ($v->low_at !== null && $now > $v->low_at) {
            $this->db()->table('shop_stock')->where('variant_id', $v->id)->where('branch_id', $branchId)->update(['low_alerted_at' => null]); // restocked
        }
        $this->checkLow($v, $branchId);

        return $now;
    }

    /** After stock went down: a push to the people who manage the shop, once until it's restocked. */
    public function checkLow(Variant $v, string $branchId): void
    {
        $lowAt = ShopSettings::lowAt($v->low_at); // 117.3: the shop's level when the product has none
        if ($lowAt === null || $v->stock === null) {
            return;
        }
        $row = $this->db()->table('shop_stock')->where('variant_id', $v->id)->where('branch_id', $branchId)->first();
        if ($row === null || (int) $row->quantity > $lowAt || $row->low_alerted_at !== null) {
            return;
        }
        $this->db()->table('shop_stock')->where('variant_id', $v->id)->where('branch_id', $branchId)->update(['low_alerted_at' => now()]);
        $name = (string) $this->db()->table('shop_products')->where('tenant_id', $this->context->id())->where('id', $v->product_id)->value('name').($v->label ? ' ('.$v->label.')' : '');
        app(PushNotifications::class)->notify('stock', 'Running low: '.$name, ((int) $row->quantity).' left. Reorder from Shop → Stock.',
            'https://'.config('wurk.domains.app').'/'.$this->context->current()->handle().'/shop/stock', 'shop.manage', branchId: $branchId);
    }

    /**
     * What's low at a branch, grouped by supplier, with the quantity to order.
     *
     * @return array<string, list<array{variant_id: string, name: string, code: string|null, have: int, order: int}>> supplier id ('' = none)
     */
    public function lowBySupplier(string $branchId): array
    {
        $out = [];
        $rows = $this->db()->table('shop_variants as v')->join('shop_products as p', 'p.id', '=', 'v.product_id')
            ->leftJoin('shop_stock as s', fn ($j) => $j->on('s.variant_id', '=', 'v.id')->where('s.branch_id', '=', $branchId))
            ->where('v.tenant_id', $this->context->id())->whereNull('v.deleted_at')->whereNull('p.deleted_at')->whereNotNull('v.stock')
            ->get(['v.id', 'v.label', 'v.sku', 'v.barcode', 'v.low_at', 'v.reorder_qty', 'v.supplier_id', 'p.name', 's.quantity']);
        $shopLevel = ShopSettings::lowAt(null); // 117.3
        foreach ($rows as $r) {
            $have = (int) ($r->quantity ?? 0);
            $lowAt = $r->low_at !== null ? (int) $r->low_at : $shopLevel;
            if ($lowAt === null || $have > $lowAt) {
                continue;
            }
            $out[(string) ($r->supplier_id ?? '')][] = ['variant_id' => (string) $r->id, 'name' => $r->name.($r->label ? ' ('.$r->label.')' : ''), 'code' => $r->sku ?? $r->barcode,
                'have' => $have, 'order' => max(1, (int) ($r->reorder_qty ?? ($lowAt * 2 - $have)))];
        }

        return $out;
    }

    /**
     * The reorder as text for WhatsApp, and the link that opens it in the owner's own WhatsApp (free; nothing is sent
     * by WURK).
     *
     * @param  list<array{name: string, code: string|null, order: int}>  $items
     * @return array{text: string, link: string|null}
     */
    public function reorderMessage(string $supplierName, ?string $whatsapp, array $items): array
    {
        $text = 'Hi '.$supplierName.', please can we order:'."\n".implode("\n", array_map(fn ($i) => '- '.$i['order'].' × '.$i['name'].($i['code'] ? ' ('.$i['code'].')' : ''), $items))
            ."\n".'Thank you, '.$this->context->current()->displayName();
        $digits = $whatsapp === null ? '' : (string) preg_replace('/\D/', '', str_starts_with(trim($whatsapp), '0') ? '27'.substr(trim($whatsapp), 1) : $whatsapp);

        return ['text' => $text, 'link' => $digits === '' ? null : 'https://wa.me/'.$digits.'?text='.rawurlencode($text)];
    }

    public function mainBranch(): string
    {
        return $this->branches->main();
    }

    private function db(): Connection
    {
        return DB::connection($this->context->connectionName());
    }
}
