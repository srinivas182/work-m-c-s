<?php

declare(strict_types=1);

namespace Wurk\Website\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Crm\Contracts\ContactBook;
use Wurk\Messaging\Events\WhatsAppContactsSynced;
use Wurk\Messaging\Events\WhatsAppEchoed;
use Wurk\Messaging\Events\WhatsAppHistorySynced;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Models\ReceptionistConversation;
use Wurk\Website\Models\ReceptionistMessage;

/**
 * Coexistence in Chats (Sprint 88): the business keeps the WhatsApp Business app on its phone, on the number it also
 * connected to WURK — so Chats has to show both sides.
 *
 *  - A reply the owner types in the app shows in the conversation, as theirs; the AI receptionist then leaves that
 *    conversation to them (it won't answer over the owner).
 *  - The app's contacts become customers (names kept as the owner saved them; a removed contact stays a customer —
 *    their history is the business's).
 *  - Past chats, shared once when connecting (up to 180 days), fill in each conversation so it starts where it was.
 */
final readonly class CoexistenceSync
{
    public function __construct(private TenantContext $context, private ContactBook $contacts, private AuditLog $audit) {}

    public function echoed(WhatsAppEchoed $e): void
    {
        if ($e->text === '' || ReceptionistMessage::query()->where('external_id', $e->messageId)->exists()) {
            return;
        }
        $c = $this->conversation($e->to, 'person');
        $this->add($c, 'person', $e->text, $e->messageId, CarbonImmutable::instance($e->sentAt), ['from_phone' => true]);
        // The owner is answering on their phone: the AI receptionist steps back from this conversation.
        $c->update(['last_message_at' => now(), 'status' => in_array($c->status, ['ai', 'waiting'], true) ? 'person' : $c->status]);
    }

    public function contacts(WhatsAppContactsSynced $e): int
    {
        $added = 0;
        foreach ($e->contacts as $contact) {
            if ($contact['removed']) {
                continue;
            }
            $phone = '+'.$contact['phone'];
            if ($this->contacts->find($phone) === null) {
                $this->contacts->remember($contact['name'] !== '' ? $contact['name'] : $phone, $phone, null, 'whatsapp_contact', $contact['phone'], null, 'WhatsApp Business app contact');
                $added++;
            }
        }
        if ($added > 0) {
            $this->audit->record('website.whatsapp_contacts_synced', 'whatsapp', $this->context->id(), ['added' => $added]);
        }

        return $added;
    }

    public function history(WhatsAppHistorySynced $e): int
    {
        if ($e->declined) {
            $this->audit->record('website.whatsapp_history_declined', 'whatsapp', $this->context->id(), []);

            return 0;
        }
        $added = 0;
        foreach ($e->threads as $thread) {
            $c = $this->conversation($thread['phone'], 'closed'); // a past chat: nobody waits on it
            $known = ReceptionistMessage::query()->where('conversation_id', $c->id)->whereIn('external_id', array_column($thread['messages'], 'id'))->pluck('external_id')->all();
            foreach ($thread['messages'] as $m) {
                if (! in_array($m['id'], $known, true)) {
                    $this->add($c, $m['from_business'] ? 'person' : 'user', $m['text'], $m['id'], CarbonImmutable::instance($m['at']), ['history' => true]);
                    $added++;
                }
            }
            $latest = max([0, ...array_map(fn (array $m) => $m['at']->getTimestamp(), $thread['messages'])]);
            if ($c->last_message_at->getTimestamp() < $latest) {
                $c->update(['last_message_at' => CarbonImmutable::createFromTimestamp($latest)]);
            }
        }
        $this->audit->record('website.whatsapp_history_synced', 'whatsapp', $this->context->id(), ['phase' => $e->phase, 'progress' => $e->progress, 'messages' => $added]);

        return $added;
    }

    private function conversation(string $digits, string $status): ReceptionistConversation
    {
        $phone = '+'.$digits;
        $c = ReceptionistConversation::query()->where('channel', WhatsAppChats::CHANNEL)->where('phone', $phone)->where('status', '!=', 'closed')->latest('last_message_at')->first()
            ?? ReceptionistConversation::query()->where('channel', WhatsAppChats::CHANNEL)->where('phone', $phone)->latest('last_message_at')->first();
        if ($c !== null) {
            return $c;
        }
        $contact = $this->contacts->find($phone);
        $c = ReceptionistConversation::query()->create(['channel' => WhatsAppChats::CHANNEL, 'visitor' => hash('sha256', 'wa:'.$digits), 'status' => $status,
            'name' => $contact['name'] ?? null, 'phone' => $phone, 'contact_id' => $contact['id'] ?? null, 'last_message_at' => now(), 'keep' => true]);
        if ($c->contact_id === null) {
            $c->update(['contact_id' => $this->contacts->remember($phone, $phone, null, 'whatsapp_chat', $c->id, null, 'WhatsApp')]);
        }

        return $c;
    }

    /** @param array<string, mixed> $extra */
    private function add(ReceptionistConversation $c, string $role, string $text, string $externalId, CarbonImmutable $at, array $extra): void
    {
        DB::connection($this->context->connectionName())->transaction(function () use ($c, $role, $text, $externalId, $at, $extra): void {
            $position = (int) ReceptionistMessage::query()->where('conversation_id', $c->id)->lockForUpdate()->max('position') + 1;
            ReceptionistMessage::query()->create(['conversation_id' => $c->id, 'position' => $position, 'role' => $role,
                'content' => ['role' => $role === 'user' ? 'user' : 'assistant', 'content' => mb_substr($text, 0, 4096)] + ($role === 'person' ? ['person' => true] : []) + $extra,
                'external_id' => $externalId, 'delivery' => $role === 'person' ? 'sent' : null, 'created_at' => $at]);
        });
    }
}
