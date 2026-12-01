<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

/**
 * Telling search engines a page is new or changed, straight away (Sprint 28.4): IndexNow for Bing, Yandex, Seznam,
 * Naver and the others that share it. Google reads the sitemaps' lastmod instead. Queued; failures never reach owners.
 */
interface SearchPings
{
    /** The public key search engines fetch from https://{host}/{key}.txt to check the pings are ours. */
    public function key(): ?string;

    /** @param list<string> $urls absolute https addresses on one host */
    public function changed(array $urls): void;
}
