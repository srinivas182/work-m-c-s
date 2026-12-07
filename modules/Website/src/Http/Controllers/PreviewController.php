<?php

declare(strict_types=1);

namespace Wurk\Website\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Platform\Contracts\AssistantRefused;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Assistant\SiteEdits;
use Wurk\Website\Contracts\ProductCatalog;
use Wurk\Website\Models\Page;
use Wurk\Website\Models\PageVersion;
use Wurk\Website\Support\Menus;
use Wurk\Website\Support\Pages;

/**
 * The whole site, rendered with the real blocks, inside the back office (Sprint 4.4)
 * until Sprint 5 serves public sites. "published" shows exactly the live version.
 */
final class PreviewController
{
    public function __invoke(Request $request, Pages $pages, Menus $menus, TenantContext $context): Response
    {
        $site = $pages->ensureSite();
        $mode = $request->query('mode') === 'published' ? 'published' : 'draft';
        $slug = (string) $request->query('page', '');
        // 79: a change Ask WURK suggested, before it's published ("Now" is what visitors see; "After" is with the change).
        $key = (string) $request->query('proposal', '');
        // 83: only the ideas the owner ticked ("only=0,2")
        $only = $request->filled('only') ? array_values(array_map('intval', array_filter(explode(',', (string) $request->query('only')), 'is_numeric'))) : null;
        try {
            $proposal = preg_match('/^[a-f0-9]{32}$/', $key) === 1 ? app(SiteEdits::class)->proposal($key, $only) : null;
        } catch (AssistantRefused) {
            $proposal = null;
        }
        $page = $slug === ''
            ? Page::query()->where('is_home', true)->first()
            : Page::query()->where('slug', $slug)->first();
        $proposed = $proposal['pages'][$page === null ? 'new:'.$slug : $page->slug] ?? null;
        if ($page === null && $proposed !== null) {
            $page = new Page(['title' => $proposed['title'], 'slug' => $slug, 'is_home' => false, 'draft' => '']); // a new page, not saved yet
        }
        abort_if($page === null, 404);

        $published = (string) PageVersion::query()->whereKey((string) $page->published_version_id)->value('content');
        $content = match (true) {
            $key !== '' && $mode === 'published' => $published,
            $key !== '' => $proposed !== null ? (string) json_encode($proposed['doc']) : ($published !== '' ? $published : $page->draft),
            $mode === 'draft' => $page->draft,
            default => $published,
        };
        $base = route('tenant.website.preview', [], false);
        $link = fn (string $href) => str_starts_with($href, '/')
            ? $base.'?'.http_build_query(array_filter(['page' => ltrim($href, '/'), 'mode' => $mode === 'published' ? 'published' : null, 'proposal' => $key !== '' ? $key : null,
                'only' => $only === null ? null : implode(',', $only)]))
            : $href;
        $resolved = $menus->resolve($site);
        $relink = function (array $items) use (&$relink, $link): array {
            return array_map(fn (array $i) => [...$i, 'href' => $link($i['href']), ...(isset($i['children']) ? ['children' => $relink($i['children'])] : [])], $items);
        };

        return Inertia::render('Website::Preview', [
            'mode' => $mode,
            'page' => ['title' => $page->title, 'slug' => $page->slug, 'is_home' => (bool) $page->is_home, 'published' => $page->published_version_id !== null],
            'content' => $content === '' ? null : json_decode($content, true),
            'branding' => $site->branding,
            'businessName' => $context->current()->displayName(),
            'menus' => ['header' => $relink($resolved['header']), 'footer' => $relink($resolved['footer'])],
            'products' => app(ProductCatalog::class)->published(),
            'pages' => Page::query()->orderBy('position')->get(['title', 'slug', 'is_home'])->toArray(),
            'proposal' => $key === '' ? null : ['key' => $key, 'expired' => $proposal === null, 'changes' => $proposal['changes'] ?? [], 'only' => $only,
                'pages' => array_values(array_map(fn (string $s) => str_starts_with($s, 'new:') ? substr($s, 4) : $s, array_keys((array) ($proposal['pages'] ?? []))))],
            'urls' => ['preview' => $base, 'pages' => route('tenant.website.pages', [], false), 'editor' => route('tenant.website.pages', [], false).'/'.$page->id.'/edit'],
        ]);
    }
}
