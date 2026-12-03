<?php

declare(strict_types=1);

namespace Wurk\Website\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Website\Support\Branding;
use Wurk\Website\Support\LegalPages;
use Wurk\Website\Support\TemplateDefinition;
use Wurk\Website\Support\Templates;

/**
 * Public preview of a published template (signup's "Preview" link). Drafts are never shown. `?primary=#rrggbb` and
 * `?secondary=#rrggbb` show it in other colours (Sprint 18.5b: every template is checked for contrast in many colours);
 * `?style=luxury|minimal|bold` in another of its three styles (20.1). For signup's live preview (27.3): `?name=` shows
 * the business's name, `?embed=1` leaves out the sample banner and page menu, and WURK's own pages may frame it.
 */
final class TemplatePreviewController
{
    public function __invoke(Request $request, string $template, Templates $templates): Response
    {
        $published = $templates->published($template) ?? abort(404);
        $name = trim(mb_substr(preg_replace('/\s+/u', ' ', (string) $request->query('name', '')) ?? '', 0, 80));
        $definition = $published['definition'];
        // {{business}} reads as the visitor's name for it, else the example business, as it will once the owner's site is built.
        $definition = LegalPages::fill($definition, ['business' => $name !== '' ? $name : (string) ($definition['sample']['business'] ?? 'Your business')]);
        $pageKey = (string) $request->query('page', '');
        /** @var list<array{key: string, title: string, is_home: bool, content: array<string, mixed>}> $list */
        $list = (array) $definition['pages'];
        $pages = collect($list);
        $page = ($pageKey === '' ? $pages->firstWhere('is_home', true) : $pages->firstWhere('key', $pageKey)) ?? abort(404);
        $base = route('website.template-preview', ['template' => $template], false);
        $href = fn (array $item) => $item['type'] === 'page' ? $base.'?page='.$item['page'] : $item['href'];
        $menu = fn (array $items) => array_map(fn (array $i) => ['label' => $i['label'], 'href' => $href($i), ...(isset($i['children']) ? ['children' => array_map(fn ($c) => ['label' => $c['label'], 'href' => $href($c)], $i['children'])] : [])], $items);

        return Inertia::render('Website::TemplatePreview', [
            'template' => ['key' => $published['template']->key, 'name' => $published['template']->name, 'category' => $published['template']->category?->name],
            'page' => ['key' => $page['key'], 'title' => $page['title']],
            'pages' => $pages->map(fn ($p) => ['key' => $p['key'], 'title' => $p['title']])->values()->all(),
            'content' => isset($definition['sample']) ? TemplateDefinition::withSample($page, $definition['sample']['blocks']) : $page['content'], // 41: the example business
            'branding' => [...(array) $definition['branding'], ...$this->style($request), ...$this->colours($request), 'logo' => null, 'favicon' => null],
            'menus' => ['header' => $menu($definition['menus']['header'] ?? []), 'footer' => $menu($definition['menus']['footer'] ?? [])],
            'previewBase' => $base,
            // 70: links inside the design (Book now → /booking) open the template's own pages, and booking works on
            // sample times, so the preview can be tried as a customer would.
            'slugs' => $pages->mapWithKeys(fn ($p) => [trim((string) ($p['slug'] ?? $p['key']), '/') => $p['key']])->all(),
            'bookApi' => $base.'/book',
            'businessName' => $name !== '' ? $name : ($definition['sample']['business'] ?? null),
            'embed' => $request->boolean('embed'),
        ]);
    }

    /** @return array<string, string> the style and the fonts and corners it brings */
    private function style(Request $request): array
    {
        $style = $request->query('style');

        return is_string($style) && isset(Branding::STYLE_PRESETS[$style]) ? ['style' => $style, ...Branding::STYLE_PRESETS[$style]] : [];
    }

    /** @return array{primary?: string, secondary?: string} */
    private function colours(Request $request): array
    {
        $out = [];
        foreach (['primary', 'secondary'] as $key) {
            $value = $request->query($key);
            if (is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1) {
                $out[$key] = strtoupper($value);
            }
        }

        return $out;
    }
}
