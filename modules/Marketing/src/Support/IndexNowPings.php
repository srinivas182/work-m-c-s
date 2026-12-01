<?php

declare(strict_types=1);

namespace Wurk\Marketing\Support;

use Wurk\Marketing\Jobs\PingIndexNow;
use Wurk\Platform\Contracts\SearchPings;

/**
 * IndexNow (Sprint 28.4): when WURK or a business publishes, the changed addresses go to the search engines that
 * share IndexNow, from the queue. Only where WURK_INDEXNOW is on (production by default): test servers stay quiet.
 */
final readonly class IndexNowPings implements SearchPings
{
    public function __construct(private SiteSettings $site) {}

    public function key(): ?string
    {
        $key = $this->site->all()['indexnow_key'];

        return $key === '' ? null : $key; // no database to keep one in yet
    }

    public function changed(array $urls): void
    {
        if (! (bool) config('wurk.seo.indexnow') || $urls === []) {
            return;
        }
        $byHost = [];
        foreach ($urls as $url) {
            $host = parse_url($url, PHP_URL_HOST);
            if (is_string($host) && $host !== '' && str_starts_with($url, 'https://')) {
                $byHost[strtolower($host)][] = $url;
            }
        }
        foreach ($byHost as $host => $list) {
            PingIndexNow::dispatch($host, array_values(array_unique(array_slice($list, 0, 1000))))->afterCommit();
        }
    }
}
