<?php

declare(strict_types=1);

namespace Wurk\Support\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Identity\Contracts\PeopleDirectory;
use Wurk\Messaging\Contracts\WurkWhatsApp;
use Wurk\Support\Jobs\AnswerTicketFromHelp;
use Wurk\Support\Mail\TicketMail;
use Wurk\Support\Models\SupportAttachment;
use Wurk\Support\Models\SupportMessage;
use Wurk\Support\Models\SupportTicket;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * Support tickets (Sprint 16.3): opened from a business's back office, answered in WURK's inbox, emailed both ways.
 * Status: open (with WURK) → pending (with the business) → solved; any reply from the business reopens it.
 */
final readonly class Tickets
{
    /** Where a ticket opened from the WhatsApp help line says it came from (25.6). */
    public const HELP_LINE = 'WhatsApp help line';

    /** Sprint 81: who wrote an answer from the help centre (not a person). */
    public const AI_AUTHOR = '00000000000000000000000000';

    public function __construct(
        private SupportTargets $targets,
        private Screenshots $screenshots,
        private PeopleDirectory $people,
        private TenantDirectory $tenants,
        private AuditLog $audit,
    ) {}

    /**
     * @param  array{page?: string|null, browser?: string|null, last_error?: string|null}  $context
     * @param  list<UploadedFile>  $files
     */
    public function open(string $tenantId, string $by, string $subject, string $body, array $context, array $files): SupportTicket
    {
        $target = $this->targets->forTenant($tenantId);
        $ticket = DB::transaction(function () use ($tenantId, $by, $subject, $target, $context): SupportTicket {
            $number = (int) (SupportTicket::query()->lockForUpdate()->max('number') ?? 1000) + 1;

            return SupportTicket::query()->create([
                'number' => max(1001, $number), 'tenant_id' => $tenantId, 'opened_by' => $by, 'subject' => mb_substr(trim($subject), 0, 150),
                'status' => 'open', 'priority' => 'normal', 'package_key' => $target['package_key'], 'target_hours' => $target['hours'],
                'first_response_due_at' => $this->targets->due(now(), $target['hours']),
                'page' => $this->clip($context['page'] ?? null, 200), 'browser' => $this->clip($context['browser'] ?? null, 300),
                'last_error' => $this->clip($context['last_error'] ?? null, 500), 'last_activity_at' => now(),
            ]);
        });
        $this->addMessage($ticket, 'business', $by, $body, $files);
        $this->audit->record('support.ticket_opened', 'support_ticket', $ticket->id, ['number' => $ticket->number]);
        $this->tellWurk($ticket, "New ticket {$ticket->reference()} from {$this->business($ticket)}: {$ticket->subject}", $body);
        if (($context['page'] ?? null) !== self::HELP_LINE) {
            AnswerTicketFromHelp::dispatch($ticket->id)->afterCommit(); // 81: how-to questions answered from the help centre
        }

        return $ticket;
    }

    /** @param list<UploadedFile> $files */
    public function replyFromBusiness(SupportTicket $ticket, string $by, string $body, array $files): void
    {
        $this->addMessage($ticket, 'business', $by, $body, $files);
        $ticket->update(['status' => 'open', 'solved_at' => null, 'last_activity_at' => now()]);
        $this->tellWurk($ticket, "Reply on {$ticket->reference()} from {$this->business($ticket)}: {$ticket->subject}", $body);
    }

    /** WURK replies; the business is emailed. Solving with the reply asks them to rate it. */
    public function replyFromStaff(SupportTicket $ticket, string $staffId, string $body, bool $solve): void
    {
        $this->addMessage($ticket, 'staff', $staffId, $body, []);
        $ticket->update([
            'status' => $solve ? 'solved' : 'pending', 'solved_at' => $solve ? now() : null, 'last_activity_at' => now(),
            'first_responded_at' => $ticket->first_responded_at ?? now(),
        ]);
        $this->audit->record('support.replied', 'support_ticket', $ticket->id, ['number' => $ticket->number, 'solved' => $solve], ['platform' => true]);
        $this->tellBusiness($ticket, $solve ? "Solved: {$ticket->subject} ({$ticket->reference()})" : "WURK replied: {$ticket->subject} ({$ticket->reference()})",
            [$body, '', $solve ? 'We’ve marked this solved. Reply if it isn’t, or tell us how we did.' : 'Reply from your back office.']);
        if ($ticket->page === self::HELP_LINE) {
            $this->whatsAppReply($ticket, $body);
        }
    }

    /**
     * Sprint 81: an answer from the help centre, marked as WURK AI's. The ticket waits for the business; if it doesn't
     * help, their reply opens it again for a person (and the first-reply target still counts a person's reply).
     *
     * @param  list<array{title: string, url: string}>  $sources
     */
    public function answerFromHelp(SupportTicket $ticket, string $answer, array $sources): void
    {
        $body = $answer
            .($sources === [] ? '' : "\n\nFrom the help centre:\n".implode("\n", array_map(fn (array $s) => '• '.$s['title'].': '.$s['url'], array_slice($sources, 0, 3))))
            ."\n\n— WURK AI, from the help centre. Not what you needed? Reply here and a person from WURK will pick it up.";
        $this->addMessage($ticket, 'ai', self::AI_AUTHOR, $body, []);
        $ticket->update(['status' => 'pending', 'last_activity_at' => now()]);
        $this->audit->record('support.answered_from_help', 'support_ticket', $ticket->id, ['number' => $ticket->number], ['platform' => true]);
        $this->tellBusiness($ticket, "An answer to: {$ticket->subject} ({$ticket->reference()})", [$body, '', 'Reply from your back office if you still need help.']);
    }

    /**
     * A ticket from the WhatsApp help line (25.6): the reply goes back on WhatsApp too — as a message inside the 24-hour
     * window, else with the approved `wurk_help_reply` template.
     */
    private function whatsAppReply(SupportTicket $ticket, string $body): void
    {
        $phone = (string) preg_replace('/\D/', '', (string) $this->people->verifiedPhone($ticket->opened_by));
        $wa = app(WurkWhatsApp::class);
        if ($phone === '' || ! $wa->available()) {
            return;
        }
        $text = mb_substr(trim($body), 0, 900);
        if (! $wa->sendText($phone, "WURK support ({$ticket->reference()}):\n\n".$text)) {
            $wa->sendTemplate($phone, WurkWhatsApp::HELP_REPLY, [$ticket->reference(), mb_substr((string) preg_replace('/\s+/', ' ', $text), 0, 500)]);
        }
    }

    public function setStatus(SupportTicket $ticket, string $status, string $staffId): void
    {
        $ticket->update(['status' => $status, 'solved_at' => $status === 'solved' ? now() : null, 'last_activity_at' => now()]);
        $this->audit->record('support.status_changed', 'support_ticket', $ticket->id, ['number' => $ticket->number, 'status' => $status, 'by' => $staffId], ['platform' => true]);
    }

    /** Give the ticket to someone on WURK's support team (or nobody); they're emailed. */
    public function assign(SupportTicket $ticket, ?string $staffId, string $by): void
    {
        $ticket->update(['assignee_id' => $staffId]);
        $this->audit->record('support.assigned', 'support_ticket', $ticket->id, ['number' => $ticket->number, 'to' => $staffId, 'by' => $by], ['platform' => true]);
        $email = $staffId === null || $staffId === $by ? null : ($this->people->contacts([$staffId])[$staffId]['email'] ?? null);
        if ($email !== null) {
            Mail::to($email)->send(new TicketMail("Assigned to you: {$ticket->reference()} {$ticket->subject}", ["From {$this->business($ticket)}."], route('admin.support.show', ['number' => $ticket->number])));
        }
    }

    public function setPriority(SupportTicket $ticket, string $priority, string $by): void
    {
        $ticket->update(['priority' => $priority]);
        $this->audit->record('support.priority_changed', 'support_ticket', $ticket->id, ['number' => $ticket->number, 'priority' => $priority, 'by' => $by], ['platform' => true]);
    }

    /** A note only WURK sees — never emailed, never shown to the business. */
    public function note(SupportTicket $ticket, string $staffId, string $body): void
    {
        SupportMessage::query()->create(['ticket_id' => $ticket->id, 'author_type' => 'staff', 'author_id' => $staffId, 'body' => trim($body), 'internal' => true, 'created_at' => now()]);
    }

    public function rate(SupportTicket $ticket, string $rating, ?string $comment): void
    {
        $ticket->update(['rating' => $rating, 'rating_comment' => $this->clip($comment, 500)]);
        $this->tellWurk($ticket, "Rated {$rating}: {$ticket->reference()} {$ticket->subject}", (string) $comment);
    }

    /** @param list<UploadedFile> $files */
    private function addMessage(SupportTicket $ticket, string $type, string $by, string $body, array $files): SupportMessage
    {
        $message = SupportMessage::query()->create(['ticket_id' => $ticket->id, 'author_type' => $type, 'author_id' => $by, 'body' => trim($body), 'created_at' => now()]);
        foreach (array_slice($files, 0, 3) as $file) {
            $stored = $this->screenshots->store($ticket->id, $file);
            SupportAttachment::query()->create(['ticket_id' => $ticket->id, 'message_id' => $message->id, ...$stored, 'created_at' => now()]);
        }

        return $message;
    }

    private function tellWurk(SupportTicket $ticket, string $subject, string $body): void
    {
        // The support inbox, and whoever the ticket is assigned to.
        $to = array_values(array_unique(array_filter([
            $this->targets->inboxEmail(),
            $ticket->assignee_id === null ? null : ($this->people->contacts([$ticket->assignee_id])[$ticket->assignee_id]['email'] ?? null),
        ])));
        if ($to !== []) {
            Mail::to($to)->send(new TicketMail($subject, [Str::limit($body, 2000), '', 'Reply in the support inbox:'], route('admin.support.show', ['number' => $ticket->number])));
        }
    }

    /** @param list<string> $lines */
    private function tellBusiness(SupportTicket $ticket, string $subject, array $lines): void
    {
        $email = $this->people->contacts([$ticket->opened_by])[$ticket->opened_by]['email'] ?? null;
        $handle = $this->tenants->find($ticket->tenant_id)?->handle();
        if ($email !== null && $handle !== null) {
            Mail::to($email)->send(new TicketMail($subject, $lines, route('tenant.support.show', ['tenant' => $handle, 'number' => $ticket->number])));
        }
    }

    private function business(SupportTicket $ticket): string
    {
        return $this->tenants->find($ticket->tenant_id)?->displayName() ?? 'a business';
    }

    private function clip(?string $value, int $max): ?string
    {
        $v = $value === null ? '' : trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value) ?? '');

        return $v === '' ? null : mb_substr($v, 0, $max);
    }
}
