<?php

declare(strict_types=1);

namespace Wurk\Agents\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** 132: someone joined your team (directly under you). */
final class AgentTeamJoinedMail extends Mailable
{
    public function __construct(public readonly string $agent, public readonly string $newcomer, public readonly bool $pending, public readonly string $link) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->newcomer} joined your WURK team");
    }

    public function content(): Content
    {
        return new Content(text: 'agents::mail.team-joined');
    }
}
