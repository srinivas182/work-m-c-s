<?php

declare(strict_types=1);

namespace Wurk\Website\Support;

use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Throwable;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;
use Wurk\Website\Models\Page;
use Wurk\Website\Models\ScheduledPublish;

/**
 * Sprint 81: "publish this later". The draft at that time is what goes live (the owner can keep changing it until
 * then); the owner is told when it has. A new time replaces the old; clearing it keeps the page as it is.
 */
final readonly class ScheduledPublishing
{
    /** How far ahead a page can be scheduled. */
    public const MAX_DAYS = 90;

    public function __construct(private TenantContext $context, private AuditLog $audit) {}

    /** @throws ValidationException when the time is in the past or too far ahead */
    public function schedule(Page $page, ?CarbonImmutable $at, ?string $by): void
    {
        if ($at === null) {
            ScheduledPublish::query()->where('tenant_id', $this->context->id())->where('page_id', $page->id)->delete();
            $this->audit->record('website.publish_unscheduled', 'page', $page->id, ['title' => $page->title]);

            return;
        }
        if ($at->lt(now()->addMinutes(4)) || $at->gt(now()->addDays(self::MAX_DAYS))) {
            throw ValidationException::withMessages(['at' => 'Choose a time from a few minutes from now up to '.self::MAX_DAYS.' days ahead.']);
        }
        // Stored in the server's own time zone, as every timestamp is (so "due" compares like with like).
        ScheduledPublish::query()->updateOrCreate(['tenant_id' => $this->context->id(), 'page_id' => $page->id],
            ['publish_at' => $at->setTimezone((string) config('app.timezone')), 'scheduled_by' => $by]);
        $this->audit->record('website.publish_scheduled', 'page', $page->id, ['title' => $page->title, 'at' => $at->toIso8601String()]);
    }

    /** When a page of this business is due to go live, if it is. */
    public function when(string $pageId): ?CarbonImmutable
    {
        $row = ScheduledPublish::query()->where('tenant_id', $this->context->id())->where('page_id', $pageId)->first();

        return $row?->publish_at->toImmutable()->utc();
    }

    /**
     * @param  list<string>  $pageIds
     * @return array<string, string> page id => ISO time
     */
    public function forPages(array $pageIds): array
    {
        return ScheduledPublish::query()->where('tenant_id', $this->context->id())->whereIn('page_id', $pageIds)->get()
            ->mapWithKeys(fn (ScheduledPublish $s) => [$s->page_id => $s->publish_at->toImmutable()->utc()->toIso8601String()])->all();
    }

    /** Publishes everything that's due (every few minutes). Returns how many went live. */
    public function publishDue(): int
    {
        $done = 0;
        foreach (ScheduledPublish::query()->where('publish_at', '<=', now())->orderBy('publish_at')->limit(500)->get()->groupBy('tenant_id') as $tenantId => $rows) {
            $tenant = app(TenantDirectory::class)->activeAmong([(string) $tenantId])[0] ?? null;
            if ($tenant === null) {
                ScheduledPublish::query()->whereIn('id', $rows->pluck('id'))->delete(); // closed: nothing to publish to

                continue;
            }
            foreach ($rows as $row) {
                try {
                    $this->context->run($tenant, function () use ($row, $tenant, &$done): void {
                        $page = Page::query()->find($row->page_id);
                        if ($page !== null) {
                            app(Pages::class)->publish($page, 'Published as scheduled', $row->scheduled_by);
                            app(PushNotifications::class)->notify('website', $page->kind === 'post' ? 'Your post is live' : 'Your page is live', $page->title,
                                'https://'.config('wurk.domains.app').'/'.$tenant->handle().'/website/pages', 'website.edit');
                            $done++;
                        }
                    });
                } catch (Throwable $e) {
                    report($e);
                }
                $row->delete();
            }
        }

        return $done;
    }
}
