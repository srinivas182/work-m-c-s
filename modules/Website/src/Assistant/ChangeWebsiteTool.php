<?php

declare(strict_types=1);

namespace Wurk\Website\Assistant;

use Illuminate\Support\Facades\Auth;
use Wurk\Platform\Contracts\AssistantActionTool;
use Wurk\Platform\Contracts\AssistantRefused;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Exceptions\DraftConflict;
use Wurk\Website\Jobs\RenderProductPages;
use Wurk\Website\Jobs\RenderPublishedPage;
use Wurk\Website\Models\Page;
use Wurk\Website\Support\Pages;

/**
 * "Ask WURK" (Sprint 79): change what the website says — "make braids R350", "we're closed on Sundays now", "add a
 * question about parking", "take the gallery off the home page". The owner sees every change and a before-and-after
 * preview, then publishes. Undo puts each page back exactly as it was, if nobody has changed it since.
 */
final readonly class ChangeWebsiteTool implements AssistantActionTool
{
    public function __construct(private SiteEdits $edits, private Pages $pages, private TenantContext $context) {}

    public function name(): string
    {
        return 'change_website';
    }

    public function description(): string
    {
        $titles = $this->edits->titles();

        return 'Change what the business’s website says: words, prices, opening hours, list items, questions, or add or remove a section — on one page or on every page. '
            .'The owner sees a preview before it is published. Not for photos or the design.'.($titles !== '' ? ' The website’s pages: '.$titles.'.' : '');
    }

    public function parameters(): array
    {
        return [
            'page' => 'the page’s title, or "all" when the change may be on several pages (e.g. opening hours)',
            'request' => 'what to change, in the owner’s own words (any language), with every detail they gave (names, prices, times)',
        ];
    }

    public function permission(): string
    {
        return 'website.edit';
    }

    public function entitlement(): string
    {
        return 'website';
    }

    public function preview(array $params): array
    {
        $this->pages->ensureSite();
        $wanted = trim((string) ($params['page'] ?? ''));
        $found = $this->edits->pagesFor($wanted);
        if ($found === null || $found === []) {
            throw new AssistantRefused($found === [] ? 'Your website has no pages yet. Choose a design first in Website → Designs.'
                : 'There’s no page called “'.$wanted.'”. Your pages are: '.$this->edits->titles().'.');
        }
        $pages = [];
        foreach ($found as $p) {
            $pages[$p->slug] = ['title' => $p->title, 'doc' => $this->edits->current($p), 'page_id' => $p->id, 'revision' => $p->draft_revision];
        }
        $proposal = $this->edits->propose($pages, (string) ($params['request'] ?? ''), $this->key($params));

        $changes = $proposal['changes'];
        $kept = $this->edits->proposal($proposal['key']);
        foreach (array_keys((array) ($kept['pages'] ?? [])) as $slug) {
            $page = collect($found)->firstWhere('slug', $slug);
            if ($page instanceof Page && $page->published_version_id !== null && json_decode((string) $this->edits->live($page), true) !== json_decode($page->draft, true)) {
                $changes[] = 'Also publishes the changes you made to “'.$page->title.'” in the editor that weren’t published yet.';
            }
        }

        return [
            'summary' => count($proposal['changes']) === 1 ? 'Change your website' : 'Change your website ('.count($proposal['changes']).' changes)',
            'changes' => $changes,
            'preview' => route('tenant.website.preview', ['page' => $proposal['first'], 'proposal' => $proposal['key']], false),
        ];
    }

    public function apply(array $params): array
    {
        $key = $this->key($params);
        $proposal = $this->edits->proposal($key) ?? throw new AssistantRefused('Your website changed since I suggested this, or it’s more than an hour old. Ask again and I’ll start from what’s there now.');
        $by = Auth::id() === null ? null : (string) Auth::id();
        $undo = [];
        foreach ($proposal['pages'] as $slug => $p) {
            $page = Page::query()->whereKey((string) $p['page_id'])->first() ?? throw new AssistantRefused('The “'.$p['title'].'” page isn’t there any more.');
            $before = ['page' => $page->id, 'draft' => $page->draft, 'published' => $page->published_version_id];
            try {
                $revision = $this->pages->saveDraft($page, $p['doc'], $p['revision'], $by);
            } catch (DraftConflict) {
                throw new AssistantRefused('Someone changed the “'.$p['title'].'” page a moment ago. Ask again and I’ll start from what’s there now.');
            }
            $this->pages->publish($page->refresh(), 'Changed with Ask WURK', $by);
            $undo[] = [...$before, 'revision' => $revision];
        }
        $this->edits->forget($key);

        return ['done' => 'Done — your website is updated.', 'link' => route('tenant.website.preview', ['page' => $proposal['first'], 'mode' => 'published'], false), 'undo' => ['pages' => $undo]];
    }

    public function undo(array $undo): bool
    {
        $pages = [];
        foreach ((array) ($undo['pages'] ?? []) as $u) {
            $page = Page::query()->whereKey((string) ($u['page'] ?? ''))->first();
            if ($page === null || $page->draft_revision !== (int) ($u['revision'] ?? -1)) {
                return false; // changed again since: putting it back would lose that
            }
            $pages[] = [$page, $u];
        }
        foreach ($pages as [$page, $u]) {
            $page->update(['draft' => (string) $u['draft'], 'draft_revision' => $page->draft_revision + 1, 'published_version_id' => $u['published'] ?? null]);
            if (($u['published'] ?? null) !== null) {
                RenderPublishedPage::dispatch($this->context->id(), (string) $u['published']);
            }
            if ($page->is_home) {
                RenderProductPages::dispatch($this->context->id());
            }
        }

        return true;
    }

    /**
     * One proposal per request, so the preview, the confirmation and the change are the same edits.
     *
     * @param  array<string, mixed>  $params
     */
    private function key(array $params): string
    {
        return substr(hash('sha256', (string) json_encode([$this->name(), $params['page'] ?? '', $params['request'] ?? ''])), 0, 32);
    }
}
