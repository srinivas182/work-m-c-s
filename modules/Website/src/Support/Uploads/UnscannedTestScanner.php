<?php

declare(strict_types=1);

namespace Wurk\Website\Support\Uploads;

use Illuminate\Support\Facades\Log;

/**
 * For a test server with no ClamAV (CLAMAV_HOST=off, docs/deployment/vps-testing.md): treats every file as clean,
 * so testers can use file uploads. Never used in production — there CLAMAV_HOST=off simply can't be reached and
 * files stay held, as with any unreachable scanner (WebsiteServiceProvider).
 */
final class UnscannedTestScanner implements VirusScanner
{
    public function scan(string $contents): string
    {
        Log::warning('Virus scanning is off on this test server (CLAMAV_HOST=off): a file was released unscanned.');

        return self::CLEAN;
    }
}
