<?php

declare(strict_types=1);

namespace Wurk\Website\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Platform\Contracts\SearchPings;
use Wurk\Security\Contracts\TrustFlags;
use Wurk\Tenancy\Contracts\CustomDomains;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Exceptions\DraftConflict;
use Wurk\Website\Jobs\RenderProductPages;
use Wurk\Website\Jobs\RenderPublishedPage;
use Wurk\Website\Models\Page;
use Wurk\Website\Models\PageSlug;
use Wurk\Website\Models\PageVersion;
use Wurk\Website\Models\Site;
use Wurk\Website\Models\SiteLaunch;

/** Pages of the current business's website: drafts, publishing, versions. */
final class Pages
{
    public const RESTORE_DAYS = 30;

    /** Sprint 98: set while publishAll runs, so each page is drawn once at the end rather than as it is published. */
    private bool $deferRender = false;

    public function __construct(private readonly TenantContext $context, private readonly AuditLog $audit, private readonly Branding $branding) {}

    /** Every business gets a site with a home page the first time it's needed. */
    public function ensureSite(): Site
    {
        $site = Site::query()->find($this->context->id());
        if ($site !== null) {
            return $site;
        }

        return DB::connection($this->context->connectionName())->transaction(function (): Site {
            $site = Site::query()->create(['tenant_id' => $this->context->id(), 'branding' => $this->branding->defaults(), 'menus' => ['header' => [], 'footer' => [], 'mobile' => []], 'settings' => []]);
            Page::query()->create(['title' => 'Home', 'slug' => 'home', 'position' => 0, 'is_home' => true, 'draft' => json_encode(ContentDocument::starter(['Header', 'Hero', 'Footer']))]);

            return $site;
        });
    }

    public function create(string $title, ?string $slug, ?string $by): Page
    {
        $this->ensureSite();
        $slug = $this->checkSlug($slug ?? $title, null);

        return Page::query()->create([
            'title' => $title, 'slug' => $slug, 'position' => (int) Page::query()->max('position') + 1,
            'draft' => json_encode(ContentDocument::starter(['Header', ['Text', ['heading' => $title]], 'Footer'])), 'updated_by' => $by,
        ]);
    }

    /** @param  array{title: string, slug: string, seo_title?: string|null, seo_description?: string|null}  $data */
    public function update(Page $page, array $data): Page
    {
        $previousSlug = $page->slug;
        $page->update([
            'title' => $data['title'],
            'slug' => $slug = $page->is_home ? $page->slug : $this->checkSlug($data['slug'], $page->id),
            'seo_title' => $data['seo_title'] ?? null,
            'seo_description' => $data['seo_description'] ?? null,
        ]);
        if ($slug !== $previousSlug) {
            PageSlug::query()->updateOrCreate(['slug' => $previousSlug], ['page_id' => $page->id]); // old links keep working
            PageSlug::query()->whereKey($slug)->delete(); // the new address is a page again, not a redirect
        }

        return $page;
    }

    /** @param  list<string>  $ids  every page, in the new order */
    public function reorder(array $ids): void
    {
        $current = Page::query()->pluck('id')->map(fn ($id) => (string) $id)->sort()->values()->all();
        $given = $ids;
        sort($given);
        if ($given !== $current) {
            throw ValidationException::withMessages(['order' => 'The page list changed; refresh and try again.']);
        }
        foreach ($ids as $position => $id) {
            Page::query()->whereKey($id)->update(['position' => $position]);
        }
    }

    public function setHome(Page $page): void
    {
        DB::connection($this->context->connectionName())->transaction(function () use ($page): void {
            Page::query()->where('is_home', true)->update(['is_home' => false]);
            $page->update(['is_home' => true]);
        });
        $this->audit->record('website.home_changed', 'page', $page->id, ['title' => $page->title]);
    }

    public function delete(Page $page): void
    {
        if ($page->is_home) {
            throw ValidationException::withMessages(['page' => 'Choose another home page before deleting this one.']);
        }
        $page->delete();
        $this->audit->record('website.page_deleted', 'page', $page->id, ['title' => $page->title, 'restorable_until' => now()->addDays(self::RESTORE_DAYS)->toDateString()]);
    }

    public function restoreDeleted(string $id): Page
    {
        $page = Page::onlyTrashed()->whereKey($id)->where('deleted_at', '>', now()->subDays(self::RESTORE_DAYS))->firstOrFail();
        $slug = $page->slug;
        for ($i = 2; Page::query()->where('slug', $slug)->exists(); $i++) {
            $slug = $page->slug.'-'.$i; // its old address was reused meanwhile
        }
        $page->restore();
        $page->update(['slug' => $slug, 'position' => (int) Page::query()->max('position') + 1]);
        $this->audit->record('website.page_restored', 'page', $page->id, ['title' => $page->title]);

        return $page;
    }

