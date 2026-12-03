<?php

declare(strict_types=1);

namespace Wurk\Marketing\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Wurk\Marketing\Models\Guide;
use Wurk\Marketing\Models\Listing;
use Wurk\Marketing\Support\Directories;
use Wurk\Marketing\Support\Directory;
use Wurk\Marketing\Support\IndustryPages;
use Wurk\Marketing\Support\SampleBusinesses;
use Wurk\Marketing\Support\SiteSettings;
use Wurk\Plans\Contracts\Catalog;

/**
 * Being found (Sprint 28.4) on WURK's own addresses: robots.txt, sitemap.xml, llms.txt and the IndexNow key on the
 * marketing site, and "keep out" robots.txt on the private ones (app, admin, My WURK). Businesses' websites have
 * their own (Website → PublicSeoController); the help centre too.
 */
final class SeoController
{
    /** Answer engines and AI search crawlers named explicitly, so the welcome is unambiguous (and easy to audit). */
    public const AI_CRAWLERS = ['GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot',
        'Perplexity-User', 'Google-Extended', 'Applebot-Extended', 'Bingbot', 'DuckAssistBot', 'meta-externalagent', 'CCBot'];

    /** The marketing pages, most important first (with how often they change). */
    public const PAGES = [
        ['route' => 'marketing.home', 'params' => [], 'freq' => 'weekly', 'priority' => '1.0'],
        ['route' => 'marketing.pricing', 'params' => [], 'freq' => 'weekly', 'priority' => '0.9'],
        ['route' => 'marketing.faq', 'params' => [], 'freq' => 'monthly', 'priority' => '0.7'],
        ['route' => 'marketing.contact', 'params' => [], 'freq' => 'yearly', 'priority' => '0.5'],
        ['route' => 'marketing.trust', 'params' => [], 'freq' => 'yearly', 'priority' => '0.4'],
        ['route' => 'marketing.security', 'params' => [], 'freq' => 'yearly', 'priority' => '0.3'],
        ['route' => 'marketing.accessibility', 'params' => [], 'freq' => 'yearly', 'priority' => '0.3'],
        ['route' => 'marketing.legal', 'params' => ['page' => 'terms'], 'freq' => 'yearly', 'priority' => '0.2'],
        ['route' => 'marketing.legal', 'params' => ['page' => 'privacy'], 'freq' => 'yearly', 'priority' => '0.2'],
    ];

    public function robots(): Response
    {
        $root = 'https://'.config('wurk.domains.root');
        $lines = ['User-agent: *', 'Allow: /', ''];
        foreach (self::AI_CRAWLERS as $bot) {
            $lines[] = 'User-agent: '.$bot;
        }
        $lines = [...$lines, 'Allow: /', '', 'Sitemap: '.$root.'/sitemap.xml', 'Sitemap: https://'.config('wurk.domains.help').'/sitemap.xml'];

        return $this->text(implode("\n", $lines)."\n");
    }

    /** app., admin. and my.: signed-in areas, never in search results (the X-Robots-Tag header says so too). */
    public function privateRobots(): Response
    {
        return $this->text("User-agent: *\nDisallow: /\n");
    }

    public function sitemap(): Response
    {
        $lastmod = $this->lastModified();
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach (self::urls() as $page) {
            $xml .= '  <url><loc>'.e($page['loc']).'</loc><lastmod>'.$lastmod.'</lastmod><changefreq>'.$page['freq'].'</changefreq><priority>'.$page['priority'].'</priority></url>'."\n";
        }

        return new Response($xml.'</urlset>'."\n", 200, ['Content-Type' => 'application/xml; charset=UTF-8', 'X-Content-Type-Options' => 'nosniff']);
    }

