<?php

declare(strict_types=1);

namespace Wurk\Support\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Wurk\Ai\Contracts\AiUnavailable;
use Wurk\Ai\Contracts\HelpAnswers;
use Wurk\Support\Models\SupportTicket;
use Wurk\Support\Support\SupportTargets;
use Wurk\Support\Support\Tickets;

/**
 * Sprint 81: a new ticket asking how to do something gets an answer from WURK's help centre within a minute, marked as
 * WURK AI's. Only when the help centre covers it; the ticket stays with WURK's team, and any reply goes to a person.
 */
final class AnswerTicketFromHelp implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 1; // never answer twice

    public int $timeout = 120;

    public function __construct(public readonly string $ticketId) {}

    public function handle(HelpAnswers $answers, Tickets $tickets, SupportTargets $targets): void
    {
        if (! (bool) $targets->all()['ai_answers']) {
            return;
        }
        $ticket = SupportTicket::query()->find($this->ticketId);
        if ($ticket === null || $ticket->status !== 'open' || $ticket->messages()->count() !== 1) {
            return; // someone has already answered, or the business has written again
        }
        $question = 'Subject: '.$ticket->subject."\n\n".mb_substr((string) $ticket->messages()->value('body'), 0, 3000);
        try {
            $a = $answers->answer($question, 'customer', $ticket->tenant_id);
        } catch (AiUnavailable) {
            return; // a person answers, as before
        }
        if ($a['answer'] !== null && trim($a['answer']) !== '') {
            $tickets->answerFromHelp($ticket, trim($a['answer']), $a['sources']);
        }
    }
}
