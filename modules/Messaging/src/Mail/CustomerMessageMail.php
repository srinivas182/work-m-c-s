<?php

declare(strict_types=1);

namespace Wurk\Messaging\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Wurk\Platform\Contracts\PublicBrand;

/**
 * A worded customer message (test sends, the auto-reply, reminders): plain text, and — Sprint 139 — an HTML copy in the
 * business's own look (its logo, name and colour), so every email a customer gets is clearly that business's.
 */
final class CustomerMessageMail extends Mailable
{
    use Queueable;

    /** @var array{name: string, logo: string|null, color: string, on: string}|null */
    public readonly ?array $brand;

    public function __construct(public readonly string $subjectLine, public readonly string $body)
    {
        $brand = app(PublicBrand::class)->current();
        if ($brand !== null && is_string($brand['logo']) && str_starts_with($brand['logo'], '/')) {
            $brand['logo'] = url($brand['logo']); // an email needs the full address
        }
        $this->brand = $brand;
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return $this->brand === null
            ? new Content(text: 'messaging::mail.customer-message')
            : new Content(html: 'messaging::mail.customer-message-html', text: 'messaging::mail.customer-message');
    }
}
