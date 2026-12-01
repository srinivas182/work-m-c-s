<?php

declare(strict_types=1);

namespace Wurk\Billing\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The trial ends soon (Sprint 30.2): the date, what will be charged and how — or that a card is still needed. */
final class TrialEndingMail extends Mailable
{
    public function __construct(
        public readonly string $business,
        public readonly string $package,
        public readonly string $date,
        public readonly string $amount,
        public readonly ?string $card,
        public readonly string $billingUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->business}: your free trial ends on {$this->date}");
    }

    public function content(): Content
    {
        return new Content(text: 'billing::mail.trial-ending');
    }
}
