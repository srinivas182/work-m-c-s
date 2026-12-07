<?php

declare(strict_types=1);

namespace Wurk\Billing\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Sprint 90: an owner says they've paid WURK by bank transfer — finance checks the account and records it. */
final class EftSentMail extends Mailable
{
    public function __construct(public readonly string $business, public readonly string $amount, public readonly string $reference, public readonly string $tenantId) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "EFT to check: {$this->amount} from {$this->business}");
    }

    public function content(): Content
    {
        return new Content(text: 'billing::mail.eft-sent', with: [
            'link' => 'https://'.config('wurk.domains.admin').'/businesses/'.$this->tenantId.'/cash',
        ]);
    }
}
