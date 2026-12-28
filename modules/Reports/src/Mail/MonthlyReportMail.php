<?php

declare(strict_types=1);

namespace Wurk\Reports\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Sprint 146: "Your month" — the monthly growth report to the business's owners. */
final class MonthlyReportMail extends Mailable
{
    /** @param array{month: string, headline: string, brought: list<string>, numbers: list<array{label: string, value: string, change: float|null, format: string}>, highlights: list<string>, next: list<array{title: string, detail: string, url: string|null}>} $report */
    public function __construct(public readonly string $business, public readonly array $report, public readonly string $link) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->business}: your {$this->report['month']}");
    }

    public function content(): Content
    {
        return new Content(text: 'reports::mail.month');
    }
}
