<?php

declare(strict_types=1);

namespace Wurk\Crm\Contracts;

/** Leads for follow-up (forms, chats and quote requests open them). */
interface LeadBook
{
    /** Open a lead for a contact in the business's first pipeline, at its first stage; returns the lead's id. */
    public function open(string $contactId, string $title, string $source, ?int $valueCents = null, ?string $branchId = null, ?string $note = null): string;

    /**
     * Sprint 118.2: an enquiry from any channel (chat, form, WhatsApp, a call). It lands on the board as a new lead —
     * unless the contact already has an open lead: then it's added to that lead's history, so the board has one card
     * per person. Returns the lead's id.
     */
    public function enquiry(string $contactId, string $title, string $source, ?string $note = null): string;
}
