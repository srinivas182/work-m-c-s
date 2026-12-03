<?php

declare(strict_types=1);

namespace Wurk\Referrals\Contracts;

/**
 * Making someone a partner of the current business from outside it (Sprint 69: an influencer accepts a business's
 * request). Inside the business's context. They earn at once, at the terms given (null = the programme's).
 */
interface PartnerEnrolment
{
    /** @return array{contact_id: string, code: string, link: string} */
    public function enrol(string $name, ?string $phone, ?string $email, ?int $rateBp, ?int $newCustomerCents, string $note): array;

    /** The partnership ended (either side): they earn nothing more; what they've earned stays theirs. */
    public function end(string $code): void;
}
