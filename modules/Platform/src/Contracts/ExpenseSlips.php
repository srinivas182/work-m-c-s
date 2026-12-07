<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

/**
 * A till slip photo read by WURK AI (Sprint 88: sent to WURK's WhatsApp number) — kept privately until the person
 * confirms the expense. Runs inside the business, for a person who looks after its money.
 */
interface ExpenseSlips
{
    /**
     * @return array{id: string, amount: string, vat: string, spent_on: string, category: string, note: string}
     *
     * @throws AssistantRefused when this person can't add expenses, or the slip couldn't be read
     */
    public function read(string $contents, string $mime, string $identityId): array;
}
