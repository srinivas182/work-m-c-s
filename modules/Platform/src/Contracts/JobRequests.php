<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

/**
 * Sprint 105: a customer's request from the business's website (its quote form) becomes a job card when the business
 * uses jobs — the customer gets the link to follow it and approve the quote.
 */
interface JobRequests
{
    /**
     * @param  array<string, string>  $answers  the form's own questions and answers (Sprint 108: an address goes on the job)
     * @return array{label: string, link: string}|null null when the business doesn't use jobs
     */
    public function fromWebsite(string $name, ?string $phone, ?string $email, string $subject, string $problem, array $answers = []): ?array;

    /** Sprint 108: whether the current business uses jobs (its website then links to Track my job). */
    public function usesJobs(): bool;
}
