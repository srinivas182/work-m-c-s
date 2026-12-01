<?php

declare(strict_types=1);

namespace Wurk\Help\Http\Controllers;

use Illuminate\Http\Response;
use Wurk\Help\Models\HelpArticle;
use Wurk\Help\Models\HelpCategory;

/** The public help centre's robots.txt and sitemap.xml (Sprint 28.4): every published article, for search and AI answers. */
final class HelpSeoController
{
    public function robots(): Response
    {
        $base = 'https://'.config('wurk.domains.help');

        return new Response("User-agent: *\nAllow: /\nDisallow: /search\n\nSitemap: {$base}/sitemap.xml\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $base = 'https://'.config('wurk.domains.help');
        $urls = ['<url><loc>'.e($base.'/').'</loc><changefreq>weekly</changefreq></url>'];
        foreach (HelpCategory::query()->orderBy('position')->get(['slug']) as $c) {
            $urls[] = '<url><loc>'.e($base.'/c/'.$c->slug).'</loc><changefreq>weekly</changefreq></url>';
        }
        foreach (HelpArticle::query()->where('status', 'published')->orderBy('position')->get(['slug', 'published_at', 'updated_at']) as $a) {
            $when = $a->updated_at ?? $a->published_at;
            $urls[] = '<url><loc>'.e($base.'/a/'.$a->slug).'</loc>'.($when ? '<lastmod>'.$when->format('Y-m-d').'</lastmod>' : '').'</url>';
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n  ".implode("\n  ", $urls)."\n</urlset>\n";

        return new Response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
