<?php

declare(strict_types=1);

namespace Wurk\Marketing\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Wurk\Platform\Contracts\SearchPings;

/** One IndexNow submission for one host (Sprint 28.4). A refusal is logged, never retried in a loop. */
final class PingIndexNow implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public const ENDPOINT = 'https://api.indexnow.org/indexnow';

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 600];

    /** @param list<string> $urls */
    public function __construct(public readonly string $host, public readonly array $urls) {}

    public function handle(SearchPings $pings): void
    {
        $key = $pings->key();
        if ($key === null) {
            return;
        }
        $response = Http::timeout(10)->acceptJson()->post(self::ENDPOINT, [
            'host' => $this->host, 'key' => $key, 'keyLocation' => 'https://'.$this->host.'/'.$key.'.txt', 'urlList' => $this->urls,
        ]);
        if ($response->serverError()) {
            $response->throw(); // retried with back-off
        }
        if (! $response->successful()) {
            Log::warning('IndexNow refused a ping', ['host' => $this->host, 'status' => $response->status()]);
        }
    }
}
