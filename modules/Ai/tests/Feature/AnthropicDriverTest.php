<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Wurk\Ai\Drivers\AnthropicDriver;
use Wurk\Ai\Models\AiRequest;

uses(InteractsWithIdentity::class);

/* Sprint 75: newer Claude models think first, and their thinking counts toward max_tokens (RightAlly's 3 Dec 2026 fix). */

it('gives newer Claude models low thinking effort and room to think, and older ones what they were given', function () {
    $new = AnthropicDriver::params(['model' => 'claude-sonnet-5-5', 'max_tokens' => 300]);
    expect($new['max_tokens'])->toBe(AnthropicDriver::THINKING_ROOM)->and($new['output_config'])->toBe(['effort' => 'low'])->and($new)->not->toHaveKey('temperature');
    expect(AnthropicDriver::params(['model' => 'claude-haiku-5-5', 'max_tokens' => 8000])['max_tokens'])->toBe(8000);
    foreach (['claude-sonnet-4-5', 'claude-opus-4-1-20250805', 'claude-sonnet-4-20250514', 'claude-3-5-haiku-20241022', 'claude-haiku-4-5'] as $old) {
        expect(AnthropicDriver::params(['model' => $old, 'max_tokens' => 300]))->toBe(['model' => $old, 'max_tokens' => 300]);
    }
    foreach (['claude-sonnet-4-6', 'claude-opus-5', 'claude-fable-5-2', 'claude-mythos-5-2'] as $newer) {
        expect(AnthropicDriver::older($newer))->toBeFalse();
    }
});

it('asks again without an effort level when a model refuses one, and answers', function () {
    $calls = 0;
    Http::fake(['https://api.anthropic.com/*' => function (Request $r) use (&$calls) {
        $calls++;
        if (isset($r->data()['output_config'])) {
            return Http::response(['type' => 'error', 'error' => ['type' => 'invalid_request_error', 'message' => 'output_config.effort: not supported for this model']], 400);
        }

        return Http::response(['content' => [['type' => 'thinking', 'thinking' => '…'], ['type' => 'text', 'text' => 'OK']], 'usage' => ['input_tokens' => 5, 'output_tokens' => 2]]);
    }]);
    $r = (new AnthropicDriver)->complete('claude-sonnet-5-5', 'Reply with one word.', 'Say OK.', 20, 'key');
    expect($r['text'])->toBe('OK')->and($calls)->toBe(2);
});

it('lets HQ test every AI feature at once and see why AI calls failed', function () {
    $staff = $this->staffWithRole('super-admin', 'ops@wurk.co.za');
    AiRequest::query()->create(['task' => 'receptionist', 'provider' => 'anthropic', 'model' => 'claude-sonnet-5-5', 'status' => 'failed',
        'error' => 'Anthropic: max_tokens: too small', 'created_at' => now()->subDay()]);
    $this->actingAs($staff)->get($this->admin('/settings/ai'))->assertInertia(fn (Assert $p) => $p->where('failures.0.error', 'Anthropic: max_tokens: too small')->where('failures.0.count', 1));
    $results = $this->actingAs($staff)->postJson($this->admin('/settings/ai/test-all'))->assertOk()->json('results');
    expect($results)->not->toBeEmpty()->and(collect($results)->every(fn ($r) => array_key_exists('ok', $r) && array_key_exists('reason', $r)))->toBeTrue();
});
