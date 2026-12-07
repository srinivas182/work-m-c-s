<?php

declare(strict_types=1);

namespace Wurk\Ai\Support;

use Illuminate\Support\Facades\Auth;
use Wurk\Platform\Contracts\AssistantActionTool;
use Wurk\Platform\Contracts\AssistantRefused;

/**
 * "Ask WURK" (Sprint 84): "remember that we never discount on Saturdays". A house rule every WURK AI working for the
 * business keeps to from then on. Undo forgets it.
 */
final readonly class RememberRuleTool implements AssistantActionTool
{
    public function __construct(private HouseRulesBook $rules) {}

    public function name(): string
    {
        return 'remember_rule';
    }

    public function description(): string
    {
        return 'Remember a house rule the business always wants kept — how they like things done, what never to offer, how to sound (e.g. "never discount on '
            .'Saturdays", "always sign off with Hi lovely"). Use when they say remember, always or never.';
    }

    public function parameters(): array
    {
        return ['rule' => 'the rule, in one plain sentence, in the owner’s words'];
    }

    public function permission(): string
    {
        return 'assistant.rules';
    }

    public function entitlement(): ?string
    {
        return null;
    }

    public function preview(array $params): array
    {
        $rule = trim((string) ($params['rule'] ?? ''));
        if (mb_strlen($rule) < 4) {
            throw new AssistantRefused('What should I always keep to? Say it in a sentence — for example “we never discount on Saturdays”.');
        }

        return ['summary' => 'Remember a house rule', 'changes' => ['From now on: “'.mb_substr($rule, 0, 200).'”', 'Every WURK AI working for you keeps to it — you can remove it any time.']];
    }

    public function apply(array $params): array
    {
        $rule = $this->rules->add((string) ($params['rule'] ?? ''), Auth::id() === null ? null : (string) Auth::id());

        return ['done' => 'Done — I’ll always keep to that.', 'link' => null, 'undo' => ['rule' => $rule->id]];
    }

    public function undo(array $undo): bool
    {
        $this->rules->remove((string) ($undo['rule'] ?? ''));

        return true;
    }
}
