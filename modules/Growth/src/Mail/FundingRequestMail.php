<?php

declare(strict_types=1);

namespace Wurk\Growth\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** To a funding partner (Sprint 39): a business's request with what it agreed to share — or that it withdrew it. */
final class FundingRequestMail extends Mailable
{
    /** @param array<string, mixed> $snapshot */
    public function __construct(
        public readonly string $reference,
        public readonly string $partner,
        public readonly array $snapshot,
        public readonly int $amountCents,
        public readonly string $purpose,
        public readonly bool $withdrawn,
    ) {}

    public function envelope(): Envelope
    {
        $business = (string) ($this->snapshot['business'] ?? '');

        return new Envelope(subject: $this->withdrawn ? "Withdrawn: {$business}'s funding request ({$this->reference})" : "Funding request from {$business} via WURK ({$this->reference})");
    }

    public function content(): Content
    {
        return new Content(text: 'growth::mail.funding-request');
    }
}
