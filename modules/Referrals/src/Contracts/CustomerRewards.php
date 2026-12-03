<?php

declare(strict_types=1);

namespace Wurk\Referrals\Contracts;

/** What a customer sees of the referral programme in their portal (Sprint 13.6a). */
interface CustomerRewards
{
    /**
     * Null when the business isn't running a programme.
     *
     * Sprint 68: `kind` and `status` (a partner's), and for partners what the customers they brought spent and what they earned this month.
     *
     * @return array{code: string, link: string, referred: list<array{name: string, since: \DateTimeInterface}>, pending_cents: int, wallet_cents: int, expiry_months: int, kind: string, status: string, customers: int, sales_cents: int, earned_month_cents: int}|null
     */
    public function forContact(string $contactId): ?array;

    /**
     * Every reward and wallet movement for a customer (oldest first), for a copy of their data.
     *
     * @return list<array{at: \DateTimeInterface, kind: string, cents: int, available_at: \DateTimeInterface}>
     */
    public function statement(string $contactId): array;

    /** Record a wallet payout made outside WURK (EFT with a reference, or cash); never more than is available. Returns the amount. */
    public function payOut(string $contactId, int $cents, string $note): int;

    /** Close the customer's part in the programme (a deletion): pending rewards forfeited; their referral link stops working. */
    public function close(string $contactId): void;

    /**
     * What the customer may do about payouts, and their latest request.
     *
     * @return array{allowed: bool, min_cents: int, wallet_cents: int, latest: array{cents: int, status: string, last4: string, reason: string|null, asked: \DateTimeInterface}|null}
     */
    public function payouts(string $contactId): array;

    /**
     * Ask for a payout (reserved at once).
     *
     * @param  array{holder: string, bank: string, account: string, branch: string|null}  $bank
     *
     * @throws \DomainException a message for the customer
     */
    public function requestPayout(string $contactId, int $cents, array $bank): void;
}
