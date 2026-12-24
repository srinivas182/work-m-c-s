<?php

declare(strict_types=1);

namespace Wurk\Money\Search;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Wurk\Money\Models\Invoice;
use Wurk\Money\Support\MoneyBook;
use Wurk\Tenancy\Contracts\TenantContext;

/** 128.2: invoices and quotes in the top bar's search — by number ("INV-0012", "12") or customer. */
final class InvoiceSearch
{
    /** @return list<array{title: string, detail: string|null, href: string}> */
    public function __invoke(string $q, Request $request): array
    {
        $context = app(TenantContext::class);
        if (! $context->has() || ! Gate::forUser($request->user())->allows('money.manage') || ! Gate::forUser($request->user())->allows('use-module', 'money')) {
            return [];
        }
        $number = preg_match('/^(?:inv|quo)?-?0*(\d{1,9})$/i', trim($q), $m) === 1 ? (int) $m[1] : null;

        return array_values(Invoice::query()
            ->where(fn ($w) => $w->where('customer_name', 'like', '%'.$q.'%')->when($number !== null, fn ($w) => $w->orWhere('number', $number)))
            ->orderByDesc('issued_on')->limit(5)->get()
            ->map(fn (Invoice $i) => ['title' => $i->label().' · '.$i->customer_name, 'detail' => MoneyBook::rand($i->total_cents).' · '.$i->issued_on->format('j M Y'),
                'href' => route('tenant.money.owed', ['tenant' => $context->current()->handle()], false).'#invoice-'.$i->id])->all());
    }
}
