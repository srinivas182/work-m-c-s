<?php

declare(strict_types=1);

namespace Wurk\Shop\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Wurk\Shop\Jobs\NotifyBackInStock;
use Wurk\Tenancy\Contracts\BelongsToTenant;
use Wurk\Tenancy\Contracts\BranchDirectory;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * @property string $id
 * @property string $product_id
 * @property array<string, string>|null $values
 * @property string|null $label
 * @property string|null $photo this choice's own photo (123)
 * @property string|null $sku
 * @property string|null $barcode (38)
 * @property int|null $low_at running low at this many, per branch (38)
 * @property int|null $reorder_qty
 * @property string|null $supplier_id
 * @property int $price_cents
 * @property int|null $compare_at_cents
 * @property int|null $stock
 * @property int $position
 * @property int|null $weight_g
 * @property int|null $length_mm
 * @property int|null $width_mm
 * @property int|null $height_mm
 * @property Carbon|null $deleted_at
 * @property-read Product|null $product
 */
final class Variant extends Model
{
    use BelongsToTenant;
    use HasUlids;
    use SoftDeletes; // recently deleted, 30 days (16.6b)

    protected $table = 'shop_variants';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['values' => 'array', 'price_cents' => 'integer', 'compare_at_cents' => 'integer', 'stock' => 'integer', 'position' => 'integer'];
    }

    /** Created with stock but no branch stock (tests, demo data, imports): it's held at the main branch. */
    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    protected static function booted(): void
    {
        // 123.5: from sold out to in stock — tell whoever asked ("Tell me when it's back"), after the save is final.
        self::updated(function (self $variant): void {
            $before = $variant->getOriginal('stock');
            if ($variant->wasChanged('stock') && $before !== null && (int) $before <= 0 && ($variant->stock === null || $variant->stock > 0)
                && StockAlert::query()->where('variant_id', $variant->id)->whereNull('notified_at')->exists()) {
                NotifyBackInStock::dispatch(app(TenantContext::class)->id(), $variant->id)->afterCommit();
            }
        });
        self::created(function (self $variant): void {
            if ($variant->stock !== null) {
                DB::connection($variant->getConnectionName())->table('shop_stock')->insert([
                    'variant_id' => $variant->id, 'branch_id' => app(BranchDirectory::class)->main(), 'tenant_id' => app(TenantContext::class)->id(), 'quantity' => $variant->stock,
                ]);
            }
        });
    }
}
