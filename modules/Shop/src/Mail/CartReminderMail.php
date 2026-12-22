<?php

declare(strict_types=1);

namespace Wurk\Shop\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** 124.2: to a shopper who agreed — the cart they left, with a link that puts it back on any device (and a stop link). */
final class CartReminderMail extends Mailable
{
    public function __construct(
        public readonly string $business,
        public readonly string $name,
        public readonly string $item,
        public readonly int $step,
        public readonly ?string $code,
        public readonly int $percent,
        public readonly string $link,
        public readonly string $stop,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: match (true) {
            $this->code !== null => "{$this->percent}% off what you left — {$this->business}",
            $this->step === 1 => "You left something in your cart — {$this->business}",
            default => "Still thinking about it? — {$this->business}",
        });
    }

    public function content(): Content
    {
        return new Content(text: 'shop::mail.cart-reminder');
    }
}
