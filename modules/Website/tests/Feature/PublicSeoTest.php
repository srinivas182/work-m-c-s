<?php

declare(strict_types=1);

use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Tests\Support\InteractsWithShards;
use Wurk\Marketing\Jobs\PingIndexNow;
use Wurk\Platform\Contracts\SearchPings;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Models\Page;
use Wurk\Website\Support\LaunchChecklist;
use Wurk\Website\Support\Pages;
use Wurk\Website\Support\SiteBuilder;

uses(InteractsWithShards::class);

beforeEach(function () {
    // Like the real renderer: report each block's final values, filling the hours section's defaults
    // (Monday–Friday 08:00–17:00, Saturday 08:00–13:00, Sunday closed) when the template leaves them out.
    Process::fake(['*' => function (PendingProcess $process) {
        $blocks = array_map(function (array $b) {
            if ($b['type'] === 'OpeningHours' && ! isset($b['props']['hours'])) {
                $b['props']['hours'] = [...array_fill(0, 5, ['opens' => '08:00', 'closes' => '17:00']), ['opens' => '08:00', 'closes' => '13:00'], ['opens' => '', 'closes' => '']];
            }

            return ['type' => $b['type'], 'props' => $b['props']];
        }, json_decode((string) $process->input, true)['document']['blocks']);

        return Process::result(output: (string) json_encode(['html' => '<main></main>', 'fonts' => [], 'blocks' => $blocks]));
    }]);
    $this->artisan('website:install-templates', ['--only' => ['salon-hair-braids']]);
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $this->ctx = app(TenantContext::class);
    $this->base = 'http://glow-salon.'.config('wurk.domains.root');
    $this->ctx->run($this->glow, fn () => app(SiteBuilder::class)->apply('salon-hair-braids'));
    $this->launch = fn () => $this->ctx->run($this->glow, function () {
        $pages = app(Pages::class);
        foreach (Page::query()->get() as $page) {
            $doc = json_decode((string) $page->draft, true);
            foreach ($doc['blocks'] as &$b) {
                if ($b['type'] === 'Contact') {
                    $b['props']['phone'] = '082 555 0101';
                }
                if ($b['type'] === 'ServicesPrices' && $b['props']['items'] !== []) {
                    $b['props']['items'][0]['price'] = 45000;
                    $b['props']['items'][0]['name'] = 'Knotless braids </script><script>alert(1)</script>';
                    $b['props']['items'][] = ['name' => 'Consultation', 'description' => '', 'duration' => '', 'price' => 0, 'from' => false];
                }
            }
            unset($b);
            $pages->saveDraft($page, $doc, $page->draft_revision, null);
            $pages->publish($page->refresh(), null, null);
        }
    });
    $this->jsonLd = function (): array {
        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', (string) $this->get($this->base.'/')->getContent(), $m);

        return json_decode($m[1], true);
    };
});

it('asks not to be indexed, and offers no sitemap or llms.txt, until the site is live', function () {
    $this->get($this->base.'/robots.txt')->assertOk()->assertSee('Disallow: /', false);
    $this->get($this->base.'/sitemap.xml')->assertNotFound();
    $this->get($this->base.'/llms.txt')->assertNotFound();
});

