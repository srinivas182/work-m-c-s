<?php

declare(strict_types=1);

namespace Wurk\Shop\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** 123.5: to a shopper who asked — the thing they wanted is back, with the link to it. Sent once. */
final class BackInStockMail extends Mailable
{
    public function __construct(public readonly string $business, public readonly string $product, public readonly string $link) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "It’s back: {$this->product} — {$this->business}");
    }

    public function content(): Content
    {
        return new Content(text: 'shop::mail.back-in-stock');
    }
}
