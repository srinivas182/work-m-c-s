<?php

declare(strict_types=1);

namespace Wurk\Jobs\Support;

use Throwable;
use Wurk\Jobs\Models\Job;

/** Sprint 103: the Jobs menu item shows when the business uses jobs (on by default for workshops and trades). */
final readonly class JobsShown
{
    public function __construct(private JobSettingsStore $settings) {}

    public function __invoke(): bool
    {
        try {
            return $this->settings->enabled() || Job::query()->exists(); // 111: never hide jobs a business already has
        } catch (Throwable) {
            return false;
        }
    }
}
