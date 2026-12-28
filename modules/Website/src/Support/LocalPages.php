<?php

declare(strict_types=1);

namespace Wurk\Website\Support;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Models\Page;
use Wurk\Website\Models\PageVersion;
use Wurk\Website\Models\Site;

/**
 * Sprint 141: "Box braids in Soweto" — a page for each service the business picks in each area it serves, so people
 * searching for that service in their suburb find it. Each page is built from the business's own facts: the
 * service's description and price, its other services, every area it covers (linked to each other), its booking or
 * contact link and answers to the questions people ask before they book. Real pages: published, in the sitemap,
 * never in the menu.
 *
 * Kept honest for search engines (no doorway spam): at most 6 services × 10 areas, and only areas the owner says they
 * serve. Choosing again updates the pages; ones no longer chosen are removed.
 */
final readonly class LocalPages
{
    public const MAX_SERVICES = 6;

    public const MAX_AREAS = 10;

    public function __construct(private TenantContext $context, private Pages $pages, private SiteFacts $facts) {}

    /**
     * What the owner can choose from, and what they chose last time.
     *
     * @return array{services: list<array{name: string, price: int, from: bool}>, areas: list<string>, chosen: array{services: list<string>, areas: list<string>}, pages: list<array{id: string, title: string, path: string}>}
     */
    public function options(): array
    {
        $facts = $this->facts->collect();
        $settings = $this->settings();

        return [
            'services' => array_values(array_map(fn (array $s) => ['name' => (string) $s['name'], 'price' => (int) $s['price'], 'from' => (bool) ($s['from'] ?? false)], array_slice((array) $facts['services'], 0, 24))),
            'areas' => $this->servedAreas(),
            'chosen' => ['services' => $settings['services'], 'areas' => $settings['areas']],
            'pages' => array_values(Page::query()->whereIn('id', $settings['pages'])->orderBy('title')->get(['id', 'title', 'slug'])
                ->map(fn (Page $p) => ['id' => $p->id, 'title' => $p->title, 'path' => '/'.$p->slug])->all()),
        ];
    }

    /**
     * Makes (or updates) the pages for these services in these areas and publishes them. Returns how many pages exist.
     *
     * @param  list<string>  $services
     * @param  list<string>  $areas
     */
    public function build(array $services, array $areas, ?string $by): int
    {
        $services = array_values(array_unique(array_filter(array_map(fn ($s) => trim((string) $s), $services))));
        $areas = array_values(array_unique(array_filter(array_map(fn ($a) => Str::limit(trim((string) $a), 60, ''), $areas))));
        if ($services === [] || $areas === []) {
            throw ValidationException::withMessages(['services' => 'Choose at least one service and one area.']);
        }
        if (count($services) > self::MAX_SERVICES || count($areas) > self::MAX_AREAS) {
            throw ValidationException::withMessages(['services' => 'Choose up to '.self::MAX_SERVICES.' services and '.self::MAX_AREAS.' areas — a few strong pages do better than many thin ones.']);
        }
        $facts = $this->facts->collect();
        $known = collect((array) $facts['services'])->keyBy(fn (array $s) => mb_strtolower((string) $s['name']));
        foreach ($services as $s) {
            if (! $known->has(mb_strtolower($s))) {
                throw ValidationException::withMessages(['services' => "“{$s}” isn’t one of your services. Add it to your prices first."]);
            }
        }

        $settings = $this->settings();
        $existing = Page::query()->whereIn('id', $settings['pages'])->get()->keyBy('slug');
        $keep = [];
        $business = $this->context->current()->displayName();
        foreach ($services as $name) {
            $service = (array) $known->get(mb_strtolower($name));
            $label = (string) ($service['name'] ?? $name);
            foreach ($areas as $area) {
                $slug = Str::slug($name.' '.$area);
                $title = $label.' in '.$area;
                $page = $existing->get($slug) ?? $this->pages->create($title, $slug, $by);
                $this->pages->update($page, ['title' => $title, 'slug' => $page->slug,
                    'seo_title' => Str::limit($title.' | '.$business, 70, ''),
                    'seo_description' => Str::limit(self::summary($service, $area, $business), 160)]);
                $this->pages->saveDraft($page, $this->document($service, $area, $areas, $facts, $business), $page->refresh()->draft_revision, $by);
                $this->pages->publish($page->refresh(), 'Local page', $by, refreshOthers: false);
                $keep[] = $page->id;
            }
        }
        foreach ($existing as $page) {
            if (! in_array($page->id, $keep, true)) {
                $this->pages->delete($page); // no longer chosen
            }
        }
        $site = Site::query()->firstOrFail();
        $site->update(['settings' => [...$site->settings, 'local_pages' => ['services' => $services, 'areas' => $areas, 'pages' => $keep]]]);

        return count($keep);
    }

    /** Removes every local page. */
    public function clear(): void
    {
        foreach (Page::query()->whereIn('id', $this->settings()['pages'])->get() as $page) {
            $this->pages->delete($page);
        }
        $site = Site::query()->firstOrFail();
        $site->update(['settings' => [...$site->settings, 'local_pages' => ['services' => [], 'areas' => [], 'pages' => []]]]);
    }

    /**
     * The page: a hero for the service in the area, the price list with this service first, the areas covered (linked to
     * their pages), the questions people ask, and a booking call to action.
     *
     * @param  array<string, mixed>  $service
     * @param  list<string>  $areas
     * @param  array<string, mixed>  $facts
     * @return array<string, mixed>
     */
    public function document(array $service, string $area, array $areas, array $facts, string $business): array
    {
        $name = (string) $service['name'];
        $price = self::price($service);
        $book = is_string($facts['book_path'] ?? null) ? (string) $facts['book_path'] : '/contact';
        $wa = (string) ($facts['contact']['whatsapp'] ?? '') ?: (string) ($facts['contact']['phone'] ?? '');
        $others = collect((array) $facts['services'])->reject(fn (array $s) => mb_strtolower((string) $s['name']) === mb_strtolower($name))->take(5)->values()->all();
        $nearby = array_values(array_filter($areas, fn (string $a) => $a !== $area));
        $description = trim((string) ($service['description'] ?? ''));

        return ContentDocument::starter([
            'Header',
            ['Hero', ['layout' => 'centered', 'kicker' => $business.' · '.$area,
                'heading' => $name.' in '.$area,
                'text' => trim(($description !== '' ? rtrim($description, '.').'. ' : '').'For customers in '.$area.($nearby !== [] ? ' and nearby' : '').($price !== null ? ' — '.$price.'.' : '.').' Book online in a minute.'),
                'primaryLabel' => str_contains($book, 'book') ? 'Book now' : 'Get in touch', 'primaryHref' => $book,
                'secondaryLabel' => 'See all prices', 'secondaryHref' => '#prices',
                'facts' => array_values(array_filter([['text' => 'Serving '.$area], $price !== null ? ['text' => $price] : null]))]],
            ['ServicesPrices', ['heading' => 'Prices', 'intro' => 'What it costs at '.$business.'.',
                'items' => array_map(fn (array $s) => ['name' => (string) $s['name'], 'description' => (string) ($s['description'] ?? ''), 'duration' => '', 'price' => (int) $s['price'], 'from' => (bool) ($s['from'] ?? false)], [$service, ...$others])]],
            ['Faq', ['heading' => $name.' in '.$area.': good to know', 'items' => [
                ['question' => 'How much does '.mb_strtolower($name).' cost in '.$area.'?', 'answer' => $price !== null ? ucfirst($price).' at '.$business.'. You’ll know the full price before we start.' : 'Ask us for a quote — we’ll tell you the price before we start.'],
                ['question' => 'Do you serve '.$area.'?', 'answer' => 'Yes. '.$business.' serves '.$area.($nearby !== [] ? ' and nearby: '.implode(', ', array_slice($nearby, 0, 6)).'.' : '.')],
                ['question' => 'How do I book?', 'answer' => 'Book online in a minute'.($wa !== '' ? ', or WhatsApp us on '.$wa : '').'.'],
            ]]],
            ['ServiceAreas', ['heading' => 'Areas we cover', 'intro' => '', 'areas' => array_map(fn (string $a) => ['name' => $a], $areas), 'note' => '', 'mapQuery' => '']],
            ['CallToAction', ['heading' => 'Ready when you are', 'text' => $name.' for '.$area.' — pick a time that suits you.', 'buttonLabel' => str_contains($book, 'book') ? 'Book now' : 'Get in touch', 'buttonHref' => $book]],
            'Footer',
        ]);
    }

    /** @param array<string, mixed> $service */
    public static function price(array $service): ?string
    {
        $cents = (int) ($service['price'] ?? 0);
        if ($cents <= 0) {
            return null;
        }

        return (($service['from'] ?? false) ? 'from ' : '').'R'.number_format($cents / 100, $cents % 100 === 0 ? 0 : 2, '.', ' ');
    }

    /** @param array<string, mixed> $service */
    private static function summary(array $service, string $area, string $business): string
    {
        $price = self::price($service);

        return $service['name'].' in '.$area.' by '.$business.($price !== null ? ', '.$price : '').'. Book online in a minute.';
    }

    /**
     * The areas the business says it serves: every published "Areas we cover" section.
     *
     * @return list<string>
     */
    private function servedAreas(): array
    {
        $names = [];
        foreach (Page::query()->whereNotNull('published_version_id')->whereNotIn('id', $this->settings()['pages'])->pluck('published_version_id') as $v) {
            $doc = (array) json_decode((string) PageVersion::query()->whereKey($v)->value('content'), true);
            foreach ((array) ($doc['blocks'] ?? []) as $b) {
                if (is_array($b) && ($b['type'] ?? null) === 'ServiceAreas') {
                    foreach ((array) ($b['props']['areas'] ?? []) as $a) {
                        $n = trim((string) ($a['name'] ?? ''));
                        if ($n !== '') {
                            $names[mb_strtolower($n)] = $n;
                        }
                    }
                }
            }
        }

        return array_values($names);
    }

    /** @return array{services: list<string>, areas: list<string>, pages: list<string>} */
    private function settings(): array
    {
        $s = (array) (Site::query()->first()?->settings['local_pages'] ?? []);

        return ['services' => array_values(array_map('strval', (array) ($s['services'] ?? []))), 'areas' => array_values(array_map('strval', (array) ($s['areas'] ?? []))),
            'pages' => array_values(array_map('strval', (array) ($s['pages'] ?? [])))];
    }
}
