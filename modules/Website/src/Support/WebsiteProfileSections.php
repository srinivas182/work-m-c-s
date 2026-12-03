<?php

declare(strict_types=1);

namespace Wurk\Website\Support;

use Wurk\Platform\Contracts\ProfileSections;
use Wurk\Website\Models\Page;

/**
 * Sprint 72: the parts of a Shop Local profile, as sections of the business's website — where each is edited, and
 * adding one the design doesn't have (before the footer of the page it belongs on, as a draft the owner fills in and
 * publishes; the section fills in its own starting words and pictures).
 */
final readonly class WebsiteProfileSections implements ProfileSections
{
    /** Profile part → the website section that holds it. */
    public const TYPES = ['cover' => 'Hero', 'intro' => 'Hero', 'highlights' => 'Hero', 'about' => 'ImageText', 'prices' => 'ServicesPrices', 'photos' => 'Gallery',
        'team' => 'Team', 'faqs' => 'Faq', 'hours' => 'OpeningHours', 'contact' => 'Contact', 'accreditations' => 'Accreditations'];

    /** The page a new section goes on: the first of these the site has, else the home page. */
    private const PAGES = ['about' => ['about', 'about-us', 'our-story'], 'team' => ['about', 'about-us', 'team'], 'accreditations' => ['about', 'about-us'],
        'faqs' => ['faqs', 'faq', 'questions'], 'photos' => ['gallery', 'portfolio', 'our-work', 'work'], 'hours' => ['contact', 'visit', 'find-us'],
        'contact' => ['contact', 'contact-us'], 'prices' => ['prices', 'fees', 'services', 'menu'], 'cover' => [], 'intro' => [], 'highlights' => []];

    public function __construct(private Pages $pages) {}

    public function links(): array
    {
        $this->pages->ensureSite();
        $pages = Page::query()->orderBy('position')->get();
        $out = ['logo' => route('tenant.website.branding', [], false)];
        foreach (self::TYPES as $key => $type) {
            $page = $pages->first(fn (Page $p) => collect((array) (json_decode((string) $p->draft, true)['blocks'] ?? []))->contains('type', $type));
            $out[$key] = $page === null ? null : route('tenant.website.editor', ['page' => $page->id], false);
        }

        return $out;
    }

    public function add(string $key): ?string
    {
        $type = self::TYPES[$key] ?? null;
        if ($type === null) {
            return null;
        }
        if (($existing = $this->links()[$key] ?? null) !== null) {
            return $existing; // already there: edit it
        }
        $pages = Page::query()->orderBy('position')->get();
        $page = null;
        foreach (self::PAGES[$key] as $slug) {
            $page ??= $pages->firstWhere('slug', $slug);
        }
        $page ??= $pages->firstWhere('is_home', true) ?? $pages->first();
        if ($page === null) {
            return route('tenant.website.pages', [], false);
        }
        $doc = (array) json_decode((string) $page->draft, true);
        $blocks = array_values((array) ($doc['blocks'] ?? []));
        $new = ContentDocument::starter([$type])['blocks'][0];
        $at = count($blocks);
        foreach ($blocks as $i => $b) {
            if (($b['type'] ?? '') === 'Footer') {
                $at = $i;
                break;
            }
        }
        array_splice($blocks, $at, 0, [$new]);
        $page->update(['draft' => json_encode(ContentDocument::validate([...$doc, 'schema' => ContentDocument::SCHEMA, 'blocks' => $blocks]))]);

        return route('tenant.website.editor', ['page' => $page->id], false);
    }
}
