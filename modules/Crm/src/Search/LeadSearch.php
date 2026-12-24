<?php

declare(strict_types=1);

namespace Wurk\Crm\Search;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Wurk\Access\Contracts\BranchRestriction;
use Wurk\Crm\Models\Lead;
use Wurk\Tenancy\Contracts\TenantContext;

/** 128.2: leads in the top bar's search — by what they're for; branch managers see their branches' only. */
final class LeadSearch
{
    /** @return list<array{title: string, detail: string|null, href: string}> */
    public function __invoke(string $q, Request $request): array
    {
        $context = app(TenantContext::class);
        if (! $context->has() || ! Gate::forUser($request->user())->allows('leads.view')) {
            return [];
        }
        $limit = app(BranchRestriction::class)->branchRestriction((string) $request->user()?->getAuthIdentifier());
        $handle = $context->current()->handle();

        return array_values(Lead::query()->when($limit !== null, fn ($b) => $b->whereIn('branch_id', $limit))
            ->where('title', 'like', '%'.$q.'%')->orderByRaw('closed_at is not null')->orderByDesc('created_at')->limit(5)->get()
            ->map(fn (Lead $l) => ['title' => $l->title, 'detail' => $l->closed_at !== null ? 'Closed' : ($l->value_cents !== null ? 'R'.number_format($l->value_cents / 100) : 'Open'),
                'href' => route('tenant.leads.show', ['tenant' => $handle, 'lead' => $l->id], false)])->all());
    }
}
