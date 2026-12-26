<?php

declare(strict_types=1);

namespace Wurk\Security\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Wurk\Security\Contracts\TrustFlags;
use Wurk\Security\Mail\TrustFlagMail;

/** Sprint 130: stored centrally (one list across every business), with an email to WURK's security address. */
final class TrustFlagStore implements TrustFlags
{
    public const LABELS = [self::REPORT => 'A website was reported', self::SITE_BLOCKED => 'A page was stopped from going live', self::CAMPAIGN_REVIEW => 'A first big campaign is waiting'];

    public function raise(string $kind, ?string $tenantId, string $summary, array $details = [], ?string $subjectId = null, ?string $site = null, ?string $contact = null): string
    {

        if ($tenantId !== null && $subjectId !== null) {
            $open = DB::table('trust_flags')->where('kind', $kind)->where('tenant_id', $tenantId)->where('subject_id', $subjectId)->where('status', 'open')->value('id');
            if (is_string($open)) {
                return $open;
            }
        }
        $id = strtolower((string) Str::ulid());
        DB::table('trust_flags')->insert(['id' => $id, 'kind' => $kind, 'tenant_id' => $tenantId, 'site' => $site === null ? null : mb_substr($site, 0, 255),
            'subject_id' => $subjectId, 'summary' => mb_substr($summary, 0, 255), 'details' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'contact' => $contact === null ? null : mb_substr($contact, 0, 255), 'status' => 'open', 'created_at' => now(), 'updated_at' => now()]);

        $to = (string) config('wurk.security.contact');
        if ($to !== '') {
            try {
                Mail::to($to)->queue(new TrustFlagMail(self::LABELS[$kind] ?? $kind, $summary, $site, 'https://'.config('wurk.domains.admin').'/trust'));
            } catch (\Throwable $e) {
                Log::warning('Trust flag email not sent', ['flag' => $id, 'error' => $e->getMessage()]);
            }
        }

        return $id;
    }

    public function isOpen(string $kind, string $tenantId, string $subjectId): bool
    {
        return DB::table('trust_flags')->where('kind', $kind)->where('tenant_id', $tenantId)
            ->where('subject_id', $subjectId)->where('status', 'open')->exists();
    }
}
