<?php

declare(strict_types=1);

namespace Wurk\Growth\Assistant;

use Wurk\Platform\Contracts\AssistantReadTool;
use Wurk\Platform\Contracts\MoneyFinders;
use Wurk\Platform\Money\Money;

/**
 * Ask WURK (Sprint 87): "where can I make more money this week?" — the money the modules found waiting (free time,
 * regulars due back, customers not seen in a while, no-shows, unanswered quotes, overdue invoices), what each could be
 * worth, and what to say to go after it.
 */
final readonly class MoneyFindersTool implements AssistantReadTool
{
    public function __construct(private MoneyFinders $finders) {}

    public function name(): string
    {
        return 'money_finders';
    }

    public function description(): string
    {
        return 'Find money the business is leaving on the table right now — free time, customers due back or not seen in a while, no-shows, quotes and invoices — with careful estimates and what to do about each.';
    }

    public function parameters(): array
    {
        return [];
    }

    public function permission(): string
    {
        return 'growth.coach';
    }

    public function entitlement(): ?string
    {
        return null; // each finder checks its own feature
    }

    public function read(array $params): string
    {
        $found = $this->finders->all();
        if ($found === []) {
            return 'Nothing stands out right now: no big gaps, no regulars overdue, nothing owed or waiting. Suggest a post or a special to keep customers coming.';
        }
        $lines = ['Estimates are careful (what happens if only some customers respond). Offer to do the most valuable one now.'];
        foreach ($found as $f) {
            $lines[] = '- '.$f['title'].($f['cents'] > 0 ? ' (about '.Money::format($f['cents']).')' : '').'. '.$f['detail']
                .($f['ask'] !== null ? ' To do it, the owner can say: "'.$f['ask'].'"' : ' Done on the screen: '.$f['url']);
        }

        return implode("\n", $lines);
    }
}
