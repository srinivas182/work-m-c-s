<?php

declare(strict_types=1);

namespace Wurk\Billing\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A closed business's data will be removed soon (Sprint 30b): download it or start again before the date. */
final class ClosedDataMail extends Mailable
{
    public function __construct(
        public readonly string $business,
        public readonly string $date,
        public readonly string $billingUrl,
        public readonly bool $removed,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->removed
            ? "{$this->business}: your data will be removed on {$this->date}"
            : "{$this->business}: your data is kept until {$this->date}");
    }

    public function content(): Content
    {
        return new Content(text: 'billing::mail.closed-data');
    }
}
