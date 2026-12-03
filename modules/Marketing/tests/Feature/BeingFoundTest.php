<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Wurk\Marketing\Http\Controllers\SeoController;
use Wurk\Marketing\Support\HeadlineTest;
use Wurk\Marketing\Support\SiteSettings;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Platform\Contracts\PlatformCredit;
use Wurk\Security\Contracts\PlatformSettings;

uses(InteractsWithIdentity::class);

/*
 * Sprint 28: the home page, the developer credit and being found by search engines and AI assistants.
 */

function rootUrl(string $path = '/'): string
{
    return 'http://'.config('wurk.domains.root').$path;
}

function sellStart(): void
{
    app(PackageCatalog::class)->create([
        'key' => 'start', 'name' => 'Start', 'description' => 'Website and bookings.', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 26000, 'yearly_price_cents' => 260000, 'trial_days' => 14, 'storage_mb' => 2048, 'staff_limit' => 0,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => true, 'monthly_credits' => 50, 'referral_max_levels' => 7,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'bookings', 'chatbot'],
    ], null);
}

it('welcomes search engines and AI crawlers on the marketing site, with its sitemaps (28.4)', function () {
    $robots = (string) $this->get(rootUrl('/robots.txt'))->assertOk()->assertHeader('content-type', 'text/plain; charset=UTF-8')->getContent();

    expect($robots)->toContain("User-agent: *\nAllow: /")
        ->toContain('User-agent: GPTBot')->toContain('User-agent: ClaudeBot')->toContain('User-agent: PerplexityBot')->toContain('User-agent: Google-Extended')
        ->toContain('Sitemap: https://'.config('wurk.domains.root').'/sitemap.xml')
        ->toContain('Sitemap: https://'.config('wurk.domains.help').'/sitemap.xml')
        ->not->toContain('Disallow: /');

    $sitemap = (string) $this->get(rootUrl('/sitemap.xml'))->assertOk()->assertHeader('content-type', 'application/xml; charset=UTF-8')->getContent();
    $xml = simplexml_load_string($sitemap);
    expect($xml)->not->toBeFalse()->and(count($xml->url))->toBe(count(SeoController::PAGES) + 26 + 2) // + the guides index (32) and the directory (34)
        ->and($sitemap)->toContain(rootUrl('/pricing'))->toContain(rootUrl('/legal/privacy'))->toContain('<lastmod>');
});

it('describes WURK and its packages, VAT included, in llms.txt (28.4)', function () {
    sellStart();

    $llms = (string) $this->get(rootUrl('/llms.txt'))->assertOk()->getContent();

    expect($llms)->toStartWith("# WURK\n")
        ->toContain('- Start: R299 a month including VAT, 14-day free trial.')
        ->toContain('Unlimited staff on every package')
        ->toContain('https://'.config('wurk.domains.app').'/signup');
});

it('keeps the signed-in addresses out of search results, and not the marketing site (28.4)', function () {
    foreach (['app', 'admin', 'my'] as $host) {
        $this->get('http://'.config("wurk.domains.{$host}").'/robots.txt')->assertOk()->assertSee("User-agent: *\nDisallow: /", false);
    }
    $this->get('http://'.config('wurk.domains.app').'/sign-in')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->get('http://'.config('wurk.domains.app').'/signup')->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    $this->get(rootUrl('/'))->assertOk()->assertHeaderMissing('X-Robots-Tag');
    $this->get(rootUrl('/pricing'))->assertHeaderMissing('X-Robots-Tag');
});

it('serves the IndexNow key only for WURK’s own key', function () {
    $key = app(SiteSettings::class)->all()['indexnow_key'];
    expect($key)->toMatch('/^[a-f0-9]{32}$/')->and(app(SiteSettings::class)->all()['indexnow_key'])->toBe($key); // made once

    $this->get(rootUrl("/{$key}.txt"))->assertOk()->assertContent($key);
    $this->get(rootUrl('/'.str_repeat('a', 32).'.txt'))->assertNotFound();
});

