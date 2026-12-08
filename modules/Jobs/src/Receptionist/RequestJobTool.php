<?php

declare(strict_types=1);

namespace Wurk\Jobs\Receptionist;

use Illuminate\Validation\ValidationException;
use Wurk\Jobs\Support\Jobs;
use Wurk\Jobs\Support\JobSettingsStore;
use Wurk\Platform\Contracts\ReceptionistRefused;
use Wurk\Platform\Contracts\ReceptionistTool;

/**
 * Sprint 103: the business's AI receptionist takes a job request in the chat (website or WhatsApp) — what needs doing,
 * on what, and how to reach the customer — and gives them the link to follow it, approve the quote and message the team.
 */
final readonly class RequestJobTool implements ReceptionistTool
{
    public function __construct(private Jobs $jobs, private JobSettingsStore $settings) {}

    public function name(): string
    {
        return 'request_job';
    }

    public function description(): string
    {
        return 'Open a job for repair or service work (a car, an appliance, work at their home…) once you know what needs doing, on what, their name and mobile number, and they agreed to be contacted about it. The business then quotes; the customer follows and approves it on the link.';
    }

    public function parameters(): array
    {
        return ['type' => 'object', 'properties' => [
            'name' => ['type' => 'string'], 'phone' => ['type' => 'string'], 'email' => ['type' => 'string'],
            'subject' => ['type' => 'string', 'description' => 'What the work is on, e.g. "VW Polo 2016, CA 123-456" or "Geyser at 12 Oak Street"'],
            'problem' => ['type' => 'string', 'description' => 'What they need, in their words'],
            'at_their_place' => ['type' => 'boolean', 'description' => 'True when the work is done at the customer’s address'],
            'registration' => ['type' => 'string'], 'address' => ['type' => 'string'],
            'agreed_to_be_contacted' => ['type' => 'boolean'],
        ], 'required' => ['name', 'phone', 'subject', 'problem', 'agreed_to_be_contacted']];
    }

    public function capability(): string
    {
        return 'book';
    }

    public function entitlement(): string
    {
        return 'jobs';
    }

    public function run(array $arguments, array $context): array
    {
        if (! $this->settings->enabled()) {
            throw new ReceptionistRefused('This business doesn’t take job requests in the chat. Offer to pass the question to a person.');
        }
        if (($arguments['agreed_to_be_contacted'] ?? false) !== true) {
            throw new ReceptionistRefused('Ask whether they agree to be contacted about this job.');
        }
        $channel = (string) ($context['channel'] ?? 'web');
        try {
            $job = $this->jobs->create([
                'customer_name' => (string) ($arguments['name'] ?? ''), 'customer_phone' => (string) ($arguments['phone'] ?? $context['customer']['phone'] ?? ''),
                'customer_email' => (string) ($arguments['email'] ?? ''), 'subject' => (string) ($arguments['subject'] ?? ''), 'problem' => (string) ($arguments['problem'] ?? ''),
                'kind' => ($arguments['at_their_place'] ?? false) === true ? 'on_site' : 'bring_in',
                'details' => ['registration' => $arguments['registration'] ?? null, 'address' => $arguments['address'] ?? null],
                'source' => in_array($channel, ['whatsapp'], true) ? 'whatsapp' : 'chat',
            ], null);
        } catch (ValidationException $e) {
            throw new ReceptionistRefused(collect($e->errors())->flatten()->first() ?? 'Some details are missing.');
        }
        if (trim($job->customer_name) === '' || trim($job->subject) === '' || trim($job->problem) === '') {
            throw new ReceptionistRefused('Ask for their name, what the work is on, and what they need.');
        }

        return ['opened' => true, 'job' => $job->label(),
            'tell_the_customer' => 'The team will look at it and send a quote to approve on the link — nothing is done without their OK. They can follow the job and message the team there.',
            'card' => ['type' => 'job', 'job' => $job->label(), 'subject' => $job->subject, 'action' => ['label' => 'Follow your job', 'url' => $this->jobs->link($job)]]];
    }
}
