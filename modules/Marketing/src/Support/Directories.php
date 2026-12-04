<?php

declare(strict_types=1);

namespace Wurk\Marketing\Support;

use Throwable;
use Wurk\Security\Contracts\PlatformSettings;

/**
 * WURK HQ's switches for the public directories (Sprint 67): the business directory (wurkafrica.com/find) and, from
 * Sprint 69, the influencer directory. Switched off, a directory's pages don't open, its links disappear from the
 * website, and businesses don't see it in their back office. Both start on, with samples on a new server (Sprint 71: the
 * influencer directory used to start off, so "Creators" was missing from the menu until HQ found the switch).
 */
final readonly class Directories
{
    public function __construct(private PlatformSettings $settings) {}

    public function businessesOn(): bool
    {
        return $this->on('directory.businesses');
    }

    public function influencersOn(): bool
    {
        return $this->on('directory.influencers');
    }

    /** Both start on; with no database yet (a new server, or the image's smoke test) they read as on, never an error page. */
    private function on(string $key): bool
    {
        try {
            return (bool) $this->settings->get($key, true);
        } catch (Throwable) {
            return true;
        }
    }

    public function set(string $which, bool $on, ?string $by): void
    {
        abort_unless(in_array($which, ['businesses', 'influencers'], true), 404);
        $this->settings->set('directory.'.$which, $on, $by);
    }
}
