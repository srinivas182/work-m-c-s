<?php

declare(strict_types=1);

use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Inertia\Testing\AssertableInertia as Assert;
use Wurk\Marketing\Support\IndustryPages;
use Wurk\Website\Console\SeedCategoriesCommand;

/*
 * Sprint 29.1: a page for every industry — outcome first, the trade's problems and what changes, what's included,
 * its designs, the price and its questions — with structured data, in the sitemap and llms.txt.
 */

function industrySite(string $path = '/'): string
{
    return 'http://'.config('wurk.domains.root').$path;
}

it('has a complete page for each of the 26 industries, with its own address', function () {
    $pages = IndustryPages::all();
    expect($pages)->toHaveCount(26)
        ->and(array_unique(array_column($pages, 'slug')))->toHaveCount(26)
        ->and(array_unique(array_column($pages, 'key')))->toHaveCount(26);
    $categories = array_column(SeedCategoriesCommand::CATEGORIES, 0);
    expect(array_column($pages, 'key'))->toEqualCanonicalizing($categories);

    foreach ($pages as $p) {
        expect($p['pains'])->toHaveCount(3)->and($p['features'])->toHaveCount(6)->and($p['faq'])->toHaveCount(4)
            ->and($p['title'])->not->toBe('')->and(array_keys(IndustryPages::GROUPS))->toContain($p['group']);
        // Never shadow one of the site's own pages.
        expect($p['slug'])->not->toBeIn(['pricing', 'faq', 'contact', 'legal', 'trust', 'security', 'accessibility', 'robots.txt', 'sitemap.xml', 'llms.txt']);
    }
});

it('shows a trade its outcome, problems, features, designs, price and questions — with structured data', function () {
    Process::fake(['*' => fn (PendingProcess $p) => Process::result(output: (string) json_encode(['html' => '<main></main>', 'fonts' => [], 'blocks' => []]))]);
    $this->artisan('website:install-templates', ['--only' => ['salon-hair-braids']]);

    $response = $this->get(industrySite('/salons'))->assertOk()->assertInertia(fn (Assert $p) => $p->component('Marketing::Industry')
        ->where('industry.key', 'salon-beauty')->where('industry.title', 'Fill every chair without answering the phone all day.')
        ->has('industry.pains', 3)->has('industry.features', 6)->has('industry.faq', 4)->where('industry.groupName', 'Beauty & wellness')
        ->has('designs')->where('previewBase', 'https://'.config('wurk.domains.app').'/templates')
        ->where('related', fn ($r) => collect($r)->pluck('slug')->contains('barbers')));

    $html = (string) $response->getContent();
    expect($html)->toContain('<link rel="canonical" href="'.industrySite('/salons').'">');
    preg_match('#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $html, $m);
    $graph = json_decode($m[1], true)['@graph'];
    expect(array_column($graph, '@type'))->toBe(['Service', 'FAQPage', 'BreadcrumbList'])
        ->and($graph[0]['name'])->toBe('WURK for Salons')
        ->and($graph[1]['mainEntity'])->toHaveCount(4)
        ->and($graph[2]['itemListElement'][1]['item'])->toBe('https://'.config('wurk.domains.root').'/salons');
});

it('answers only real industry addresses', function () {
    $this->get(industrySite('/not-an-industry'))->assertNotFound();
    $this->get(industrySite('/mechanics'))->assertOk();
    $this->get(industrySite('/pricing'))->assertOk()->assertInertia(fn (Assert $p) => $p->component('Marketing::Pricing')); // unchanged
});

it('lists every industry page in the sitemap and for AI assistants', function () {
    $sitemap = (string) $this->get(industrySite('/sitemap.xml'))->getContent();
    $llms = (string) $this->get(industrySite('/llms.txt'))->getContent();
    foreach (IndustryPages::all() as $p) {
        expect($sitemap)->toContain('<loc>'.industrySite('/'.$p['slug']).'</loc>')
            ->and($llms)->toContain('[WURK for '.$p['name'].']('.industrySite('/'.$p['slug']).')');
    }
});
