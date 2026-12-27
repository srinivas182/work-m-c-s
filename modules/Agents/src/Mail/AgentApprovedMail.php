<?php

declare(strict_types=1);

namespace Wurk\Agents\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** 132: WURK approved someone who joined as an agent. */
final class AgentApprovedMail extends Mailable
{
    public function __construct(public readonly string $agent, public readonly string $link) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'You’re a WURK agent — start sharing');
    }

    public function content(): Content
    {
        return new Content(text: 'agents::mail.approved');
    }
}
