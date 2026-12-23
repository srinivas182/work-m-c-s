<?php

declare(strict_types=1);

namespace Wurk\Growth\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Growth\Models\CoachNote;
use Wurk\Growth\Support\Coach;
use Wurk\Growth\Support\DailyBrief;
use Wurk\Identity\Contracts\PeopleDirectory;
use Wurk\Platform\Contracts\DashboardTrends;
use Wurk\Tenancy\Contracts\TenantContext;

/** Reports → Weekly coach (Sprint 39): this week's three things to do, earlier weeks, and on/off. */
final readonly class CoachController
{
    public function __construct(private Coach $coach, private TenantContext $context) {}

    public function show(Request $request, PeopleDirectory $people): Response
    {
        return Inertia::render('Growth::Coach', [
            // 126.3: the week the coaching is about, so the tips sit next to the numbers behind them.
            'week' => app(DashboardTrends::class)->series(7, app(TenantContext::class)->current()->timezone(), app(TenantContext::class)->id()),
            'settings' => [...$this->coach->settings(), 'brief' => app(DailyBrief::class)->enabled()],
            'hasPhone' => $people->verifiedPhone((string) $request->user()?->getAuthIdentifier()) !== null,
            'notes' => CoachNote::query()->orderByDesc('week_of')->limit(12)->get()->map(fn (CoachNote $n) => ['id' => $n->id, 'week_of' => $n->week_of->toDateString(),
                'tips' => $n->tips, 'helpful' => $n->helpful])->all(),
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $d = $request->validate(['enabled' => ['required', 'boolean'], 'whatsapp' => ['required', 'boolean'], 'brief' => ['sometimes', 'boolean']]);
        $this->coach->save((bool) $d['enabled'], (bool) $d['whatsapp']);
        if (array_key_exists('brief', $d)) {
            app(DailyBrief::class)->setEnabled((bool) $d['brief']); // 85
        }

        return back()->with('status', $d['enabled'] ? 'Saved. Your coach writes every Monday morning.' : 'Your weekly coach is off.');
    }

    /** "Coach me now": this week's note, if there isn't one yet (once a week, so it isn't a running cost). */
    public function now(): RedirectResponse
    {
        $monday = CarbonImmutable::now($this->context->current()->timezone())->startOfWeek();

        return $this->coach->note($monday) === null
            ? back()->with('warning', 'WURK AI couldn’t write your coaching just now. Please try again in a few minutes.')
            : back()->with('status', 'Here are this week’s three things.');
    }

    public function helpful(Request $request, string $note): RedirectResponse
    {
        $d = $request->validate(['helpful' => ['required', Rule::in(['yes', 'no'])]]);
        CoachNote::query()->findOrFail($note)->update(['helpful' => $d['helpful']]);

        return back()->with('status', 'Thanks — it helps the coach get better.');
    }
}