    /** Pages deleted more than RESTORE_DAYS ago go for good, with their published versions and old addresses (16.6b). */
    public function purgeDeleted(\DateTimeInterface $before): int
    {
        $ids = Page::onlyTrashed()->where('deleted_at', '<', $before)->pluck('id')->all();
        if ($ids === []) {
            return 0;
        }
        PageVersion::query()->whereIn('page_id', $ids)->delete();
        PageSlug::query()->whereIn('page_id', $ids)->delete();
        Page::onlyTrashed()->whereIn('id', $ids)->forceDelete();

        return count($ids);
    }

    /**
     * Saves the draft only if nobody else saved since $expectedRevision.
     *
     * @return int the new revision
     */
    public function saveDraft(Page $page, mixed $document, int $expectedRevision, ?string $by): int
    {
        $clean = ContentDocument::validate($document);
        AiImagePlacement::check($clean);

        return DB::connection($this->context->connectionName())->transaction(function () use ($page, $clean, $expectedRevision, $by): int {
            $locked = Page::query()->whereKey($page->id)->lockForUpdate()->firstOrFail();
            if ($locked->draft_revision !== $expectedRevision) {
                throw new DraftConflict($locked->draft_revision, $locked->updated_by);
            }
            $locked->update(['draft' => json_encode($clean), 'draft_revision' => $locked->draft_revision + 1, 'updated_by' => $by]);

            return $locked->draft_revision;
        });
    }

    /**
     * @param  bool  $refreshOthers  a page going live for the first time appears in the other pages' menus, which are
     *                               baked into their HTML, so they're rendered again (off when publishing many at once)
     */
    public function publish(Page $page, ?string $note, ?string $by, bool $refreshOthers = true): PageVersion
    {
        $this->guard($page, $by);
        $first = $page->published_version_id === null;
        $version = DB::connection($this->context->connectionName())->transaction(function () use ($page, $note, $by): PageVersion {
            $locked = Page::query()->whereKey($page->id)->lockForUpdate()->firstOrFail();
            $version = PageVersion::query()->create([
                'page_id' => $locked->id,
                'number' => (int) PageVersion::query()->where('page_id', $locked->id)->max('number') + 1,
                'title' => $locked->title, 'content' => $locked->draft, 'note' => $note, 'published_by' => $by,
            ]);
            $locked->update(['published_version_id' => $version->id, ...($locked->kind === 'post' && $locked->posted_at === null ? ['posted_at' => now()] : [])]);

            // Rendered once, after the publish commits; visitors get the stored HTML (publishAll renders them all at the end).
            if (! $this->deferRender) {
                RenderPublishedPage::dispatch($this->context->id(), $version->id)->afterCommit();
            }
            $this->recordLaunch($page);

            if ($page->is_home && ! $this->deferRender) {
                RenderProductPages::dispatch($this->context->id()); // product pages use the home page's header and footer
            }

            return $version;
        });
        $this->audit->record('website.page_published', 'page', $page->id, ['title' => $page->title, 'version' => $version->number, 'note' => $note]);
        if ($first && $refreshOthers && ! $this->deferRender && ! $page->is_home && $this->inMenus($page)) { // the home page's link is always shown
            $this->rerenderPublished(); // Sprint 98: its link now appears in every page's menu
        }
        $this->tellSearchEngines($page);
        if ($page->kind === 'post' && ! $this->deferRender) {
            $this->rerenderShowing('LatestPosts'); // 32: the pages listing posts show the new one
        }

        return $version;
    }

    /** Re-renders the published pages that hold a section of $type (they show data that just changed). */
    public function rerenderShowing(string $type): void
    {
        foreach (Page::query()->whereNotNull('published_version_id')->get(['id', 'published_version_id']) as $p) {
            $content = (string) PageVersion::query()->whereKey($p->published_version_id)->value('content');
            if (str_contains($content, '"type":"'.$type.'"')) {
                RenderPublishedPage::dispatch($this->context->id(), (string) $p->published_version_id)->afterCommit();
            }
        }
    }

    /**
     * IndexNow (28.4): the page's address, on the business's own domain when it has a working one, goes to the search
     * engines straight away. Not for demos or businesses that aren't live; failures never reach the owner.
     */
    private function tellSearchEngines(Page $page): void
    {
        $tenant = $this->context->current();
        if ($tenant->isDemo() || ! $tenant->isActive()) {
            return;
        }
        $host = $tenant->handle().'.'.config('wurk.domains.root');
        foreach (app(CustomDomains::class)->list() as $d) {
            if ($d['primary'] && $d['status'] === 'active') {
                $host = $d['host'];
            }
        }
        app(SearchPings::class)->changed(['https://'.$host.($page->is_home ? '/' : '/'.ltrim($page->slug, '/'))]);
    }

