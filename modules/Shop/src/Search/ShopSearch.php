<?php

declare(strict_types=1);

namespace Wurk\Shop\Search;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Wurk\Shop\Models\Order;
use Wurk\Shop\Models\Product;
use Wurk\Tenancy\Contracts\TenantContext;

/** 128.2: the shop in the top bar's search — orders by number, customer or phone; products by name. */
final class ShopSearch
{
    /** @return list<array{title: string, detail: string|null, href: string}> */
    public function orders(string $q, Request $request): array
    {
        if (($handle = $this->handle($request, 'shop.orders')) === null) {
            return [];
        }
        $number = preg_match('/^#?0*(\d{1,9})$/', trim($q), $m) === 1 ? (int) $m[1] : null;
        $digits = preg_replace('/\D/', '', $q) ?? '';

        return array_values(Order::query()
            ->where(fn ($w) => $w->where('customer_name', 'like', '%'.$q.'%')
                ->when($number !== null, fn ($w) => $w->orWhere('number', $number))
                ->when(strlen($digits) > 5, fn ($w) => $w->orWhere('customer_phone', 'like', '%'.substr($digits, -9).'%')))
            ->orderByDesc('created_at')->limit(5)->get()
            ->map(fn (Order $o) => ['title' => '#'.$o->number.' · '.$o->customer_name, 'detail' => 'R'.number_format($o->total_cents / 100, 2).' · '.str_replace('_', ' ', $o->status),
                'href' => route('tenant.shop.orders.show', ['tenant' => $handle, 'order' => $o->id], false)])->all());
    }

    /** @return list<array{title: string, detail: string|null, href: string}> */
    public function products(string $q, Request $request): array
    {
        if (($handle = $this->handle($request, 'shop.manage')) === null) {
            return [];
        }

        return array_values(Product::query()->where('name', 'like', '%'.$q.'%')->orderBy('name')->limit(5)->get()
            ->map(fn (Product $p) => ['title' => $p->name, 'detail' => $p->status === 'published' ? 'In the shop' : 'Draft',
                'href' => route('tenant.shop.products', ['tenant' => $handle, 'find' => $p->name], false)])->all());
    }

    private function handle(Request $request, string $permission): ?string
    {
        $context = app(TenantContext::class);

        return $context->has() && Gate::forUser($request->user())->allows($permission) && Gate::forUser($request->user())->allows('use-module', 'shop')
            ? $context->current()->handle() : null;
    }
}
