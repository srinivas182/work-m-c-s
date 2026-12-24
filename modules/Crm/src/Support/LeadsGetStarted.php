<?php

declare(strict_types=1);

namespace Wurk\Crm\Support;

use Illuminate\Support\Facades\Gate;
use Wurk\Crm\Models\Lead;
use Wurk\Platform\Contracts\GetStarted;

/** 128.3: "Get started with leads" on Leads — the first lead, a follow-up date, a won deal. */
final class LeadsGetStarted
{
    public static function register(GetStarted $g): void
    {
        $g->register('leads', __('Get started with leads'), ['tenant.leads'], [
            ['title' => __('Add a lead from a customer’s page'), 'url' => fn () => route('tenant.contacts'), 'done' => fn (): bool => Lead::query()->exists()],
            ['title' => __('Give a lead a follow-up date'), 'url' => null, 'done' => fn (): bool => Lead::query()->whereNotNull('follow_up_at')->exists()],
            ['title' => __('Move a lead to won or lost'), 'url' => null, 'done' => fn (): bool => Lead::query()->whereNotNull('closed_at')->exists()],
        ], fn (): bool => Gate::allows('leads.manage'));
    }
}
