<?php

declare(strict_types=1);

namespace Wurk\Experience\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Wurk\Access\Contracts\TeamDirectory;
use Wurk\Experience\Models\UxSurvey;
use Wurk\Experience\Models\UxTaskEvent;
use Wurk\Experience\Support\Signals;
use Wurk\Experience\Support\Tasks;
use Wurk\Platform\Contracts\GetStarted;
use Wurk\Tenancy\Contracts\TenantContext;

/** Sprint 127, from a business's back office: "Was that easy?", signals from real visits, and the SUS survey. */
final class ExperienceController
{
    public function __construct(private readonly TenantContext $context) {}

    /** The time a task took (sent as soon as it's done) and, when they answer, how easy it was; 0 = "not now". */
    public function rate(Request $request): Response
    {
        $data = $request->validate([
            'id' => ['required', 'ulid'],
            'seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
            'score' => ['nullable', 'integer', 'min:0', 'max:5'],
            'comment' => ['nullable', 'string', 'max:300'],
        ]);
        $event = UxTaskEvent::query()->whereKey($data['id'])->where('tenant_id', $this->context->id())
            ->where('who', $this->who($request))->where('created_at', '>=', now()->subHours(2))->first();
        if ($event !== null) {
            if (isset($data['seconds']) && $event->seconds === null) {
                $event->seconds = (int) $data['seconds'];
            }
            if (array_key_exists('score', $data) && $data['score'] !== null && $event->rated_at === null) {
                $event->score = $data['score'] > 0 ? (int) $data['score'] : null;
                $event->rated_at = now();
            }
            if (! empty($data['comment']) && $event->score !== null && $event->score <= 3) {
                $event->comment = trim((string) $data['comment']);
            }
            $event->save();
        }

        return response()->noContent();
    }

    public function signals(Request $request, Signals $signals): Response
    {
        $signals->store($request, 'business', $this->context->id());

        return response()->noContent();
    }

    /** The 10 SUS statements, answered 1 (strongly disagree) to 5 (strongly agree) — or "not now". */
    /** 128.3: put a "Get started" checklist away — for this person, in this business. */
    public function dismissStarted(Request $request, TenantContext $context, GetStarted $started): RedirectResponse
    {
        $module = (string) $request->validate(['module' => ['required', 'string', 'max:40']])['module'];
        abort_unless($started->has($module), 422);
        DB::table('ux_started_dismissed')->insertOrIgnore(['tenant_id' => $context->id(), 'who' => Tasks::who((string) $request->user()?->getAuthIdentifier()), 'module' => $module, 'at' => now()]);

        return back()->with('status', __('Put away. You’ll find each step in the menu.'));
    }

    public function survey(Request $request, TeamDirectory $team): Response
    {
        $data = $request->validate([
            'later' => ['boolean'],
            'answers' => [Rule::requiredIf(! $request->boolean('later')), 'array', 'size:10'],
            'answers.*' => ['integer', 'min:1', 'max:5'],
        ]);
        $who = $this->who($request);
        $identity = (string) $request->user()?->getAuthIdentifier();
        $role = collect($team->roster())->firstWhere('identity_id', $identity)['role'] ?? null;
        /** @var list<int> $answers */
        $answers = array_map('intval', array_values($data['answers'] ?? []));
        UxSurvey::query()->create([
            'tenant_id' => $this->context->id(), 'who' => $who, 'role' => is_string($role) ? $role : null,
            'score' => $request->boolean('later') ? null : self::sus($answers),
            'answers' => $request->boolean('later') ? null : $answers, 'created_at' => now(),
        ]);
        Cache::forget("ux:sus:$who");

        return response()->noContent();
    }

    /**
     * The standard SUS score, 0–100: odd statements are positive (answer − 1), even ones negative (5 − answer), and the
     * total is multiplied by 2.5. About 68 is average; 80 and over is an A.
     *
     * @param  list<int>  $answers
     */
    public static function sus(array $answers): int
    {
        $sum = 0;
        foreach ($answers as $i => $a) {
            $sum += $i % 2 === 0 ? $a - 1 : 5 - $a;
        }

        return (int) round($sum * 2.5);
    }

    private function who(Request $request): string
    {
        return Tasks::who((string) $request->user()?->getAuthIdentifier());
    }
}
