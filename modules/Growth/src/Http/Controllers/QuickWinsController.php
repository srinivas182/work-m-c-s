<?php

declare(strict_types=1);

namespace Wurk\Growth\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Wurk\Growth\Support\DailyBrief;

/** Today → the first week's quick wins (Sprint 85): the owner ticks one they've done another way. */
final readonly class QuickWinsController
{
    public function done(Request $request, DailyBrief $brief, string $key): RedirectResponse
    {
        abort_unless($brief->tick($key, (string) $request->user()?->getAuthIdentifier()), 404);

        return back()->with('status', __('Nice — one more done.'));
    }
}
