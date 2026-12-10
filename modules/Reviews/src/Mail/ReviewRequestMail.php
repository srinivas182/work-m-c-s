<?php

declare(strict_types=1);

namespace Wurk\Reviews\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Sprint 110: "How was it?" by email, for a customer with no phone (or when SMS isn't on). Plain text. */
final class ReviewRequestMail extends Mailable
{
    public function __construct(public readonly string $subjectLine, public readonly string $body) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(text: 'reviews::mail.request', with: ['body' => $this->body]);
    }
}
