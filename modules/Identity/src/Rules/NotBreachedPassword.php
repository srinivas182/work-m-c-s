<?php

declare(strict_types=1);

namespace Wurk\Identity\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sprint 130: refuses passwords that appear in known data breaches (NIST SP 800-63B §5.1.1.2), checked with Have I
 * Been Pwned's k-anonymity range API — only the first 5 characters of the password's SHA-1 hash are sent, never the
 * password. Padding is asked for, so the response size gives nothing away. If the service is slow or down, the
 * password is allowed (the common-password list still applies).
 */
final class NotBreachedPassword implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '' || ! (bool) config('wurk.identity.password.breach_check', true)) {
            return;
        }
        $hash = strtoupper(sha1($value));
        try {
            $response = Http::timeout(3)->connectTimeout(2)->withHeaders(['Add-Padding' => 'true', 'User-Agent' => 'WURK password check'])
                ->get('https://api.pwnedpasswords.com/range/'.substr($hash, 0, 5));
        } catch (\Throwable $e) {
            Log::info('Breached-password check unavailable', ['error' => $e->getMessage()]);

            return;
        }
        if (! $response->successful()) {
            return;
        }
        $suffix = substr($hash, 5);
        foreach (preg_split('/\r?\n/', (string) $response->body()) ?: [] as $line) {
            [$tail, $count] = array_pad(explode(':', trim($line)), 2, '0');
            if ($tail === $suffix && (int) $count > 0) {
                $fail('This password has appeared in a data breach on another website, so criminals may already be trying it. Choose a different one — a short phrase only you would think of works well.');

                return;
            }
        }
    }
}
