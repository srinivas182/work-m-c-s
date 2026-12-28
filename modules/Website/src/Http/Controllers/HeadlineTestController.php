<?php

declare(strict_types=1);

namespace Wurk\Website\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Models\HeadlineTest;
use Wurk\Website\Models\Site;
use Wurk\Website\Support\HeadlineHooks;
use Wurk\Website\Support\HeadlineTests;

/** Sprint 137: "Pick a hook" and "Test two headlines" in Easy edit. */
final class HeadlineTestController
{
    public function __construct(private readonly HeadlineTests $tests, private readonly TenantContext $context) {}

    /** The hooks for this business's industry, and its latest test with the numbers. */
    public function show(HeadlineHooks $hooks): JsonResponse
    {
        $key = Site::query()->whereKey($this->context->id())->value('template_key');

        return response()->json(['hooks' => $hooks->for(is_string($key) ? $key : null), 'test' => $this->card($this->tests->latest())]);
    }

    public function start(Request $request, AuditLog $audit): JsonResponse
    {
        $data = $request->validate([
            'block' => ['required', 'string', 'max:64'],
            'heading' => ['required', 'string', 'max:160'],
            'text' => ['nullable', 'string', 'max:400'],
            'primaryLabel' => ['nullable', 'string', 'max:40'],
        ]);
        $b = ['heading' => (string) $data['heading'], 'text' => isset($data['text']) ? (string) $data['text'] : null, 'primaryLabel' => isset($data['primaryLabel']) ? (string) $data['primaryLabel'] : null];
        $test = $this->tests->start((string) $data['block'], $b, Auth::id() === null ? null : (string) Auth::id());
        $audit->record('website.headline_test_started', 'headline_test', $test->id, ['b' => $test->b['heading']]);

        return response()->json(['test' => $this->card($test)]);
    }

    public function stop(string $test, AuditLog $audit): JsonResponse
    {
        $t = $this->find($test);
        $this->tests->stop($t);
        $audit->record('website.headline_test_stopped', 'headline_test', $t->id, []);

        return response()->json(['test' => $this->card($t->refresh())]);
    }

    public function keep(Request $request, string $test, AuditLog $audit): JsonResponse
    {
        $version = $request->validate(['version' => ['required', 'in:a,b']])['version'];
        $t = $this->find($test);
        $this->tests->keep($t, $version);
        $audit->record('website.headline_test_kept', 'headline_test', $t->id, ['version' => $version]);

        return response()->json(['test' => $this->card($t->refresh())]);
    }

    private function find(string $id): HeadlineTest
    {
        return HeadlineTest::query()->where('tenant_id', $this->context->id())->whereKey($id)->firstOrFail();
    }

    /** @return array<string, mixed>|null */
    private function card(?HeadlineTest $t): ?array
    {
        if ($t === null) {
            return null;
        }
        $rate = fn (int $l, int $v) => $v === 0 ? 0.0 : round($l / $v * 100, 1);

        return ['id' => $t->id, 'block' => $t->block_id, 'status' => $t->status, 'a' => $t->a, 'b' => $t->b,
            'views' => ['a' => $t->views_a, 'b' => $t->views_b], 'leads' => ['a' => $t->leads_a, 'b' => $t->leads_b],
            'rate' => ['a' => $rate($t->leads_a, $t->views_a), 'b' => $rate($t->leads_b, $t->views_b)],
            'startedAt' => $t->started_at->toIso8601String(), 'endedAt' => $t->ended_at?->toIso8601String(), 'applied' => $t->applied,
            'decidesAfter' => $t->started_at->copy()->addDays(HeadlineTests::MIN_DAYS)->toIso8601String(), 'minViews' => HeadlineTests::MIN_VIEWS];
    }
}