    /** llms.txt: WURK in plain words for AI assistants (llmstxt.org), with the packages as they're sold today. */
    public function llms(Catalog $catalog): Response
    {
        $vat = 1.15;
        $lines = [
            '# WURK',
            '',
            '> WURK is one app for running a small business in South Africa: a website with online booking and an online shop, customer records, WhatsApp messages and reminders, invoices, loyalty cards, reviews and an AI assistant. Built for salons, spaza shops, mechanics, clinics, food businesses, cleaners and 20 other kinds of business. Prices in rand, including VAT.',
            '',
            '## Packages',
        ];
        foreach ($catalog->onSale() as $p) {
            $monthly = 'R'.number_format((int) round(((int) $p['monthly_cents']) * $vat / 100), 0, '.', ',');
            $lines[] = '- '.$p['name'].': '.$monthly.' a month including VAT, '.((int) $p['trial_days']).'-day free trial. '.trim((string) $p['description']);
        }
        $lines = [...$lines, '', '## Key pages'];
        foreach (self::urls() as $page) {
            $lines[] = '- ['.$page['title'].']('.$page['loc'].')';
        }
        $lines = [...$lines, '- [Help centre](https://'.config('wurk.domains.help').'/)', '', '## Facts',
            '- Unlimited staff on every package; no per-staff fees.',
            '- Every business gets its own website address and can connect its own domain.',
            '- Payments from customers go straight to the business; WURK takes no commission on sales.',
            '- Data is kept in South Africa and handled under POPIA.',
            '- Start a free trial: https://'.config('wurk.domains.app').'/signup',
        ];

        return $this->text(implode("\n", $lines)."\n");
    }

    /** IndexNow: the key file search engines fetch to check a ping came from WURK. */
    public function indexNowKey(string $key, SiteSettings $site): Response
    {
        abort_unless(hash_equals($site->all()['indexnow_key'], $key), 404);

        return $this->text($key);
    }

    /** @return list<array{loc: string, title: string, freq: string, priority: string}> */
    public static function urls(): array
    {
        $titles = ['marketing.home' => 'Home', 'marketing.pricing' => 'Pricing', 'marketing.faq' => 'Questions and answers', 'marketing.contact' => 'Contact',
            'marketing.trust' => 'How WURK looks after your data', 'marketing.security' => 'Reporting a security problem', 'marketing.accessibility' => 'Accessibility'];
        $out = [];
        foreach (self::PAGES as $p) {
            $title = $titles[$p['route']] ?? (($p['params']['page'] ?? '') === 'terms' ? 'Terms of service' : 'Privacy policy');
            $out[] = ['loc' => route($p['route'], $p['params']), 'title' => $title, 'freq' => $p['freq'], 'priority' => $p['priority']];
        }
        foreach (IndustryPages::all() as $p) { // 29.1
            $out[] = ['loc' => route('marketing.industry', ['industry' => $p['slug']]), 'title' => 'WURK for '.$p['name'], 'freq' => 'monthly', 'priority' => '0.8'];
        }
        $out[] = ['loc' => route('marketing.guides'), 'title' => 'Guides for small business owners', 'freq' => 'daily', 'priority' => '0.7']; // 32
        $directory = app(Directories::class)->businessesOn(); // 67: switched off, none of its pages are offered
        if ($directory) {
            $out[] = ['loc' => route('marketing.find'), 'title' => 'Find a local business', 'freq' => 'daily', 'priority' => '0.7']; // 34
        }
        try {
            foreach ($directory ? app(Directory::class)->places() : [] as $p) {
                if ($p['trade'] !== null) {
                    $out[] = ['loc' => route('marketing.find.place', ['trade' => $p['trade'], 'city' => Str::slug($p['city'])]),
                        'title' => (IndustryPages::bySlug($p['trade'])['name'] ?? $p['trade']).' in '.$p['city'], 'freq' => 'weekly', 'priority' => '0.6'];
                }
            }
            foreach ($directory ? Listing::query()->where('visible', true)->where('handle', 'not like', SampleBusinesses::PREFIX.'%')->orderBy('handle')->limit(20000)->pluck('handle') : [] as $h) {
                $out[] = ['loc' => route('marketing.listing', ['handle' => (string) $h]), 'title' => (string) $h, 'freq' => 'weekly', 'priority' => '0.5'];
            }
            foreach (Guide::query()->where('status', 'published')->orderByDesc('published_at')->limit(5000)->get(['slug', 'title']) as $g) {
                $out[] = ['loc' => route('marketing.guide', ['slug' => $g->slug]), 'title' => $g->title, 'freq' => 'monthly', 'priority' => '0.6'];
            }
        } catch (\Throwable) {
            // no database yet: the fixed pages only
        }

        return $out;
    }

    /** The day this build was deployed: marketing pages change with releases. */
    private function lastModified(): string
    {
        $manifest = public_path('build/manifest.json');

        return date('Y-m-d', is_file($manifest) ? (int) filemtime($manifest) : time());
    }

    private function text(string $body): Response
    {
        return new Response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'X-Content-Type-Options' => 'nosniff']);
    }
}
