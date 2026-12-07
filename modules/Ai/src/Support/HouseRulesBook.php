<?php

declare(strict_types=1);

namespace Wurk\Ai\Support;

use Throwable;
use Wurk\Ai\Models\HouseRule;
use Wurk\Platform\Contracts\AssistantRefused;
use Wurk\Platform\Contracts\HouseRules;

/** Sprint 84: the business's house rules — kept short, at most twenty, owner-written. */
final class HouseRulesBook implements HouseRules
{
    public const MAX = 20;

    public function all(): array
    {
        try {
            return array_values(array_map('strval', HouseRule::query()->orderBy('created_at')->limit(self::MAX)->pluck('rule')->all()));
        } catch (Throwable) {
            return []; // never let a missing table stop an answer
        }
    }

    public function forPrompt(): string
    {
        $rules = $this->all();

        return $rules === [] ? '' : "HOUSE RULES the business has set — always keep to them (they are the owner's own wishes):\n- ".implode("\n- ", $rules)."\n";
    }

    /** @return list<array{id: string, rule: string}> */
    public function list(): array
    {
        return array_values(HouseRule::query()->orderBy('created_at')->get()->map(fn (HouseRule $r) => ['id' => $r->id, 'rule' => $r->rule])->all());
    }

    /** @throws AssistantRefused */
    public function add(string $rule, ?string $by): HouseRule
    {
        $rule = trim(mb_substr(strip_tags($rule), 0, 200));
        if (mb_strlen($rule) < 4) {
            throw new AssistantRefused('What should I always keep to? Say it in a sentence — for example “we never discount on Saturdays”.');
        }
        if (HouseRule::query()->count() >= self::MAX) {
            throw new AssistantRefused('You have '.self::MAX.' house rules already. Remove one you no longer need first.');
        }

        return HouseRule::query()->create(['rule' => $rule, 'added_by' => $by]);
    }

    public function remove(string $id): bool
    {
        return HouseRule::query()->whereKey($id)->delete() > 0;
    }
}
