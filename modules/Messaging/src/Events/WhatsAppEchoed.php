<?php

declare(strict_types=1);

namespace Wurk\Messaging\Events;

/**
 * Coexistence (Sprint 88): the business replied from the WhatsApp Business app on its phone, on the number it also
 * connected to WURK. Dispatched inside the business's context, so Chats shows it — and the AI receptionist steps back.
 */
final readonly class WhatsAppEchoed
{
    public function __construct(public string $tenantId, public string $to, public string $text, public string $messageId, public string $type,
        public \DateTimeImmutable $sentAt) {}
}
