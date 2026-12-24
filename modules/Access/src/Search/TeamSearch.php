<?php

declare(strict_types=1);

namespace Wurk\Access\Search;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Wurk\Access\Contracts\TeamDirectory;
use Wurk\Tenancy\Contracts\TenantContext;

/** 128.2: the team in the top bar's search — by name, for those who may see the team. */
final class TeamSearch
{
    /** @return list<array{title: string, detail: string|null, href: string}> */
    public function __invoke(string $q, Request $request): array
    {
        $context = app(TenantContext::class);
        if (! $context->has() || ! Gate::forUser($request->user())->allows('team.view')) {
            return [];
        }
        $roles = array_column(app(TeamDirectory::class)->roles(), 'name', 'key');
        $href = route('tenant.team', ['tenant' => $context->current()->handle()], false);
        $q = mb_strtolower($q);

        return array_values(array_map(fn (array $m) => ['title' => $m['name'], 'detail' => ($roles[$m['role']] ?? ucfirst($m['role'])).($m['active'] ? '' : ' · not active'),
            'href' => $href.'#member-'.$m['id']], array_slice(array_filter(app(TeamDirectory::class)->roster(), fn (array $m) => str_contains(mb_strtolower($m['name']), $q)), 0, 5)));
    }
}
