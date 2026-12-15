<?php

declare(strict_types=1);

namespace Wurk\Growth\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Wurk\Growth\Support\DailyBrief;
use Wurk\Growth\Support\ReadyChecklist;

/** Today → the first week's quick wins (Sprint 85): the owner ticks one they've done another way. */
final readonly class QuickWinsController
{
    public function done(Request $request, DailyBrief $brief, string $key): RedirectResponse
    {
        abort_unless($brief->tick($key, (string) $request->user()?->getAuthIdentifier()), 404);

        return back()->with('status', __('Nice — one more done.'));
    }

    /** Sprint 115.1: an optional "Get your business ready" step that isn't for this business. */
    public function skip(Request $request, ReadyChecklist $ready, string $key): RedirectResponse
    {
        abort_unless($ready->skip($key, (string) $request->user()?->getAuthIdentifier()), 404);

        return back()->with('status', __('Taken off your list. You’ll find it in its menu if you change your mind.'));
    }
}
