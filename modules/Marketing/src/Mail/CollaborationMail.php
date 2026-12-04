<?php

declare(strict_types=1);

namespace Wurk\Marketing\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Sprint 77: a step in a paid collaboration, told to the creator: what happened and what to do next. */
final class CollaborationMail extends Mailable
{
    public function __construct(public readonly string $subjectLine, public readonly string $name, public readonly string $body, public readonly string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(text: 'marketing::mail.collaboration');
    }
}
