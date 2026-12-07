<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

/**
 * Sprint 84: what the business has told WURK to always keep to ("we never discount on Saturdays", "sign off with 'Hi
 * lovely'"). Every WURK AI that works for the business reads them: Ask WURK, website changes, the AI assistant that
 * answers customers, posts.
 */
interface HouseRules
{
    /** @return list<string> */
    public function all(): array;

    /** The rules as a block for an AI's instructions, or "" when there are none. */
    public function forPrompt(): string;
}
