<?php

declare(strict_types=1);

namespace Wurk\Growth\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Platform\Contracts\BusinessFacts;
use Wurk\Platform\Contracts\RetentionTools;

/** Sprint 121.1: "Bring customers back" — every way to keep customers coming, on one page, with what's on and what to try. */
final readonly class RetentionController
{
    public function __invoke(RetentionTools $tools, BusinessFacts $facts): Response
    {
        return Inertia::render('Growth::Retention', ['tools' => $tools->all($facts->category())]);
    }

    /** Sprint 145: switch one tool on — or, with "journey", every after-visit step at once — with the recommended settings. */
    public function enable(Request $request, RetentionTools $tools, BusinessFacts $facts, AuditLog $audit): RedirectResponse
    {
        $key = (string) $request->validate(['key' => ['required', 'string', 'max:40']])['key'];
        $by = $request->user()?->getAuthIdentifier() === null ? null : (string) $request->user()->getAuthIdentifier();
        $keys = $key === 'journey' ? array_column(array_filter($tools->all($facts->category()), fn (array $t) => $t['step'] !== null && $t['canEnable']), 'key') : [$key];
        $on = array_values(array_filter($keys, fn (string $k) => $tools->enable($k, $by)));
        if ($on === []) {
            return back()->with('warning', __('Nothing to switch on here — it may already be on, or not in your package.'));
        }
        $audit->record('growth.retention_enabled', 'tenant', null, ['tools' => $on]);

        return back()->with('status', $key === 'journey' ? __('Your after-visit journey is on.') : __('Switched on.'));
    }
}
