<?php

declare(strict_types=1);

namespace Wurk\Platform\Support;

/**
 * Where WURK's stored files (photos, videos, uploads) are served or sent from, read from the configured disks. Shared by
 * the back office's and the business sites' security policies (Sprint 43 fix): files on the "public" disk are served
 * from APP_URL, which is neither app./admin./my. nor a business's own domain, so "'self'" never covers it.
 */
final class FileOrigins
{
    /** @return list<string> every disk's public URL or endpoint, and S3 buckets' direct-upload addresses */
    public static function urls(): array
    {
        $urls = [];
        foreach ((array) config('filesystems.disks', []) as $disk) {
            if (! is_array($disk)) {
                continue;
            }
            foreach (['url', 'endpoint'] as $key) {
                if (is_string($disk[$key] ?? null)) {
                    $urls[] = $disk[$key];
                }
            }
            if (($disk['driver'] ?? null) === 's3' && is_string($disk['bucket'] ?? null) && $disk['bucket'] !== '' && empty($disk['endpoint'])) {
                $urls[] = 'https://'.$disk['bucket'].'.s3.'.($disk['region'] ?? 'af-south-1').'.amazonaws.com'; // direct uploads to S3
            }
        }

        return $urls;
    }

    /** @return list<string> those addresses as CSP sources ("https://host[:port]"), WURK's own included */
    public static function all(): array
    {
        $out = [];
        foreach (self::urls() as $url) {
            $p = parse_url($url);
            if (is_array($p) && isset($p['host'], $p['scheme']) && in_array($p['scheme'], ['https', 'http'], true)) {
                $out[] = $p['scheme'].'://'.$p['host'].(isset($p['port']) ? ':'.$p['port'] : '');
            }
        }

        return array_values(array_unique($out));
    }
}
