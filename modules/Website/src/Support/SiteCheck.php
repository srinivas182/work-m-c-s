<?php

declare(strict_types=1);

namespace Wurk\Website\Support;

use Wurk\Website\Models\Page;
use Wurk\Website\Models\PageVersion;
use Wurk\Website\Models\Site;

/**
 * "Check my site" (Sprint 80): what stops a website from working for its business, in plain words, most important
 * first — each with one way to fix it: open the page in Easy edit at the right place, or ask WURK to do it (Ask WURK
 * shows the change and a preview first). Advice only: nothing is changed here.
 */
final readonly class SiteCheck
{
    /** Designs' writing tips start like this ("Tell people when you opened…") — mirrors the editor's checks (30b). */
    private const TIP = '/^(Tell|Describe|Mention|Explain|Write|Share|List|Say|Introduce|Show|Give|Replace|Add your|Add the)\b/';

    private const TIP_FIELDS = ['text', 'intro', 'body', 'description', 'story', 'note'];

    /** A design's stand-in photo — mirrors TemplatePhotos::DEMO and the editor. */
    private const DEMO_PHOTO = '#/(?:images/)?templates/[a-z0-9-]+/[a-z0-9-]+-\d+\.webp#i';

    public function __construct(private Pages $pages) {}

    /**
     * @return array{score: int, issues: list<array{key: string, level: string, title: string, detail: string, page: string|null, fix: array{label: string, url?: string, ask?: string}}>}
     */
    public function run(): array
    {
        $site = $this->pages->ensureSite();
        $pages = Page::query()->where('kind', 'page')->orderBy('position')->get();
        $easy = fn (Page $p, ?string $block = null) => route('tenant.website.easy', ['page' => $p->id], false).($block ? '#'.$block : '');
        $issues = [];

        $home = $pages->firstWhere('is_home', true);
        if ($home instanceof Page && $home->published_version_id === null) {
            $issues[] = $this->issue('not-live', 'fix', 'Your website isn’t live yet', 'Visitors can’t see it until you publish your home page.', $home, ['label' => 'Open and publish', 'url' => $easy($home)]);
        }

        $contact = false;
        $menuIds = collect((array) ($site->menus['header'] ?? []))->merge((array) ($site->menus['footer'] ?? []))->pluck('page_id')->filter()->all();
        foreach ($pages as $page) {
            $doc = (array) json_decode((string) $page->draft, true);
            $blocks = array_values((array) ($doc['blocks'] ?? []));
            $live = $page->published_version_id === null ? null : (string) PageVersion::query()->whereKey($page->published_version_id)->value('content');
            $tips = $prices = $demo = [];
            $firstTip = $firstPrice = null;
            foreach ($blocks as $b) {
                $this->walk((array) ($b['props'] ?? []), function (string $key, mixed $value, array $owner) use ($b, &$tips, &$prices, &$demo, &$firstTip, &$firstPrice, &$contact): void {
                    if (is_string($value) && in_array($key, self::TIP_FIELDS, true) && preg_match(self::TIP, $value) === 1 && preg_match('/\bus\b/', $value) !== 1) {
                        $tips[$b['type']] = true;
                        $firstTip ??= $b['id'];
                    }
                    if ($key === 'price' && $value === 0 && isset($owner['name'])) {
                        $prices[] = (string) $owner['name'];
                        $firstPrice ??= $b['id'];
                    }
                    if (is_string($value) && preg_match(self::DEMO_PHOTO, $value) === 1) {
                        $demo[] = $b['id'];
                    }
                    if (is_string($value) && $value !== '' && (str_starts_with($value, 'tel:') || str_starts_with($value, 'mailto:') || str_contains($value, 'wa.me/')
                        || (in_array($key, ['phone', 'email', 'whatsapp'], true)))) {
                        $contact = true;
                    }
                });
            }

            $body = array_filter($blocks, fn ($b) => ! in_array($b['type'] ?? '', ['Header', 'Footer'], true));
            if ($body === []) {
                $issues[] = $this->issue('empty:'.$page->id, 'fix', '“'.$page->title.'” is empty', 'It has no sections yet.', $page,
                    ['label' => 'Write it for me', 'ask' => 'Write the “'.$page->title.'” page of my website for me.']);
            }
            if ($tips !== []) {
                $issues[] = $this->issue('tips:'.$page->id, 'fix', 'Writing tips still on “'.$page->title.'”', 'Some sections still show the design’s tips instead of your own words.', $page,
                    ['label' => 'Write it for me', 'ask' => 'On the “'.$page->title.'” page, replace the design’s writing tips with real words about my business.']);
            }
            if ($prices !== []) {
                $issues[] = $this->issue('prices:'.$page->id, 'idea', count($prices) === 1 ? '1 price not set on “'.$page->title.'”' : count($prices).' prices not set on “'.$page->title.'”',
                    'They show “Ask us”: '.implode(', ', array_slice($prices, 0, 4)).(count($prices) > 4 ? '…' : '').'.', $page, ['label' => 'Set the prices', 'url' => $easy($page, $firstPrice)]);
            }
            if ($demo !== []) {
                $issues[] = $this->issue('photos:'.$page->id, 'idea', 'Sample photos on “'.$page->title.'”', 'Your own photos show customers your real work.', $page, ['label' => 'Change the photos', 'url' => $easy($page, $demo[0])]);
            }
            if ($page->published_version_id !== null && $live !== null && json_decode($live, true) !== $doc) {
                $issues[] = $this->issue('unpublished:'.$page->id, 'idea', 'Changes on “'.$page->title.'” aren’t published', 'Visitors still see the older version.', $page, ['label' => 'Open and publish', 'url' => $easy($page)]);
            }
            if ($page->published_version_id === null && ! $page->is_home && in_array($page->id, $menuIds, true)) {
                $issues[] = $this->issue('menu:'.$page->id, 'fix', '“'.$page->title.'” is in your menu but not published', 'Visitors who tap it won’t find it.', $page, ['label' => 'Open and publish', 'url' => $easy($page)]);
            }
        }

        if (! $contact) {
            $issues[] = $this->issue('contact', 'fix', 'No way to reach you', 'Add your phone number, WhatsApp or email so customers can get in touch.', null,
                ['label' => 'Add them for me', 'ask' => 'Add my phone number and WhatsApp to the contact section of my website.']);
        }
        if (empty($site->branding['logo'])) {
            $issues[] = $this->issue('logo', 'idea', 'No logo yet', 'A logo makes your website and messages look like yours.', null, ['label' => 'Add a logo', 'url' => route('tenant.website.branding', [], false)]);
        }

        usort($issues, fn ($a, $b) => ($a['level'] === 'fix' ? 0 : 1) <=> ($b['level'] === 'fix' ? 0 : 1));
        $fixes = count(array_filter($issues, fn ($i) => $i['level'] === 'fix'));
        $ideas = count($issues) - $fixes;

        return ['score' => max(0, 100 - 20 * $fixes - 5 * $ideas), 'issues' => $issues];
    }

    /**
     * @param  array{label: string, url?: string, ask?: string}  $fix
     * @return array{key: string, level: string, title: string, detail: string, page: string|null, fix: array{label: string, url?: string, ask?: string}}
     */
    private function issue(string $key, string $level, string $title, string $detail, ?Page $page, array $fix): array
    {
        return ['key' => $key, 'level' => $level, 'title' => $title, 'detail' => $detail, 'page' => $page?->title, 'fix' => $fix];
    }

    /**
     * Every setting at any depth, with the list line or object it sits in.
     *
     * @param  array<array-key, mixed>  $value
     * @param  callable(string, mixed, array<array-key, mixed>): void  $visit
     */
    private function walk(array $value, callable $visit): void
    {
        foreach ($value as $k => $v) {
            if (is_string($k)) {
                $visit($k, $v, $value);
            }
            if (is_array($v)) {
                $this->walk($v, $visit);
            }
        }
    }
}
