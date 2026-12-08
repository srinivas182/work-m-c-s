<?php

declare(strict_types=1);

namespace Wurk\Jobs\Support;

use Throwable;

/** Sprint 103: the Jobs menu item shows when the business uses jobs (on by default for workshops and trades). */
final readonly class JobsShown
{
    public function __construct(private JobSettingsStore $settings) {}

    public function __invoke(): bool
    {
        try {
            return $this->settings->enabled();
        } catch (Throwable) {
            return false;
        }
    }
}
