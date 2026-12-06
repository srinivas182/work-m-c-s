<?php

declare(strict_types=1);

namespace Wurk\Website\Assistant;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Wurk\Platform\Contracts\AssistantActionTool;
use Wurk\Platform\Contracts\AssistantRefused;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Models\Page;
use Wurk\Website\Models\Site;
use Wurk\Website\Support\ContentDocument;
use Wurk\Website\Support\Menus;
use Wurk\Website\Support\Pages;

/**
 * "Ask WURK" (Sprint 79): a new page — "add a page about our wedding packages" — written by WURK AI from what the owner
 * said, shown in the website's menu, previewed before it's published. Undo takes it away again (and out of the menu),
 * if nobody has changed it since.
 */
final readonly class AddWebsitePageTool implements AssistantActionTool
{
    public function __construct(private SiteEdits $edits, private Pages $pages, private TenantContext $context) {}

    public function name(): string
    {
        return 'add_website_page';
    }

    public function description(): string
    {
        return 'Add a new page to the business’s website, written from what the owner says it should be about, and show it in the website’s menu. '
            .'The owner sees a preview before it is published.';
    }

    public function parameters(): array
    {
        return [
            'title' => 'the page’s name, short (e.g. "Wedding hair")',
            'about' => 'what the page should say, in the owner’s own words (any language), with every detail they gave',
            'menu' => '"yes" to show it in the website’s menu (the usual), or "no"',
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
        [$title, $slug] = $this->titleAndSlug($params);
        $doc = ContentDocument::starter(['Header', ['Text', ['heading' => $title]], 'Footer']);
        $proposal = $this->edits->propose(['new:'.$slug => ['title' => $title, 'doc' => $doc, 'page_id' => null, 'revision' => 0]],
            'This is a NEW page called “'.$title.'”. Write it from this: '.trim((string) ($params['about'] ?? $title)).'. Fill in the Text section and add the sections it needs.',
            $this->key($params));
        $menu = $this->wantsMenu($params) && $this->menuHasRoom();

        return [
            'summary' => 'Add a new page: '.$title,
            'changes' => ['A new page “'.$title.'” at /'.$slug, ...($menu ? ['Shown in your website’s menu'] : []), ...array_slice($proposal['changes'], 0, 12)],
            'preview' => route('tenant.website.preview', ['page' => $slug, 'proposal' => $proposal['key']], false),
        ];
    }

    public function apply(array $params): array
    {
        [$title, $slug] = $this->titleAndSlug($params);
        $key = $this->key($params);
        $proposal = $this->edits->proposal($key) ?? throw new AssistantRefused('This suggestion is more than an hour old. Ask again and I’ll write the page again.');
        $doc = $proposal['pages']['new:'.$slug]['doc'] ?? throw new AssistantRefused('Ask again and I’ll write the page again.');
        $by = Auth::id() === null ? null : (string) Auth::id();

        $page = $this->pages->create($title, $slug, $by);
        $this->pages->saveDraft($page, $doc, $page->refresh()->draft_revision, $by);
        $this->pages->publish($page->refresh(), 'Added with Ask WURK', $by);
        $inMenu = false;
        if ($this->wantsMenu($params) && $this->menuHasRoom()) {
            $site = Site::query()->findOrFail($this->context->id());
            $menus = (array) $site->menus;
            $menus['header'] = [...(array) ($menus['header'] ?? []), ['type' => 'page', 'page_id' => $page->id, 'label' => Str::limit($title, 40, '')]];
            $site->update(['menus' => $menus]);
            $this->pages->rerenderPublished(); // menus are part of every published page
            $inMenu = true;
        }
        $this->edits->forget($key);

        return ['done' => 'Done — “'.$title.'” is on your website'.($inMenu ? ' and in its menu.' : '.'),
            'link' => route('tenant.website.preview', ['page' => $slug, 'mode' => 'published'], false),
            'undo' => ['page' => $page->id, 'revision' => $page->refresh()->draft_revision, 'menu' => $inMenu]];
    }

    public function undo(array $undo): bool
    {
        $page = Page::query()->whereKey((string) ($undo['page'] ?? ''))->first();
        if ($page === null) {
            return true; // already gone
        }
        if ($page->draft_revision !== (int) ($undo['revision'] ?? -1)) {
            return false; // edited since: the owner deletes it in Website → Pages if they want
        }
        if (($undo['menu'] ?? false) === true && ($site = Site::query()->find($this->context->id())) !== null) {
            $menus = (array) $site->menus;
            $menus['header'] = array_values(array_filter((array) ($menus['header'] ?? []), fn ($i) => ($i['page_id'] ?? null) !== $page->id));
            $site->update(['menus' => $menus]);
        }
        $this->pages->delete($page);
        $this->pages->rerenderPublished();

        return true;
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{0: string, 1: string}
     */
    private function titleAndSlug(array $params): array
    {
        $title = Str::limit(trim(strip_tags((string) ($params['title'] ?? ''))), 60, '');
        $slug = Str::slug($title);
        if ($title === '' || $slug === '') {
            throw new AssistantRefused('What should the new page be called?');
        }
        if (in_array($slug, (array) config('website.reserved_slugs'), true) || Page::query()->where('slug', $slug)->exists()) {
            throw new AssistantRefused('There’s already a page at /'.$slug.'. Should I change that page instead, or give the new one another name?');
        }

        return [$title, $slug];
    }

    /** @param array<string, mixed> $params */
    private function wantsMenu(array $params): bool
    {
        return ! in_array(Str::lower(trim((string) ($params['menu'] ?? 'yes'))), ['no', 'false', 'n'], true);
    }

    private function menuHasRoom(): bool
    {
        return count((array) (Site::query()->find($this->context->id())?->menus['header'] ?? [])) < Menus::LIMITS['header'];
    }

    /** @param array<string, mixed> $params */
    private function key(array $params): string
    {
        return substr(hash('sha256', (string) json_encode([$this->name(), $params['title'] ?? '', $params['about'] ?? ''])), 0, 32);
    }
}
