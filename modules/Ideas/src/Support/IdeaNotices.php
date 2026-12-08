<?php

declare(strict_types=1);

namespace Wurk\Ideas\Support;

use Illuminate\Support\Facades\DB;
use Wurk\Ideas\Models\IdeaNotice;

/**
 * The thank-you pop-ups (Sprint 102): shown once to each person in the business's back office — the owner and staff —
 * for 30 days, then they lapse.
 */
final class IdeaNotices
{
    public const DAYS = 30;

    public static function add(string $tenantId, ?string $themeId, string $kind, string $title, string $body): IdeaNotice
    {
        return IdeaNotice::query()->create(['tenant_id' => $tenantId, 'theme_id' => $themeId, 'kind' => $kind, 'title' => $title, 'body' => $body]);
    }

    /** @return list<array{id: string, kind: string, title: string, body: string}> */
    public static function unread(string $tenantId, string $identityId): array
    {
        return array_values(IdeaNotice::query()->where('tenant_id', $tenantId)->where('created_at', '>=', now()->subDays(self::DAYS))
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('idea_notice_reads')->whereColumn('idea_notice_reads.notice_id', 'idea_notices.id')->where('identity_id', $identityId))
            ->orderBy('created_at')->limit(3)->get()
            ->map(fn (IdeaNotice $n) => ['id' => $n->id, 'kind' => $n->kind, 'title' => $n->title, 'body' => $n->body])->all());
    }

    public static function read(string $tenantId, string $noticeId, string $identityId): void
    {
        if (IdeaNotice::query()->whereKey($noticeId)->where('tenant_id', $tenantId)->exists()) {
            DB::table('idea_notice_reads')->insertOrIgnore(['notice_id' => $noticeId, 'identity_id' => $identityId, 'read_at' => now()]);
        }
    }
}
