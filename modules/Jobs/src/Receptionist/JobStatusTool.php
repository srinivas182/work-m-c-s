<?php

declare(strict_types=1);

namespace Wurk\Jobs\Receptionist;

use Wurk\Jobs\Models\Job;
use Wurk\Jobs\Support\Jobs;
use Wurk\Jobs\Support\JobSettingsStore;
use Wurk\Platform\Contracts\ReceptionistRefused;
use Wurk\Platform\Contracts\ReceptionistTool;

/**
 * Sprint 103: "Where's my car?" — the receptionist tells customers where their own jobs are, with the link. Only jobs
 * on the number they've proved is theirs (WhatsApp, or a code in the chat), or a job number with its phone number.
 */
final readonly class JobStatusTool implements ReceptionistTool
{
    public function __construct(private Jobs $jobs, private JobSettingsStore $settings) {}

    public function name(): string
    {
        return 'job_status';
    }

    public function description(): string
    {
        return 'Where the customer’s own job is (stage, when it’s promised, whether a quote waits for their OK), with the link to follow it. Ask for their job number (JOB-0012) and, to be sure it’s theirs, the last 4 digits of their phone number or the registration — unless their number is already confirmed (WhatsApp).';
    }

    public function parameters(): array
    {
        return ['type' => 'object', 'properties' => [
            'job_number' => ['type' => 'string', 'description' => 'e.g. JOB-0012'],
            'check' => ['type' => 'string', 'description' => 'The last 4 digits of the phone number on the job, the whole number, or the registration'],
        ]];
    }

    public function capability(): string
    {
        return 'answer';
    }

    public function entitlement(): string
    {
        return 'jobs';
    }

    /** The last 4 (or more) digits of the job's phone number, or its registration, ignoring spaces and dashes. */
    private static function matches(Job $job, string $check): bool
    {
        $digits = preg_replace('/\D/', '', $check) ?? '';
        $phone = preg_replace('/\D/', '', (string) $job->customer_phone) ?? '';
        if (strlen($digits) >= 4 && $phone !== '' && (str_ends_with($phone, $digits) || str_ends_with($phone, ltrim($digits, '0')))) {
            return true;
        }
        $plate = fn (?string $v) => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $v) ?? '');
        $reg = $plate($job->details['registration'] ?? null);

        return $reg !== '' && strlen($plate($check)) >= 4 && $plate($check) === $reg;
    }

    public function run(array $arguments, array $context): array
    {
        $verified = ($context['customer']['verified'] ?? false) === true ? Jobs::phone($context['customer']['phone'] ?? null) : null;
        $number = (int) preg_replace('/\D/', '', (string) ($arguments['job_number'] ?? ''));
        $check = (string) ($arguments['check'] ?? $arguments['phone'] ?? '');
        $query = Job::query()->whereNull('closed_at')->latest()->limit(3);
        if ($verified !== null) {
            $jobs = $query->where('customer_phone', $verified)->when($number > 0, fn ($q) => $q->where('number', $number))->get();
        } elseif ($number > 0 && trim($check) !== '') {
            // The number is unique but runs in order, so it isn't enough alone: something only the customer knows goes with it.
            $jobs = $query->where('number', $number)->get()->filter(fn (Job $j) => self::matches($j, $check))->values();
        } else {
            throw new ReceptionistRefused('Ask for their job number (like JOB-0012) and the last 4 digits of their phone number or the registration.');
        }
        if ($jobs->isEmpty()) {
            throw new ReceptionistRefused('No open job matches. Check the job number and mobile number, or offer to pass it to a person.');
        }

        return ['jobs' => $jobs->map(fn (Job $j) => [
            'job' => $j->label(), 'on' => $j->subject, 'stage' => $this->settings->stage($j->stage)['label'],
            'ready_by' => $j->ready_by?->toIso8601String(), 'quote_waiting_for_their_ok' => $j->quote_status === 'sent',
            'card' => ['type' => 'job', 'job' => $j->label(), 'subject' => $j->subject, 'action' => ['label' => 'Follow your job', 'url' => $this->jobs->link($j)]],
        ])->values()->all()];
    }
}