it('describes the business from what the owner published — no prices for “ask us”, no unconfirmed hours', function () {
    ($this->launch)();
    $this->get($this->base.'/robots.txt')->assertSee('Sitemap: '.$this->base.'/sitemap.xml', false);
    $this->get($this->base.'/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('<loc>'.$this->base.'/</loc>', false)->assertSee('<loc>'.$this->base.'/services</loc>', false);

    $home = (string) $this->get($this->base.'/')->getContent();
    expect($home)->toContain('<link rel="canonical" href="'.$this->base.'/">')
        ->toContain('<meta property="og:title" content="Braids, natural hair and colour — Glow Salon">')
        ->toContain('<meta property="og:image" content="'.$this->base.'/images/templates/salon-hair-braids/')
        ->not->toContain('</script><script>alert(1)'); // owner text can't break out of the data block

    $ld = ($this->jsonLd)();
    $offers = collect($ld['hasOfferCatalog']['itemListElement']);
    expect($ld['@type'])->toBe('LocalBusiness')->and($ld['name'])->toBe('Glow Salon')->and($ld['telephone'])->toBe('082 555 0101')
        ->and($ld)->not->toHaveKey('openingHoursSpecification')                                // sample hours, not confirmed
        ->and($offers->firstWhere('itemOffered.name', 'Consultation'))->not->toHaveKey('price')   // "ask us", not free
        ->and($offers->first()['price'])->toBe('450.00')->and($offers->first()['priceCurrency'])->toBe('ZAR');

    $names = $offers->pluck('itemOffered.name')->map(fn ($n) => mb_strtolower($n));
    expect($names->count())->toBe($names->unique()->count()); // each service once, even when two pages list it
    $this->get($this->base.'/llms.txt')->assertOk()->assertSee('# Glow Salon')->assertSee('- Consultation — ask for a price')
        ->assertSee('— R450')->assertSee('- Phone: 082 555 0101')->assertDontSee('## Opening hours');
});

it('includes opening hours once the owner confirms them, leaving out closed days', function () {
    ($this->launch)();
    $this->ctx->run($this->glow, fn () => app(LaunchChecklist::class)->confirm('hours', true, null));
    $days = collect(($this->jsonLd)()['openingHoursSpecification'])->pluck('dayOfWeek')->map(fn ($d) => basename($d));
    expect($days)->toContain('Monday')->not->toContain('Sunday');
    $this->get($this->base.'/llms.txt')->assertSee('## Opening hours')->assertSee('- Sunday: closed');
});

it('carries WURK’s credit at the foot of every page, nofollow, outside the owner’s content (28.3)', function () {
    ($this->launch)();
    $html = (string) $this->get($this->base.'/')->assertOk()->getContent();

    expect($html)->toContain('data-wurk-credit')
        ->toContain('<a href="https://www.mayuraconsultancy.com" rel="nofollow noopener" target="_blank"')
        ->toContain('Developed by Mayura Consultancy Services');
});

it('lets any visitor report the website to WURK, from a link the owner can’t remove (130)', function () {
    ($this->launch)();
    $html = (string) $this->get($this->base.'/')->assertOk()->getContent();
    $host = parse_url($this->base, PHP_URL_HOST);

    expect($html)->toContain('data-wurk-report')
        ->toContain('<a href="https://'.config('wurk.domains.root').'/report-abuse?site='.rawurlencode((string) $host).'" rel="nofollow noopener"')
        ->toContain('Report this website');
});

it('serves robots.txt with its sitemap on the business’s address — not a file shared by every site (28.4)', function () {
    ($this->launch)();
    expect(is_file(public_path('robots.txt')))->toBeFalse(); // it would answer for every website before WURK could
    $this->get($this->base.'/robots.txt')->assertOk()->assertSee('Sitemap: '.$this->base.'/sitemap.xml', false);
});

it('tells search engines straight away when a live business publishes a page, where IndexNow is on (28.4)', function () {
    Queue::fake();
    config(['wurk.seo.indexnow' => false]);
    ($this->launch)();
    Queue::assertNotPushed(PingIndexNow::class);

    config(['wurk.seo.indexnow' => true]);
    ($this->launch)();
    Queue::assertPushed(PingIndexNow::class, fn (PingIndexNow $job) => $job->host === 'glow-salon.'.config('wurk.domains.root')
        && in_array('https://glow-salon.'.config('wurk.domains.root').'/', $job->urls, true));

    // The job sends WURK's key; search engines fetch it from the business's own address.
    Http::fake(['api.indexnow.org/*' => Http::response('', 202)]);
    (new PingIndexNow('glow-salon.'.config('wurk.domains.root'), ['https://glow-salon.'.config('wurk.domains.root').'/']))->handle(app(SearchPings::class));
    $key = (string) app(SearchPings::class)->key();
    Http::assertSent(fn ($r) => $r->url() === PingIndexNow::ENDPOINT && $r['key'] === $key
        && $r['keyLocation'] === 'https://glow-salon.'.config('wurk.domains.root').'/'.$key.'.txt');
    $this->get($this->base.'/'.$key.'.txt')->assertOk()->assertContent($key);
    $this->get($this->base.'/'.str_repeat('0', 32).'.txt')->assertNotFound();
});
