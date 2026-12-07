<?php

declare(strict_types=1);

namespace Wurk\Messaging\Events;

/**
 * Coexistence (Sprint 88): the contacts in the business's WhatsApp Business app — all of them once after connecting,
 * then each one added, edited or removed. Dispatched inside the business's context.
 */
final readonly class WhatsAppContactsSynced
{
    /** @param  list<array{name: string, phone: string, removed: bool}>  $contacts */
    public function __construct(public string $tenantId, public array $contacts) {}
}
