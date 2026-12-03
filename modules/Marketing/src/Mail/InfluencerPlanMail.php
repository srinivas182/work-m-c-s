<?php

declare(strict_types=1);

namespace Wurk\Marketing\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** An influencer's paid plan (Sprint 69): ending in a few days (`ending`), or ended and back on Free (`ended`). */
final class InfluencerPlanMail extends Mailable
{
    public function __construct(
        public readonly string $kind,
        public readonly string $name,
        public readonly string $plan,
        public readonly string $date,
        public readonly int $freeLimit,
        public readonly int $working,
        public readonly string $url,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->kind === 'ending' ? "Your WURK {$this->plan} plan ends on {$this->date}" : "Your WURK {$this->plan} plan has ended");
    }

    public function content(): Content
    {
        return new Content(text: 'marketing::mail.influencer-plan');
    }
}
