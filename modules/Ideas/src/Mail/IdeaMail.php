<?php

declare(strict_types=1);

namespace Wurk\Ideas\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Ideas news for an owner (Sprint 102): what they asked for is planned, being built or live — plain text, with a link. */
final class IdeaMail extends Mailable
{
    /** @param list<string> $lines */
    public function __construct(public readonly string $subjectLine, public readonly array $lines, public readonly string $link) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(text: 'ideas::mail.idea');
    }
}
