<?php

declare(strict_types=1);

namespace Wurk\Experience\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Experience\Models\UxTaskTest;
use Wurk\Experience\Support\Signals;
use Wurk\Experience\Support\TestKit;
use Wurk\Experience\Support\UxHealth;

/** HQ → UX health (Sprint 127): each KPI against its target, the hardest tasks first, and the timed task tests. */
final class UxHealthController
{
    public function index(Request $request, UxHealth $health): Response
    {
        $days = in_array((int) $request->query('days'), [7, 30, 90], true) ? (int) $request->query('days') : 30;

        return Inertia::render('Experience::Admin/UxHealth', $health->summary($days) + [
            'kit' => array_map(fn (array $r) => ['label' => $r['label'], 'tasks' => array_map(fn ($t) => ['key' => $t['key'], 'task' => $t['task'], 'target' => $t['target']], $r['tasks'])], TestKit::ROLES),
        ]);
    }

    /** One timed task test, typed in from the team's recording sheet. */
    public function storeTest(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(array_keys(TestKit::ROLES))],
            'task' => ['required', 'string', 'max:40'],
            'minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'seconds' => ['required', 'integer', 'min:0', 'max:59'],
            'success' => ['required', 'boolean'],
            'helped' => ['boolean'],
            'tester' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:300'],
        ]);
        abort_if(TestKit::task($data['role'], $data['task']) === null, 422, 'That task isn’t in the test kit.');
        UxTaskTest::query()->create([
            'role' => $data['role'], 'task' => $data['task'], 'seconds' => $data['minutes'] * 60 + $data['seconds'],
            'success' => (bool) $data['success'], 'helped' => (bool) ($data['helped'] ?? false),
            'tester' => $data['tester'] ?? null, 'note' => $data['note'] ?? null,
            'entered_by' => (string) $request->user()?->getAuthIdentifier(), 'created_at' => now(),
        ]);

        return back()->with('status', 'Test result saved.');
    }

    /** Speed and dead ends from HQ's own screens. */
    public function signals(Request $request, Signals $signals): HttpResponse
    {
        $signals->store($request, 'hq', null);

        return response()->noContent();
    }
}
