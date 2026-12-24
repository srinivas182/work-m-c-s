<?php

declare(strict_types=1);

namespace Wurk\Agents\Search;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Wurk\Agents\Models\Agent;

/** 128.2: agents in WURK HQ's top bar search — by their agent code. */
final class AgentSearch
{
    /** @return list<array{title: string, detail: string|null, href: string}> */
    public function __invoke(string $q, Request $request): array
    {
        if (! Gate::forUser($request->user())->allows('agents.view')) {
            return [];
        }

        return array_values(Agent::query()->where('code', 'like', '%'.trim($q).'%')->orderBy('code')->limit(5)->get()
            ->map(fn (Agent $a) => ['title' => 'Agent '.$a->code, 'detail' => ucfirst($a->status),
                'href' => route('admin.agents.index', [], false).'#agent-'.$a->id])->all());
    }
}
