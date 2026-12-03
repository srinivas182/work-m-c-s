<?php

declare(strict_types=1);

namespace Wurk\Billing\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * After a free trial (Sprint 66): its last day (`last_day`), the website on its holding page (`held`) and the business
 * closed (`closed`). Each says what's switched off, what happens next and that paying restores everything at once.
 */
final class TrialNoticeMail extends Mailable
{
    public function __construct(
        public readonly string $kind,
        public readonly string $business,
        public readonly string $package,
        public readonly string $amount,
        public readonly string $date,
        public readonly string $billingUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: match ($this->kind) {
            'last_day' => "{$this->business}: your free trial ends today",
            'held' => "{$this->business}: your website is paused",
            default => "{$this->business} is closed — your data is kept until {$this->date}",
        });
    }

    public function content(): Content
    {
        return new Content(text: 'billing::mail.trial-notice');
    }
}
