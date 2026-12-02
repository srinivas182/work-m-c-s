<?php

declare(strict_types=1);

namespace Wurk\Ai\Drivers;

use Wurk\Ai\Contracts\ChatTool;

/**
 * Stands in for a real provider until WURK's API keys arrive (and in tests).
 * Never used in production. Answers with valid JSON when asked for JSON.
 */
final class SimulatedDriver implements AiDriver, ChatDriver, VisionDriver
{
    /** Tests: make the next N calls fail (to exercise fallback and refunds). */
    public static int $failNext = 0;

    /** Tests: the exact text to answer with next, if set. */
    public static ?string $nextAnswer = null;

    /** @var list<string> Tests: answers for the next calls, in order (after). */
    public static array $answers = [];

    /**
     * Tests (19.1): the conversation's next steps, in order — each either `['tool' => name, 'arguments' => [...]]`
     * (one or more tool calls: `['tools' => [[name, args], ...]]`) or `['text' => '…']`. Empty: a plain answer.
     *
     * @var list<array<string, mixed>>
     */
    public static array $script = [];

    /** @var list<array{system: string, items: list<array<string, mixed>>, tools: list<string>}> Tests: what each chat step was given. */
    public static array $seen = [];

    /** @var list<string> Tests: the system prompt of each completion, in order. */
    public static array $systems = [];

    public function name(): string
    {
        return 'simulated';
    }

    public function complete(string $model, string $system, string $prompt, int $maxTokens, string $apiKey): array
    {
        if (app()->environment('production')) {
            throw new ProviderFailed('The simulated provider is never used in production.');
        }
        if (self::$failNext > 0) {
            self::$failNext--;
            throw new ProviderFailed('Simulated failure');
        }
        self::$systems = [...array_slice(self::$systems, -19), $system];
        $text = self::$nextAnswer ?? array_shift(self::$answers) ?? $this->fillSlots($prompt) ?? self::list($system)
            ?? (str_contains($system.$prompt, 'JSON') ? (string) json_encode(['note' => 'simulated']) : 'Simulated answer.');
        self::$nextAnswer = null;

        return ['text' => $text, 'input_tokens' => (int) ceil(strlen($system.$prompt) / 4), 'output_tokens' => (int) ceil(strlen($text) / 4)];
    }

    /** Tests: the photo is ignored; the answer is $nextAnswer / $answers as for text. */
    public function see(string $model, string $system, string $prompt, string $image, string $mime, int $maxTokens, string $apiKey): array
    {
        return $this->complete($model, $system, $prompt, $maxTokens, $apiKey);
    }

    /** For "write my website": fill every listed slot with clearly simulated copy. */
    /** "Reply with a JSON array of 3 strings" (the weekly coach, 39): that many simulated lines, so it can be tried without AI keys. */
    private static function list(string $system): ?string
    {
        if (preg_match('/JSON array of (\d+) strings/', $system, $m) !== 1) {
            return null;
        }

        return (string) json_encode(array_map(fn (int $i) => "Simulated suggestion {$i}: real advice appears once WURK AI has a provider key.", range(1, min(10, (int) $m[1]))));
    }

    private function fillSlots(string $prompt): ?string
    {
        if (preg_match('/SLOTS[^:]*: (\{.*\})\s*$/s', $prompt, $m) !== 1) {
            return null;
        }
        preg_match('/^Business: (.*)$/m', $prompt, $b);
        $business = trim($b[1] ?? 'Your business');
        $pages = [];
        foreach ((array) json_decode($m[1], true) as $page => $blocks) {
            foreach ((array) $blocks as $id => $fields) {
                foreach ((array) $fields as $field => $max) {
                    $pages[$page][$id][$field] = mb_substr("[Simulated] {$business} — {$field}", 0, (int) $max);
                }
            }
        }
        $seo = array_map(fn () => ['title' => "[Simulated] {$business}", 'description' => "[Simulated] {$business} — sample description."], $pages);

        return (string) json_encode(['pages' => $pages, 'seo' => $seo]);
    }

    public function chat(string $model, string $system, array $items, array $tools, int $maxTokens, string $apiKey): array
    {
        if (app()->environment('production')) {
            throw new ProviderFailed('The simulated provider is never used in production.');
        }
        if (self::$failNext > 0) {
            self::$failNext--;
            throw new ProviderFailed('Simulated failure');
        }
        self::$seen[] = ['system' => $system, 'items' => $items, 'tools' => array_map(fn (ChatTool $t) => $t->name, $tools)];
        $step = array_shift(self::$script) ?? ['text' => 'Simulated answer.'];
        $raw = isset($step['tool']) ? [[$step['tool'], $step['arguments'] ?? []]] : (array) ($step['tools'] ?? []);
        $calls = ToolCalls::of(array_map(fn ($c, $i) => ['sim-'.count(self::$seen).'-'.$i, $c[0] ?? '', $c[1] ?? []], $raw, array_keys($raw)));
        $text = (string) ($step['text'] ?? '');
        $in = (int) ceil(strlen($system.json_encode($items)) / 4);

        return ['text' => $text, 'tool_calls' => $calls, 'input_tokens' => $in, 'output_tokens' => (int) ceil((strlen($text) + strlen((string) json_encode($calls))) / 4)];
    }
}
