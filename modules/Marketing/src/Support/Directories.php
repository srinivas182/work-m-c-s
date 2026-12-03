<?php

declare(strict_types=1);

namespace Wurk\Marketing\Support;

use Wurk\Security\Contracts\PlatformSettings;

/**
 * WURK HQ's switches for the public directories (Sprint 67): the business directory (wurkafrica.com/find) and, from
 * Sprint 69, the influencer directory. Switched off, a directory's pages don't open, its links disappear from the
 * website, and businesses don't see it in their back office. The business directory starts on (with sample businesses
 * on a new server); the influencer directory starts off until HQ has approved its first influencers.
 */
final readonly class Directories
{
    public function __construct(private PlatformSettings $settings) {}

    public function businessesOn(): bool
    {
        return (bool) $this->settings->get('directory.businesses', true);
    }

    public function influencersOn(): bool
    {
        return (bool) $this->settings->get('directory.influencers', false);
    }

    public function set(string $which, bool $on, ?string $by): void
    {
        abort_unless(in_array($which, ['businesses', 'influencers'], true), 404);
        $this->settings->set('directory.'.$which, $on, $by);
    }
}
