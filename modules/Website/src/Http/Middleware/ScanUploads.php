<?php

declare(strict_types=1);

namespace Wurk\Website\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Wurk\Website\Support\Uploads\VirusScanner;

/**
 * Dec 2026 security: every file uploaded in WURK's back offices (product photos, expense slips, the media library,
 * imports, logos…) is checked by ClamAV before any page or job sees it — not only visitors' form files and WhatsApp
 * media, which are scanned and held already. An infected file is refused in plain words and deleted. When the scanner
 * can't be reached, production refuses the upload (WURK_UPLOAD_SCAN_UNAVAILABLE=block); test servers let it through.
 * Files larger than ClamAV's stream limit (videos) are passed on and logged.
 */
final class ScanUploads
{
    public function __construct(private readonly VirusScanner $scanner) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->allFiles() === []) {
            return $next($request);
        }
        $max = (int) config('wurk.clamav.max_bytes', 25 * 1024 * 1024);
        foreach (self::files($request->allFiles()) as $field => $file) {
            $path = $file->getRealPath();
            if (! $file->isValid() || $path === false) {
                continue; // the page's own validation explains a failed upload
            }
            if ((int) $file->getSize() > $max) {
                logger()->info('upload.too_big_to_scan', ['bytes' => $file->getSize(), 'path' => $request->path()]);

                continue;
            }
            $verdict = $this->scanner->scan((string) file_get_contents($path));
            if ($verdict === VirusScanner::INFECTED) {
                @unlink($path);
                logger()->warning('upload.virus_blocked', ['path' => $request->path(), 'field' => $field]);

                throw ValidationException::withMessages([$field => __('This file has a virus or other harmful content, so it wasn’t uploaded. Please check the file and try again.')]);
            }
            if ($verdict === null) {
                // An error where uploads are refused (production); a warning on test servers, so Watchtower isn't flooded.
                self::blockWhenUnavailable()
                    ? logger()->error('upload.virus_scan_unavailable', ['path' => $request->path()])
                    : logger()->warning('upload.virus_scan_unavailable', ['path' => $request->path()]);
                if (self::blockWhenUnavailable()) {
                    throw ValidationException::withMessages([$field => __('We couldn’t check this file for viruses just now, so it wasn’t uploaded. Please try again in a few minutes.')]);
                }
            }
        }

        return $next($request);
    }

    private static function blockWhenUnavailable(): bool
    {
        $setting = config('wurk.clamav.when_unavailable');

        return is_string($setting) && $setting !== '' ? $setting === 'block' : app()->environment('production');
    }

    /**
     * @param  array<array-key, mixed>  $files
     * @return iterable<string, UploadedFile>
     */
    private static function files(array $files, string $prefix = ''): iterable
    {
        foreach ($files as $key => $value) {
            $name = $prefix === '' ? (string) $key : $prefix.'.'.$key;
            if ($value instanceof UploadedFile) {
                yield $name => $value;
            } elseif (is_array($value)) {
                yield from self::files($value, $name);
            }
        }
    }
}
