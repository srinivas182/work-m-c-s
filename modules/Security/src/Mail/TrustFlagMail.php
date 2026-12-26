<?php

declare(strict_types=1);

namespace Wurk\Security\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Sprint 130: tells WURK's security address that something needs a look. */
final class TrustFlagMail extends Mailable
{
    public function __construct(public readonly string $kindLabel, public readonly string $summary, public readonly ?string $site, public readonly string $link) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Trust and safety: '.$this->kindLabel);
    }

    public function content(): Content
    {
        return new Content(text: 'security::trust-flag-mail');
    }
}
