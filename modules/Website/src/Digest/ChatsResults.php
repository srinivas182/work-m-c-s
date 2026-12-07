<?php

declare(strict_types=1);

namespace Wurk\Website\Digest;

use Carbon\CarbonImmutable;
use Wurk\Website\Models\ReceptionistConversation;

/**
 * What WURK did in chats (Sprint 85): customers the AI receptionist answered without a person, on the website or
 * WhatsApp. The bookings it made are counted by Bookings, with their value.
 */
final class ChatsResults
{
    /** @return list<array{label: string, count: int, cents: int}> */
    public function between(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $n = ReceptionistConversation::query()->where('replies', '>', 0)->where('created_at', '>=', $from->utc())->where('created_at', '<', $to->utc())->count();

        return [['label' => __('Customers your AI receptionist answered'), 'count' => $n, 'cents' => 0]];
    }
}
