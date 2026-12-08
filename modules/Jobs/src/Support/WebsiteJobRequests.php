<?php

declare(strict_types=1);

namespace Wurk\Jobs\Support;

use Throwable;
use Wurk\Platform\Contracts\JobRequests;

/** Sprint 105: the website's quote form opens a job when the business uses jobs. */
final readonly class WebsiteJobRequests implements JobRequests
{
    public function __construct(private Jobs $jobs, private JobSettingsStore $settings) {}

    public function fromWebsite(string $name, ?string $phone, ?string $email, string $subject, string $problem): ?array
    {
        try {
            if (! $this->settings->enabled() || trim($problem) === '') {
                return null;
            }
            $job = $this->jobs->create(['customer_name' => $name, 'customer_phone' => $phone, 'customer_email' => $email,
                'subject' => $subject, 'problem' => $problem, 'source' => 'form'], null);

            return ['label' => $job->label(), 'link' => $this->jobs->link($job)];
        } catch (Throwable $e) {
            report($e);

            return null; // the enquiry is still kept: the business sees it either way
        }
    }
}
