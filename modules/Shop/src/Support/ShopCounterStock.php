<?php

declare(strict_types=1);

namespace Wurk\Shop\Support;

use DomainException;
use Illuminate\Support\Facades\DB;
use Wurk\Platform\Contracts\CounterStock;
use Wurk\Shop\Models\Product;
use Wurk\Shop\Models\Variant;
use Wurk\Tenancy\Contracts\BranchDirectory;
use Wurk\Tenancy\Contracts\TenantContext;

/** Sprint 109: the shop's products at the counter — sold items come off the branch's stock. */
final readonly class ShopCounterStock implements CounterStock
{
    public function __construct(private BranchStock $stock, private BranchDirectory $branches, private TenantContext $context) {}

    public function items(?string $branchId): array
    {
        $branch = $branchId ?? $this->branches->main();
        $products = Product::query()->where('status', 'published')->orderBy('name')->get()->keyBy('id');
        $out = [];
        foreach (Variant::query()->whereIn('product_id', $products->keys())->orderBy('position')->get() as $v) {
            $product = $products->get($v->product_id);
            if ($product === null) {
                continue;
            }
            $label = trim((string) $v->label);
            $out[] = ['id' => (string) $v->id, 'name' => $product->name.($label !== '' && $label !== $product->name ? ' — '.$label : ''),
                'price_cents' => $this->stock->priceAt($v, $branch), 'stock' => $this->stock->at($v, $branch)];
        }

        return $out;
    }

    public function sell(array $lines, ?string $branchId): array
    {
        $branch = $branchId ?? $this->branches->main();

        return DB::connection($this->context->connectionName())->transaction(function () use ($lines, $branch): array {
            $sold = [];
            foreach ($lines as $line) {
                $v = Variant::query()->with('product')->findOrFail($line['id']);
                $name = ($v->product->name ?? '').(trim((string) $v->label) !== '' ? ' — '.$v->label : '');
                if (($have = $this->stock->take($v, $branch, $line['quantity'])) !== null) {
                    throw new DomainException(__('Only :n of “:name” left in stock.', ['n' => (string) $have, 'name' => $name]));
                }
                $sold[] = ['id' => (string) $v->id, 'name' => $name, 'quantity' => $line['quantity'], 'price_cents' => $this->stock->priceAt($v, $branch)];
            }

            return $sold;
        });
    }

    public function putBack(array $lines, ?string $branchId): void
    {
        $branch = $branchId ?? $this->branches->main();
        foreach ($lines as $line) {
            if (($v = Variant::query()->find($line['id'])) !== null) {
                $this->stock->give($v, $branch, $line['quantity']);
            }
        }
    }
}
