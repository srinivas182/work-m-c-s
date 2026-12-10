<?php

declare(strict_types=1);

namespace Wurk\Jobs\Support;

use Throwable;
use Wurk\Platform\Contracts\JobRequests;

/** Sprint 105: the website's quote form opens a job when the business uses jobs. */
final readonly class WebsiteJobRequests implements JobRequests
{
    public function __construct(private Jobs $jobs, private JobSettingsStore $settings) {}

    public function fromWebsite(string $name, ?string $phone, ?string $email, string $subject, string $problem, array $answers = []): ?array
    {
        try {
            if (! $this->settings->enabled()) {
                return null;
            }
            // Sprint 108: cleaners and trades go to the customer (an on-site job, with the address the form asked for).
            $where = null;
            foreach ($answers as $q => $a) {
                if (preg_match('/\b(address|street|suburb|area|location)\b/i', $q) === 1 && trim($a) !== '') {
                    $where = trim(($where !== null ? $where.', ' : '').trim($a));
                }
            }
            $job = $this->jobs->create(['customer_name' => $name, 'customer_phone' => $phone, 'customer_email' => $email,
                'subject' => $subject, 'problem' => trim($problem) !== '' ? $problem : $subject, 'source' => 'form',
                'kind' => $this->settings->onSite() ? 'on_site' : 'bring_in', 'details' => $where !== null ? ['address' => $where] : []], null);

            return ['label' => $job->label(), 'link' => $this->jobs->link($job)];
        } catch (Throwable $e) {
            report($e);

            return null; // the enquiry is still kept: the business sees it either way
        }
    }

    public function usesJobs(): bool
    {
        try {
            return $this->settings->enabled();
        } catch (Throwable) {
            return false;
        }
    }
}