it('writes structured data, the canonical address and ownership codes into the page head (28.4)', function () {
    sellStart();
    app(SiteSettings::class)->save(['credit_text' => 'Developed by Mayura Consultancy Services', 'credit_url' => 'https://www.mayuraconsultancy.com', 'founding_limit' => 1000,
        'whatsapp' => '+27821234567', 'google_verification' => 'g-code_123', 'bing_verification' => 'B1NG'], null);

    $html = (string) $this->get(rootUrl('/'))->assertOk()->getContent();

    expect($html)->toContain('<link rel="canonical" href="'.rootUrl('/').'">')
        ->toContain('<meta name="google-site-verification" content="g-code_123">')
        ->toContain('<meta name="msvalidate.01" content="B1NG">');
    preg_match('#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $html, $m);
    $types = array_column(json_decode($m[1], true)['@graph'], '@type');
    expect($types)->toBe(['Organization', 'SoftwareApplication', 'FAQPage']);
    $software = json_decode($m[1], true)['@graph'][1];
    expect($software['offers'][0])->toMatchArray(['name' => 'Start', 'priceCurrency' => 'ZAR', 'price' => '299.00'])
        ->and($software['offers'][0]['priceSpecification']['valueAddedTaxIncluded'])->toBeTrue();

    // Signed-in pages carry none of it.
    expect((string) $this->get('http://'.config('wurk.domains.app').'/sign-in')->getContent())->not->toContain('application/ld+json');
});

it('shows each visitor one headline, counts the visit, and keeps it in a cookie the sign-up address can read (28.1)', function () {
    sellStart();
    $first = $this->get(rootUrl('/'))->assertOk()->assertInertia(fn (Assert $p) => $p->component('Marketing::Home')
        ->has('faq', 6)->where('foundingLeft', 1000)->where('whatsapp', null)->where('helpUrl', null)); // 70: no help centre link until it has articles
    $cookie = collect($first->headers->getCookies())->first(fn ($c) => $c->getName() === HeadlineTest::COOKIE);
    expect($cookie)->not->toBeNull()->and($cookie->getDomain())->toBe('.'.config('wurk.domains.root'))->and($cookie->getValue())->toBeIn(['a', 'b']);

    $this->withUnencryptedCookie(HeadlineTest::COOKIE, 'b')->get(rootUrl('/'))->assertInertia(fn (Assert $p) => $p->where('headline', 'b'));
    app(HeadlineTest::class)->signedUp('b');
    app(HeadlineTest::class)->signedUp('nonsense'); // ignored

    $results = collect(app(HeadlineTest::class)->results())->keyBy('variant');
    expect($results['b']['views'])->toBeGreaterThanOrEqual(1)->and($results['b']['signups'])->toBe(1)
        ->and(DB::table('marketing_headline_counts')->where('variant', 'nonsense')->exists())->toBeFalse();
});

it('puts the developer credit at the foot of every page; WURK’s staff change it and owners can’t (28.3)', function () {
    $this->get(rootUrl('/'))->assertSee('Developed by Mayura Consultancy Services')->assertSee('href="https://www.mayuraconsultancy.com" rel="noopener"', false);
    $this->get('http://'.config('wurk.domains.app').'/sign-in')->assertSee('Developed by Mayura Consultancy Services');

    $super = $this->staffWithRole('super-admin');
    $this->actingAs($super)->get($this->admin('/site'))->assertOk()->assertInertia(fn (Assert $p) => $p->component('Marketing::Admin/Site')
        ->where('settings.credit_text', 'Developed by Mayura Consultancy Services')->has('headlines', 2));
    $this->actingAs($super)->put($this->admin('/site'), ['credit_text' => 'Powered by WURK', 'credit_url' => 'https://wurk.co.za', 'founding_limit' => 500, 'whatsapp' => '+27 82 123 4567'])
        ->assertSessionHasNoErrors();
    expect(app(PlatformCredit::class)->get())->toBe(['text' => 'Powered by WURK', 'url' => 'https://wurk.co.za'])
        ->and(app(SiteSettings::class)->all()['whatsapp'])->toBe('+27821234567');
    $this->get(rootUrl('/'))->assertSee('Powered by WURK')->assertDontSee('Mayura');

    $this->actingAs($super)->put($this->admin('/site'), ['credit_text' => '', 'credit_url' => '', 'founding_limit' => 0]);
    expect(app(PlatformCredit::class)->get())->toBeNull();
    $this->get(rootUrl('/'))->assertDontSee('data-wurk-credit', false);

    $this->actingAs($super)->put($this->admin('/site'), ['credit_text' => 'x', 'credit_url' => 'http://not-secure.example', 'founding_limit' => -1, 'whatsapp' => 'call me'])
        ->assertSessionHasErrors(['credit_url', 'founding_limit', 'whatsapp']);

    // Only staff who may manage the marketing site.
    $support = $this->staffWithRole('support', 'help@wurk.co.za');
    $this->actingAs($support)->get($this->admin('/site'))->assertForbidden();
});

it('has default terms and a POPIA privacy notice with the company’s details (28)', function () {
    $this->get(rootUrl('/legal/terms'))->assertInertia(fn (Assert $p) => $p->component('Marketing::Legal')->where('page', 'terms')
        ->where('company.name', 'Wurk Africa (Pty) Ltd')->where('company.address', null)->where('contact.support', config('wurk.support_email')));
    app(PlatformSettings::class)->set('invoice_issuer', ['name' => 'Wurk Africa (Pty) Ltd', 'address' => '12 Main Rd, Sandton', 'registration' => '2026/123456/07'], null);
    $this->get(rootUrl('/legal/privacy'))->assertInertia(fn (Assert $p) => $p->where('page', 'privacy')
        ->where('company.address', '12 Main Rd, Sandton')->where('company.registration', '2026/123456/07')->where('contact.security', config('wurk.security.contact')));
});
