<?php

declare(strict_types=1);

namespace Wurk\Website\Support;

use Illuminate\Support\Facades\Storage;
use Wurk\Platform\Contracts\BusinessFacts;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Models\Page;
use Wurk\Website\Models\PageRender;
use Wurk\Website\Models\PageVersion;
use Wurk\Website\Models\Site;

/**
 * What search engines and AI assistants are told about a business — only what the owner has
 * published. Opening hours only once the owner has confirmed them (templates ship sample hours);
 * a price of 0 means "ask us", so such services carry no price.
 */
final readonly class SiteFacts implements BusinessFacts
{
    public function __construct(private TenantContext $context) {}

    public function category(): ?string
    {
        return Site::query()->find($this->context->id())?->category_key;
    }

    public function template(): ?string
    {
        return Site::query()->find($this->context->id())?->template_key;
    }

    /**
     * @return array{name: string, description: string, image: string|null, contact: array{address: string, phone: string, whatsapp: string, email: string},
     *   hours: list<array{opens: string, closes: string}>|null, services: list<array{name: string, description: string, price: int, from: bool}>,
     *   pages: list<array{title: string, path: string, description: string|null, lastmod: string|null}>,
     *   logo?: string|null, gallery?: list<string>, book_path?: string|null, profile?: array<string, mixed>}
     */
    public function collect(): array
    {
        $site = Site::query()->find($this->context->id());
        $facts = ['name' => $this->context->current()->displayName(), 'description' => '', 'image' => null,
            'contact' => ['address' => '', 'phone' => '', 'whatsapp' => '', 'email' => ''], 'hours' => null, 'services' => [], 'pages' => [],
            'logo' => is_string($site?->branding['logo'] ?? null) && $site->branding['logo'] !== '' ? $site->branding['logo'] : null, 'gallery' => [], 'book_path' => null,
            'profile' => ['highlights' => [], 'cta' => null, 'about' => [], 'features' => [], 'stats' => [], 'team' => [], 'faqs' => [], 'accreditations' => [], 'testimonials' => []]];
        $hoursConfirmed = ! empty($site?->settings['checklist']['hours'] ?? false);
        $seen = [];

        foreach (Page::query()->whereNotNull('published_version_id')->orderBy('position')->get() as $page) {
            // What visitors see: the render's final block values (defaults filled in); the stored content
            // only until the first render finishes.
            $render = PageRender::query()->whereKey($page->published_version_id)->whereNotNull('path')->first();
            $stored = $render?->path ? (array) json_decode((string) Storage::disk((string) config('wurk.site_pages_disk', 'local'))->get($render->path), true) : [];
            // (An empty list counts as missing: `??` alone would keep it and lose every fact.)
            $blocks = ! empty($stored['blocks']) ? (array) $stored['blocks']
                : (array) (json_decode((string) PageVersion::query()->whereKey($page->published_version_id)->value('content'), true)['blocks'] ?? []);
            $facts['pages'][] = ['title' => $page->title, 'path' => $page->is_home ? '/' : '/'.$page->slug, 'description' => $page->seo_description,
                'lastmod' => ($at = PageRender::query()->whereKey($page->published_version_id)->value('rendered_at')) === null ? null : (string) $at];
            foreach ($blocks as $b) {
                $p = (array) ($b['props'] ?? []);
                // 70: photos for the Shop Local listing, and the page customers book on.
                if (count($facts['gallery']) < 8) {
                    array_walk_recursive($p, function ($v, $k) use (&$facts): void {
                        if (count($facts['gallery']) < 8 && is_string($v) && in_array($k, ['src', 'image', 'photo'], true)
                            && self::isPhoto($v) && ! in_array($v, $facts['gallery'], true)) {
                            $facts['gallery'][] = $v;
                        }
                    });
                }
                if (($b['type'] ?? '') === 'BookOnline' && $facts['book_path'] === null) {
                    $facts['book_path'] = $page->is_home ? '/#book' : '/'.$page->slug;
                }
                self::profile($facts['profile'], (string) ($b['type'] ?? ''), $p, (bool) $page->is_home);
                switch ($b['type'] ?? '') {
                    case 'Hero':
                        if ($page->is_home && $facts['description'] === '') {
                            $facts['description'] = trim((string) ($p['text'] ?? ''));
                            $facts['image'] ??= self::firstImage($p);
                        }
                        break;
                    case 'Contact':
                        foreach (array_keys($facts['contact']) as $field) {
                            $value = trim((string) ($p[$field] ?? ''));
                            if ($value !== '' && $facts['contact'][$field] === '') {
                                $facts['contact'][$field] = $value;
                            }
                        }
                        break;
                    case 'OpeningHours':
                        if ($hoursConfirmed && $facts['hours'] === null) {
                            $facts['hours'] = [];
                            foreach ((array) ($p['hours'] ?? []) as $h) {
                                $facts['hours'][] = ['opens' => (string) ($h['opens'] ?? ''), 'closes' => (string) ($h['closes'] ?? '')];
                            }
                        }
                        break;
                    case 'ServicesPrices':
                        foreach ((array) ($p['items'] ?? []) as $i) {
                            $name = trim((string) ($i['name'] ?? ''));
                            if ($name === '') {
                                continue;
                            }
                            $service = ['name' => $name, 'description' => trim((string) ($i['description'] ?? '')), 'price' => (int) ($i['price'] ?? 0), 'from' => (bool) ($i['from'] ?? false)];
                            // Once per service (a home-page summary often repeats the Services page);
                            // a copy with a price wins over one without.
                            $key = mb_strtolower($name);
                            if (! isset($seen[$key])) {
                                $seen[$key] = count($facts['services']);
                                $facts['services'][] = $service;
                            } elseif ($facts['services'][$seen[$key]]['price'] === 0 && $service['price'] > 0) {
                                $facts['services'][$seen[$key]] = $service;
                            }
                        }
                        break;
                }
            }
        }
        if ($facts['description'] === '') {
            $facts['description'] = (string) ($facts['pages'][0]['description'] ?? '');
        }
        // 72: how many of its photos are the business's own (not the design's demo photos), for its profile strength.
        $facts['profile']['own_photos'] = count(array_filter($facts['gallery'], fn (string $g) => TemplatePhotos::demosIn([$g]) === []));
        $facts['profile']['own_cover'] = $facts['image'] !== null && TemplatePhotos::demosIn([$facts['image']]) === [];
        // 71: a site whose design has no opening-hours section keeps its confirmed hours with the site (sample businesses).
        $kept = $site?->settings['hours'] ?? null;
        if ($facts['hours'] === null && $hoursConfirmed && is_array($kept) && count($kept) === 7) {
            $facts['hours'] = array_values(array_map(fn ($h) => ['opens' => (string) ($h['opens'] ?? ''), 'closes' => (string) ($h['closes'] ?? '')], $kept));
        }

        return $facts;
    }

    /**
     * Sprint 71: what the website says about the business, for its Shop Local profile — highlights and the main button
     * from the home page's hero, its story, what it offers, numbers, team, questions, accreditations and testimonials
     * (with whether the owner says they're real). Short, and only what's filled in.
     *
     * @param  array<string, mixed>  $profile
     * @param  array<string, mixed>  $p
     */
    private static function profile(array &$profile, string $type, array $p, bool $home): void
    {
        $text = fn (mixed $v, int $max = 400): string => mb_substr(trim(strip_tags((string) (is_scalar($v) ? $v : ''))), 0, $max);
        $photo = fn (mixed $v): ?string => is_string($v) && self::isPhoto($v) ? $v : null;
        $items = fn (string $key): array => array_values(array_filter((array) ($p[$key] ?? []), 'is_array'));
        switch ($type) {
            case 'Hero':
                if ($home && $profile['highlights'] === []) {
                    $profile['highlights'] = array_slice(array_values(array_filter(array_map(fn ($f) => $text($f['text'] ?? '', 60), $items('facts')))), 0, 4);
                    $label = $text($p['primaryLabel'] ?? '', 40);
                    $href = (string) ($p['primaryHref'] ?? '');
                    if ($label !== '' && preg_match('#^(/[^\s]*|\#[\w-]+)$#', $href) === 1) {
                        $profile['cta'] = ['label' => $label, 'path' => $href];
                    }
                }
                break;
            case 'ImageText':
            case 'Statement':
                if (count($profile['about']) < 3 && ($body = $text($p['text'] ?? '', 600)) !== '') {
                    $profile['about'][] = ['heading' => $text($p['heading'] ?? ($p['kicker'] ?? ''), 80), 'text' => $body, 'image' => $photo($p['image'] ?? null)];
                }
                break;
            case 'FeatureGrid':
            case 'ServiceCards':
                if ($profile['features'] === []) {
                    foreach (array_slice($items('items'), 0, 6) as $i) {
                        if (($t = $text($i['title'] ?? '', 80)) !== '') {
                            $profile['features'][] = ['title' => $t, 'text' => $text($i['text'] ?? '', 200), 'image' => $photo($i['image'] ?? null)];
                        }
                    }
                }
                break;
            case 'Stats':
                if ($profile['stats'] === []) {
                    foreach (array_slice($items('items'), 0, 4) as $i) {
                        if (($v = $text($i['value'] ?? '', 16)) !== '') {
                            $profile['stats'][] = ['value' => $v, 'label' => $text($i['label'] ?? '', 60)];
                        }
                    }
                }
                break;
            case 'Team':
                foreach ($items('people') as $i) {
                    if (count($profile['team']) < 6 && ($n = $text($i['name'] ?? '', 80)) !== '') {
                        $profile['team'][] = ['name' => $n, 'role' => $text($i['role'] ?? '', 80), 'photo' => $photo($i['photo'] ?? null)];
                    }
                }
                break;
            case 'Faq':
                foreach ($items('items') as $i) {
                    if (count($profile['faqs']) < 6 && ($q = $text($i['question'] ?? '', 200)) !== '' && ($a = $text($i['answer'] ?? '', 600)) !== '') {
                        $profile['faqs'][] = ['question' => $q, 'answer' => $a];
                    }
                }
                break;
            case 'Accreditations':
                foreach ($items('items') as $i) {
                    if (count($profile['accreditations']) < 6 && ($n = $text($i['name'] ?? '', 60)) !== '') {
                        $profile['accreditations'][] = ['name' => $n, 'detail' => $text($i['detail'] ?? '', 80)];
                    }
                }
                break;
            case 'Testimonials':
                foreach ($items('items') as $i) {
                    if (count($profile['testimonials']) < 3 && ($q = $text($i['quote'] ?? '', 400)) !== '') {
                        $profile['testimonials'][] = ['quote' => $q, 'name' => $text($i['name'] ?? '', 80), 'detail' => $text($i['detail'] ?? '', 80),
                            'rating' => max(0, min(5, (int) ($i['rating'] ?? 0))), 'real' => ($p['real'] ?? '') === 'yes'];
                    }
                }
                break;
        }
    }

    /**
     * The first photo in a block's props (e.g. images[0].src).
     *
     * @param  array<mixed>  $props
     */
    public static function firstImage(array $props): ?string
    {
        $found = null;
        array_walk_recursive($props, function ($v, $k) use (&$found): void {
            if ($found === null && is_string($v) && in_array($k, ['src', 'image', 'before', 'after'], true) && self::isPhoto($v)) {
                $found = $v;
            }
        });

        return $found;
    }

    /**
     * A photo on WURK's own storage: a path (/storage/…, /images/…) or the full address the site's assets are served
     * from (70: uploaded and template photos are stored as full addresses, so they were missed before).
     */
    public static function isPhoto(string $v): bool
    {
        return preg_match('#^(/(storage|images)/|https?://[^\s/]+/)[^\s]+\.(webp|jpe?g|png)(\?[^\s]*)?$#i', $v) === 1;
    }
}
