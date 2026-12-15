<?php

declare(strict_types=1);

namespace Wurk\Crm\Contracts;

/** The business's contacts: one per person, built from everything they do. */
interface ContactBook
{
    /**
     * Remember someone from a booking, order, class place, form reply or chat: matched by exact phone or email
     * (phones normalised), else a new contact. Returns the contact's id. Marketing consent is recorded only when given.
     */
    public function remember(string $name, ?string $phone, ?string $email, string $sourceType, string $sourceId, ?string $branchId, string $summary, ?string $consentSource = null): string;

    /**
     * Contacts' names, by id (for other modules' screens).
     *
     * @param  list<string>  $ids
     * @return array<string, string>
     */
    public function names(array $ids): array;

    /** The contact a source record (an order, booking, class place, sale…) belongs to, if any. */
    public function contactFor(string $sourceType, string $sourceId): ?string;

    /**
     * Find a customer by phone or email — normalised and matched exactly, like remember().
     *
     * @return array{id: string, name: string, phone: string|null, email: string|null}|null
     */
    public function find(?string $phone, ?string $email = null): ?array;

    /**
     * Contacts' emails, by id (only those that have one).
     *
     * @param  list<string>  $ids
     * @return array<string, string>
     */
    public function emails(array $ids): array;

    /**
     * A customer's history of the given kinds (e.g. order, booking, class, sale), newest first; no kinds = everything.
     *
     * @param  list<string>  $types
     * @return list<array{type: string, summary: string, at: \DateTimeInterface}>
     */
    public function history(string $contactId, array $types, int $limit = 50): array;

    /**
     * Link a record (e.g. an in-store sale) to a customer already known by id — as remember() does for a name and
     * phone; raises ContactRemembered the same way.
     */
    public function link(string $contactId, string $sourceType, string $sourceId, ?string $branchId, string $summary): void;

    /**
     * What the business holds about a customer, for a copy of their data (POPIA, Sprint 13.6e).
     *
     * @return array{name: string, phone: string|null, email: string|null, tags: list<string>, notes: string|null, marketing_consent_at: \DateTimeInterface|null, marketing_consent_source: string|null, since: \DateTimeInterface|null}|null
     */
    public function profile(string $contactId): ?array;

    /**
     * Erase a customer's personal details (an approved POPIA deletion): them and every record merged into them —
     * name becomes "Deleted customer"; phone, email, tags, notes and marketing consent cleared; enquiry and chat
     * summaries blanked. Orders, bookings and sales stay (records the law requires).
     */
    public function erase(string $contactId): void;

    /** The customer's language (24.2), found by number or email; null when not known (messages then use English). */
    public function locale(?string $phone, ?string $email = null): ?string;

    /** Set a customer's language (the business knows it, or the customer chose it on a page). */
    public function setLocale(string $contactId, ?string $locale): void;

    /**
     * Sprint 89: the customer's birthday (day and month only), for a birthday treat. With a consent source, it's also
     * their agreement to marketing (e.g. "Send me a birthday treat" on the booking form). Null clears it.
     */
    public function setBirthday(string $contactId, ?int $month, ?int $day, ?string $consentSource = null): void;

    /**
     * Sprint 119.1: the contacts behind other modules' records (e.g. the bookings of a service) — for audiences.
     *
     * @param  array<int, string>  $sourceIds
     * @return list<string>
     */
    public function idsFor(string $sourceType, array $sourceIds): array;
}
