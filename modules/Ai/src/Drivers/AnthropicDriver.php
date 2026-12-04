<?php

declare(strict_types=1);

namespace Wurk\Ai\Drivers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Wurk\Ai\Contracts\ChatTool;

/**
 * Anthropic Messages API (POST /v1/messages).
 *
 * Sprint 75: newer Claude models (Sonnet and Opus 4.6 and later, the 5 family, Fable and Mythos) think before answering,
 * and the thinking counts toward max_tokens. With WURK's short limits (a 300-token welcome, an 800-token reply) an
 * answer could come back cut off or empty. For them this asks for low thinking effort (these are short, everyday
 * answers) and leaves room for the thinking; a model that doesn't take an effort level is asked again without one.
 * WURK never sends "temperature", which those models refuse (what broke RightAlly's AI on 3 Dec 2026).
 */
final class AnthropicDriver implements AiDriver, ChatDriver, VisionDriver
{
    /** Thinking counts toward max_tokens on newer models; this much room keeps a short answer from being cut off. */
    public const THINKING_ROOM = 4096;

    public function name(): string
    {
        return 'anthropic';
    }

    public function complete(string $model, string $system, string $prompt, int $maxTokens, string $apiKey): array
    {
        try {
            $r = self::send($apiKey, [
                'model' => $model, 'max_tokens' => $maxTokens, 'system' => $system,
                'messages' => [['role' => 'user', 'content' => $prompt]],
            ]);
        } catch (ConnectionException $e) {
            throw new ProviderFailed('Anthropic unreachable');
        }
        if (! $r->successful()) {
            throw new ProviderFailed('Anthropic: '.($r->json('error.message') ?? 'HTTP '.$r->status()));
        }
        $text = collect((array) $r->json('content'))->where('type', 'text')->pluck('text')->implode('');

        return ['text' => (string) $text, 'input_tokens' => (int) $r->json('usage.input_tokens'), 'output_tokens' => (int) $r->json('usage.output_tokens')];
    }

    public function see(string $model, string $system, string $prompt, string $image, string $mime, int $maxTokens, string $apiKey): array
    {
        try {
            $r = self::send($apiKey, [
                'model' => $model, 'max_tokens' => $maxTokens, 'system' => $system,
                'messages' => [['role' => 'user', 'content' => [
                    ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => $mime, 'data' => base64_encode($image)]],
                    ['type' => 'text', 'text' => $prompt],
                ]]],
            ]);
        } catch (ConnectionException $e) {
            throw new ProviderFailed('Anthropic unreachable');
        }
        if (! $r->successful()) {
            throw new ProviderFailed('Anthropic: '.($r->json('error.message') ?? 'HTTP '.$r->status()));
        }

        return ['text' => (string) collect((array) $r->json('content'))->where('type', 'text')->pluck('text')->implode(''),
            'input_tokens' => (int) $r->json('usage.input_tokens'), 'output_tokens' => (int) $r->json('usage.output_tokens')];
    }

    public function chat(string $model, string $system, array $items, array $tools, int $maxTokens, string $apiKey): array
    {
        try {
            $r = self::send($apiKey, array_filter([
                'model' => $model, 'max_tokens' => $maxTokens, 'system' => $system, 'messages' => self::messages($items),
                'tools' => array_map(fn (ChatTool $t) => ['name' => $t->name, 'description' => $t->description, 'input_schema' => $t->parameters], $tools),
            ]));
        } catch (ConnectionException $e) {
            throw new ProviderFailed('Anthropic unreachable');
        }
        if (! $r->successful()) {
            throw new ProviderFailed('Anthropic: '.($r->json('error.message') ?? 'HTTP '.$r->status()));
        }
        $blocks = collect((array) $r->json('content'));

        return [
            'text' => (string) $blocks->where('type', 'text')->pluck('text')->implode(''),
            'tool_calls' => ToolCalls::of($blocks->where('type', 'tool_use')->map(fn ($b) => [$b['id'] ?? '', $b['name'] ?? '', $b['input'] ?? []])),
            'input_tokens' => (int) $r->json('usage.input_tokens'), 'output_tokens' => (int) $r->json('usage.output_tokens'),
        ];
    }

    /**
     * One request, shaped for the model (see the class comment).
     *
     * @param  array<string, mixed>  $body
     */
    private static function send(string $apiKey, array $body): Response
    {
        $body = self::params($body);
        $post = fn (array $b) => Http::timeout(90)->acceptJson()->withHeaders(['x-api-key' => $apiKey, 'anthropic-version' => '2023-06-01'])
            ->post('https://api.anthropic.com/v1/messages', $b);
        $r = $post($body);
        if ($r->status() === 400 && isset($body['output_config']) && preg_match('/output_config|effort/i', (string) $r->json('error.message', '')) === 1) {
            unset($body['output_config']); // a model that doesn't take an effort level: ask again without one

            $r = $post($body);
        }

        return $r;
    }

    /**
     * The body for the model: newer models get low thinking effort and room for their thinking; older ones as given.
     *
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public static function params(array $body): array
    {
        if (self::older((string) ($body['model'] ?? ''))) {
            return $body;
        }

        return [...$body, 'max_tokens' => max((int) ($body['max_tokens'] ?? 0), self::THINKING_ROOM), 'output_config' => ['effort' => 'low']];
    }

    /** Claude 2 and 3, and the 4 family up to 4.5 (claude-sonnet-4-5, claude-opus-4-1, claude-haiku-4-5, dated versions): no thinking by default. */
    public static function older(string $model): bool
    {
        return preg_match('/^claude-(2|instant|3)/', $model) === 1
            || preg_match('/^claude-(sonnet|opus|haiku)-4(-[0-5])?(-\d{8})?$/', $model) === 1
            || preg_match('/^claude-(sonnet|opus|haiku)-4-[0-5]-/', $model) === 1;
    }

    /**
     * Anthropic's shape: tool calls are "tool_use" blocks in the assistant's message; their results are "tool_result"
     * blocks in the next user message (consecutive results share one message).
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    public static function messages(array $items): array
    {
        $out = [];
        foreach ($items as $item) {
            if ($item['role'] === 'tool') {
                $block = ['type' => 'tool_result', 'tool_use_id' => (string) $item['tool_call_id'], 'content' => (string) json_encode($item['content'])];
                $last = array_key_last($out);
                if ($last !== null && $out[$last]['role'] === 'user' && is_array($out[$last]['content']) && ($out[$last]['content'][0]['type'] ?? '') === 'tool_result') {
                    $out[$last]['content'][] = $block;
                } else {
                    $out[] = ['role' => 'user', 'content' => [$block]];
                }

                continue;
            }
            if ($item['role'] === 'assistant' && ! empty($item['tool_calls'])) {
                $content = (string) ($item['content'] ?? '') === '' ? [] : [['type' => 'text', 'text' => (string) $item['content']]];
                foreach ((array) $item['tool_calls'] as $call) {
                    $content[] = ['type' => 'tool_use', 'id' => (string) $call['id'], 'name' => (string) $call['name'], 'input' => (object) $call['arguments']];
                }
                $out[] = ['role' => 'assistant', 'content' => $content];

                continue;
            }
            $out[] = ['role' => (string) $item['role'], 'content' => (string) $item['content']];
        }

        return $out;
    }
}
