<?php

declare(strict_types=1);

namespace Wurk\Jobs\Search;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Wurk\Jobs\Models\Job;
use Wurk\Tenancy\Contracts\TenantContext;

/** 128.2: jobs in the top bar's search — by number ("JOB-0007"), customer or what it's for; staff see their own. */
final class JobSearch
{
    /** @return list<array{title: string, detail: string|null, href: string}> */
    public function __invoke(string $q, Request $request): array
    {
        $context = app(TenantContext::class);
        $gate = Gate::forUser($request->user());
        if (! $context->has() || ! $gate->allows('jobs.work') || ! $gate->allows('use-module', 'jobs')) {
            return [];
        }
        $number = preg_match('/^(?:job)?-?0*(\d{1,9})$/i', trim($q), $m) === 1 ? (int) $m[1] : null;
        $handle = $context->current()->handle();

        return array_values(Job::query()
            ->when(! $gate->allows('jobs.manage'), fn ($b) => $b->where('assigned_to', (string) $request->user()?->getAuthIdentifier()))
            ->where(fn ($w) => $w->where('customer_name', 'like', '%'.$q.'%')->orWhere('subject', 'like', '%'.$q.'%')
                ->when($number !== null, fn ($w) => $w->orWhere('number', $number)))
            ->orderByDesc('created_at')->limit(5)->get()
            ->map(fn (Job $j) => ['title' => $j->label().' · '.$j->subject, 'detail' => $j->customer_name.' · '.str_replace('_', ' ', $j->stage),
                'href' => route('tenant.jobs.show', ['tenant' => $handle, 'job' => $j->id], false)])->all());
    }
}