    public function unpublish(Page $page): void
    {
        $page->update(['published_version_id' => null]);
        $this->audit->record('website.page_unpublished', 'page', $page->id, ['title' => $page->title]);
        if ($this->inMenus($page)) {
            $this->rerenderPublished(); // Sprint 98: and its link leaves every page's menu
        }
    }

    /** Makes an old version the draft again (publishing it is a separate, deliberate step). */
    public function restoreVersion(Page $page, PageVersion $version, ?string $by): int
    {
        abort_unless($version->page_id === $page->id, 404);
        $revision = DB::connection($this->context->connectionName())->transaction(function () use ($page, $version, $by): int {
            $locked = Page::query()->whereKey($page->id)->lockForUpdate()->firstOrFail();
            $locked->update(['draft' => $version->content, 'draft_revision' => $locked->draft_revision + 1, 'updated_by' => $by]);

            return $locked->draft_revision;
        });
        $this->audit->record('website.version_restored', 'page', $page->id, ['version' => $version->number]);

        return $revision;
    }

    private function checkSlug(string $wanted, ?string $exceptId): string
    {
        $slug = Str::slug($wanted);
        if ($slug === '' || strlen($slug) > 80) {
            throw ValidationException::withMessages(['slug' => 'Use letters, numbers and dashes (up to 80).']);
        }
        if (in_array($slug, (array) config('website.reserved_slugs'), true)) {
            throw ValidationException::withMessages(['slug' => 'That web address is reserved. Choose another.']);
        }
        if (Page::query()->where('slug', $slug)->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))->exists()) {
            throw ValidationException::withMessages(['slug' => 'Another page already uses that address.']);
        }

        return $slug;
    }

    /** The first time a business publishes its home page, record how long it took (time to launch). */
    private function recordLaunch(Page $page): void
    {
        if (! $page->is_home || SiteLaunch::query()->whereKey($this->context->id())->exists()) {
            return;
        }
        $created = $this->context->current()->createdAt();
        SiteLaunch::query()->create([
            'tenant_id' => $this->context->id(),
            'template_key' => Site::query()->find($this->context->id())?->template_key,
            'business_created_at' => $created,
            'launched_at' => now(),
            'minutes' => $created === null ? null : (int) max(0, round((now()->getTimestamp() - $created->getTimestamp()) / 60)),
        ]);
    }

    /**
     * Branding and menus are baked into published HTML: re-render every published page
     * (queued). Returns how many were queued.
     */
    /**
     * Sprint 98: publishes every page of the site at once (a new business at sign-up, or "Publish all pages"), then
     * renders them all again so each page's menu links to every other. Returns how many pages were published.
     */
    /**
     * Sprint 130: a page that asks for passwords or card details, or looks like a bank's or a well-known company's
     * login page, never goes live — whoever or whatever publishes it. WURK HQ hears about it.
     *
     * @throws ValidationException
     */
    private function guard(Page $page, ?string $by): void
    {
        $tenant = $this->context->current();
        $problem = app(PageSafety::class)->check((array) json_decode((string) $page->draft, true), $tenant->displayName());
        if ($problem === null) {
            return;
        }
        $this->audit->record('website.publish_blocked', 'page', $page->id, ['title' => $page->title, 'reason' => $problem['reason'], 'detail' => $problem['detail']]);
        app(TrustFlags::class)->raise(TrustFlags::SITE_BLOCKED, $tenant->tenantId(), $tenant->displayName().': “'.$page->title.'” was stopped ('.($problem['reason'] === 'sensitive' ? 'asks for sensitive details' : 'looks like a login or bank page').')',
            ['message' => $problem['detail'], 'reason' => $problem['reason'], 'by' => $by], $page->id, $tenant->handle().'.'.config('wurk.domains.root').'/'.ltrim((string) $page->slug, '/'));

        throw ValidationException::withMessages(['content' => $problem['message']]);
    }

    public function publishAll(?string $note, ?string $by): int
    {
        $pages = Page::query()->get();
        // Publish them all first, then draw each page once — every menu then already links to every page.
        $this->deferRender = true;
        try {
            foreach ($pages as $page) {
                $this->publish($page, $note, $by, refreshOthers: false);
            }
        } finally {
            $this->deferRender = false;
        }
        $this->rerenderPublished();

        return $pages->count();
    }

    /** Whether the site's header or footer menu links to this page (menus are baked into every published page). */
    private function inMenus(Page $page): bool
    {
        $menus = Site::query()->whereKey($this->context->id())->value('menus');

        return str_contains(is_string($menus) ? $menus : (string) json_encode($menus), '"'.$page->id.'"');
    }

    public function rerenderPublished(): int
    {
        RenderProductPages::dispatch($this->context->id()); // they share the header, footer and branding
        $versions = Page::query()->whereNotNull('published_version_id')->pluck('published_version_id');
        foreach ($versions as $versionId) {
            RenderPublishedPage::dispatch($this->context->id(), (string) $versionId)->afterCommit();
        }

        return $versions->count();
    }
}
