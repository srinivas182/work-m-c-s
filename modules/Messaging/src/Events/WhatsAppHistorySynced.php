<?php

declare(strict_types=1);

namespace Wurk\Messaging\Events;

/**
 * Coexistence (Sprint 88): a chunk of the business's past chats from the WhatsApp Business app (up to 180 days, in
 * phases), so Chats starts with the conversation customers remember. `declined` when the owner chose not to share.
 */
final readonly class WhatsAppHistorySynced
{
    /** @param  list<array{phone: string, messages: list<array{id: string, from_business: bool, text: string, at: \DateTimeImmutable}>}>  $threads */
    public function __construct(public string $tenantId, public array $threads, public int $phase, public int $progress, public bool $declined = false) {}
}
