<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Wurk\Ai\Models\AiRequest;
use Wurk\Watchtower\Models\Incident;
use Wurk\Watchtower\Support\AiChats;
use Wurk\Watchtower\Support\Recorder;
use Wurk\Watchtower\Support\SystemChecks;

/*
 * Sprint 90: Watchtower watches the server itself (disk and memory), and every WURK AI feature and provider — not
 * only the receptionist and the sales assistant.
 */

function aiStep(string $task, string $provider, string $model, string $status, ?string $error = null, int $ms = 800): void
{
    AiRequest::query()->create(['task' => $task, 'provider' => $provider, 'model' => $model, 'status' => $status, 'error' => $error,
        'cost_usd_micro' => 0, 'duration_ms' => $ms, 'created_at' => now()->subHour()->startOfHour()->addMinutes(10)]);
}

it('says when the server is running out of disk', function () {
    $gb = 1024 ** 3;
    expect(SystemChecks::disk('/', free: 40 * $gb, total: 100 * $gb))->toBeNull()
        ->and(SystemChecks::disk('/', free: 5 * $gb, total: 100 * $gb))->toStartWith('Only 5.0 GB (5%) of disk left')
        ->and(SystemChecks::disk('/', free: 1.5 * $gb, total: 10 * $gb))->toStartWith('Only 1.5 GB (15%)') // under 2 GB, whatever the share
        ->and(SystemChecks::disk('/', free: 0.0, total: 0.0))->toBeNull(); // can't tell
});

it('says when the server is running out of memory', function () {
    expect(SystemChecks::memory("MemTotal:  4000000 kB\nMemFree: 100 kB\nMemAvailable:  1000000 kB\n"))->toBeNull()
        ->and(SystemChecks::memory("MemTotal:  4000000 kB\nMemAvailable:  120000 kB\n"))->toStartWith('Only 117 MB (3%) of memory free')
        ->and(SystemChecks::memory(null))->toBeNull()
        ->and(SystemChecks::memory('nothing useful'))->toBeNull();
});

it('runs the server checks with the others unless they are switched off', function () {
    config(['wurk.watchtower.server_checks' => true]);
    $names = array_keys(app(SystemChecks::class)->run());
    expect($names)->toContain('server:disk', 'server:memory');

    DB::table('watchtower_checks')->delete();
    config(['wurk.watchtower.server_checks' => false]);
    expect(array_keys(app(SystemChecks::class)->run()))->not->toContain('server:disk');
});

it('raises one problem for a failing AI provider, naming the error and every feature it broke', function () {
    foreach (range(1, 3) as $i) {
        aiStep('assistant', 'anthropic', 'claude-sonnet-5-5', 'failed', 'HTTP 401: invalid x-api-key');
        aiStep('slip', 'anthropic', 'claude-sonnet-5-5', 'failed', 'HTTP 401: invalid x-api-key');
        aiStep('assistant', 'openai', 'gpt-5', 'succeeded'); // the fallback answered, so nobody noticed
    }
    aiStep('assistant', 'simulated', 'simulated', 'failed', 'whatever');
    aiStep('assistant', 'simulated', 'simulated', 'failed', 'whatever');
    aiStep('assistant', 'simulated', 'simulated', 'failed', 'whatever');

    expect(app(AiChats::class)->evaluate(app(Recorder::class)))->toBe(1);
    $i = Incident::query()->sole();
    expect($i->severity)->toBe('high')
        ->and($i->title)->toBe('AI provider failing: anthropic (claude-sonnet-5-5)')
        ->and($i->message)->toContain('6 of 6 requests', 'Ask WURK (assistant)', 'Reads expense slips (photos)', 'invalid x-api-key', 'Admin → Providers');

    expect(app(AiChats::class)->evaluate(app(Recorder::class)))->toBe(0); // each hour is looked at once
});

it('watches every AI feature for failures, and the live ones for slow replies', function () {
    foreach (range(1, 10) as $n) {
        aiStep('site_generation', 'anthropic', 'm', $n <= 3 ? 'failed' : 'succeeded', 'overloaded', ms: 40_000);
        aiStep('assistant', 'anthropic', 'm', 'succeeded', ms: $n <= 5 ? 20_000 : 900);
    }

    app(AiChats::class)->evaluate(app(Recorder::class));
    expect(Incident::query()->orderBy('title')->pluck('title')->all())->toBe(['AI failing: Write a website', 'Slow replies: Ask WURK (assistant)']);
});
