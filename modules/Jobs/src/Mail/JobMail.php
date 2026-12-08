<?php

declare(strict_types=1);

namespace Wurk\Jobs\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A job update for the customer, by email when there's no WhatsApp or SMS (Sprint 103). Plain text, with the job link. */
final class JobMail extends Mailable
{
    /** @param list<string> $lines */
    public function __construct(public readonly string $subjectLine, public readonly array $lines, public readonly string $link) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(text: 'jobs::mail.job');
    }
}
