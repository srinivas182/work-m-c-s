<?php

declare(strict_types=1);

namespace Wurk\Shop\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Shop\Models\Variant;
use Wurk\Shop\Support\BranchStock;
use Wurk\Shop\Support\StockKeeping;
use Wurk\Tenancy\Contracts\BranchDirectory;
use Wurk\Tenancy\Contracts\TenantContext;

/** Shop → Stock (Sprint 38): scan or search, count or receive, running-low levels, suppliers and reorders on WhatsApp. */
final readonly class StockController
{
    public function __construct(private StockKeeping $keeping, private TenantContext $context, private BranchDirectory $branches) {}

    public function index(Request $request): Response
    {
        $branch = $this->branch($request);
        $stock = app(BranchStock::class);
        $suppliers = DB::connection($this->context->connectionName())->table('shop_suppliers')->where('tenant_id', $this->context->id())->orderBy('name')->get();
        $low = $this->keeping->lowBySupplier($branch);

        return Inertia::render('Shop::Stock', [
            'branch' => $branch,
            'branches' => $this->branches->several() ? array_map(fn (array $b) => ['id' => $b['id'], 'name' => $b['name']], $this->branches->open()) : [],
            'items' => Variant::query()->whereNull('deleted_at')->whereNotNull('stock')->with('product:id,name')->orderBy('product_id')->orderBy('position')->limit(1000)->get()
                ->map(fn (Variant $v) => ['id' => $v->id, 'name' => ($v->product->name ?? '').($v->label ? ' ('.$v->label.')' : ''), 'sku' => $v->sku, 'barcode' => $v->barcode,
                    'quantity' => (int) $stock->at($v, $branch), 'price_cents' => (int) $v->price_cents, 'low_at' => $v->low_at, 'reorder_qty' => $v->reorder_qty, 'supplier_id' => $v->supplier_id])->all(),
            'suppliers' => $suppliers->map(fn ($s) => ['id' => (string) $s->id, 'name' => (string) $s->name, 'whatsapp' => $s->whatsapp, 'email' => $s->email,
                'low' => $low[(string) $s->id] ?? [], 'reorder' => isset($low[(string) $s->id]) ? $this->keeping->reorderMessage((string) $s->name, $s->whatsapp, $low[(string) $s->id]) : null])->all(),
            'lowWithoutSupplier' => $low[''] ?? [],
        ]);
    }

    /** A barcode or code, scanned or typed: the item (JSON for the scanner). */
    public function find(Request $request): JsonResponse
    {
        $v = $this->keeping->find((string) $request->query('code', ''));

        return $v === null ? response()->json(['found' => false], 404) : response()->json(['found' => true, 'id' => $v->id]);
    }

    public function adjust(Request $request): RedirectResponse
    {
        $d = $request->validate(['variant_id' => ['required', 'string', 'size:26'], 'quantity' => ['required', 'integer', 'min:-100000', 'max:100000'],
            'reason' => ['required', Rule::in(['received', 'counted', 'adjusted'])], 'branch_id' => ['nullable', 'string', 'size:26']]);
        $v = Variant::query()->whereKey((string) $d['variant_id'])->firstOrFail();
        $now = $this->keeping->adjust($v, $d['branch_id'] ?? $this->keeping->mainBranch(), (int) $d['quantity'], $d['reason'], (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', 'Saved: '.$now.' in stock.');
    }

    public function saveItem(Request $request, string $variant): RedirectResponse
    {
        $d = $request->validate(['barcode' => ['nullable', 'string', 'max:64'], 'low_at' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'reorder_qty' => ['nullable', 'integer', 'min:1', 'max:100000'], 'supplier_id' => ['nullable', 'string', 'size:26']]);
        Variant::query()->findOrFail($variant)->update(['barcode' => ($b = trim((string) ($d['barcode'] ?? ''))) === '' ? null : $b, 'low_at' => $d['low_at'] ?? null,
            'reorder_qty' => $d['reorder_qty'] ?? null, 'supplier_id' => $d['supplier_id'] ?? null]);

        return back()->with('status', 'Saved.');
    }

    public function saveSupplier(Request $request, ?string $supplier = null): RedirectResponse
    {
        $d = $request->validate(['name' => ['required', 'string', 'max:120'], 'whatsapp' => ['nullable', 'regex:/^\+?[0-9 ]{9,15}$/'], 'email' => ['nullable', 'email', 'max:190'],
            'note' => ['nullable', 'string', 'max:300']]);
        $row = ['name' => strip_tags($d['name']), 'whatsapp' => isset($d['whatsapp']) ? preg_replace('/\s/', '', $d['whatsapp']) : null, 'email' => $d['email'] ?? null,
            'note' => isset($d['note']) ? strip_tags($d['note']) : null, 'updated_at' => now()];
        $db = DB::connection($this->context->connectionName());
        $supplier === null ? $db->table('shop_suppliers')->insert([...$row, 'id' => (string) Str::ulid(), 'tenant_id' => $this->context->id(), 'created_at' => now()])
            : $db->table('shop_suppliers')->where('tenant_id', $this->context->id())->where('id', $supplier)->update($row);

        return back()->with('status', 'Supplier saved.');
    }

    public function ordered(string $supplier): RedirectResponse
    {
        DB::connection($this->context->connectionName())->table('shop_suppliers')->where('tenant_id', $this->context->id())->where('id', $supplier)->update(['ordered_at' => now()]);

        return back()->with('status', 'Noted. Scan the delivery in when it arrives.');
    }

    private function branch(Request $request): string
    {
        $b = (string) $request->query('branch', '');

        return $b !== '' && in_array($b, array_column($this->branches->open(), 'id'), true) ? $b : $this->keeping->mainBranch();
    }
}
