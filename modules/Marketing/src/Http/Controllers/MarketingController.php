<?php

declare(strict_types=1);

namespace Wurk\Marketing\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Marketing\Actions\RecordContactMessage;
use Wurk\Marketing\Models\Guide;
use Wurk\Marketing\Support\HeadlineTest;
use Wurk\Marketing\Support\IndustryPages;
use Wurk\Marketing\Support\SiteSettings;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\PackageExtras;
use Wurk\Platform\Support\ArticleText;
use Wurk\Security\Contracts\PlatformSettings;
use Wurk\Website\Contracts\SiteTemplates;

/** wurk.co.za. Pages are server-rendered for search engines (Inertia SSR on this host only). */
final class MarketingController
{
    public function __construct(private readonly Catalog $catalog) {}

    /** The home page's questions (28.4): the answer first, in owners' words — also its FAQPage structured data. */
    public const HOME_FAQ = [
        ['q' => 'What is WURK?', 'a' => 'WURK is one app for running a small business in South Africa: a website that takes bookings, orders and payments, an online shop, your customer list, invoices, reviews, loyalty cards and WhatsApp reminders, set up for your kind of business.'],
        ['q' => 'How much does WURK cost?', 'a' => 'From R299 a month including VAT (Start), R699 (Grow) or R1,499 (Pro). Yearly is two months free. Every package has a 14-day free trial, unlimited staff and your own web address.'],
        ['q' => 'Do I need a website already?', 'a' => 'No. Pick one of three designs made for your industry, add your services and prices, and publish. Most owners are live the same day, on yourname.wurk.co.za or their own domain.'],
        ['q' => 'Can customers book and pay online?', 'a' => 'Yes. Customers choose a time, pay a deposit or the full price by card or EFT through your own payment provider, and get a WhatsApp reminder. Payments go straight to your account; WURK takes no commission.'],
        ['q' => 'Does WURK work on WhatsApp?', 'a' => 'Yes. Reminders, order updates, receipts and specials go out on WhatsApp, and WURK AI can answer customers’ questions and take bookings for you.'],
        ['q' => 'Is my data safe and kept in South Africa?', 'a' => 'Yes. WURK is hosted in South Africa and follows POPIA. Your customers’ details belong to your business; we never sell them or use them for advertising.'],
    ];

    public function home(Request $request, HeadlineTest $headlines, SiteSettings $site): Response
    {
        $headline = $headlines->forVisitor($request);
        $headlines->viewed($headline);
        $packages = $this->catalog->onSale();

        return $this->page('Marketing::Home', ['packages' => $packages, 'headline' => $headline, 'foundingLeft' => $site->foundingPlacesLeft(), 'faq' => self::HOME_FAQ],
            jsonLd: [$this->organisation(), $this->software($packages), $this->faqPage(self::HOME_FAQ)]);
    }

    public function pricing(SiteSettings $site): Response
    {
        $packages = $this->catalog->onSale();

        $e = app(PackageExtras::class)->all(); // 30b
        $extras = ['pause_cents' => $e['pause']['on'] ? (int) round($e['pause']['monthly_cents'] * 1.15) : null,
            'addon_from_cents' => $e['addons'] === [] ? null : (int) round(min($e['addons']) * 1.15), 'yearly_bonus_credits' => $e['yearly_bonus_credits'], 'yearly_bonus_site' => $e['yearly_bonus_site']];

        return $this->page('Marketing::Pricing', ['packages' => $packages, 'foundingLeft' => $site->foundingPlacesLeft(), 'extras' => $extras], jsonLd: [$this->software($packages)]);
    }

    /** Guides for owners (32), newest first. */
    public function guides(): Response
    {
        $guides = Guide::query()->where('status', 'published')->orderByDesc('published_at')->limit(120)
            ->get(['slug', 'title', 'description', 'industry', 'published_at']);

        return $this->page('Marketing::Guides', ['guides' => $guides->map(fn (Guide $g) => ['slug' => $g->slug, 'title' => $g->title, 'description' => $g->description,
            'industry' => $g->industry === null ? null : (IndustryPages::bySlug($g->industry)['name'] ?? null), 'date' => $g->published_at?->toDateString()])->all()]);
    }

    /** One guide (32): Article and FAQPage structured data; the trade's page and sign-up at the end. */
    public function guide(string $slug): Response
    {
        $g = Guide::query()->where('slug', $slug)->where('status', 'published')->firstOrFail();
        $root = 'https://'.config('wurk.domains.root');
        $trade = $g->industry === null ? null : IndustryPages::bySlug($g->industry);
        $jsonLd = [['@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $g->title, 'description' => $g->description,
            'datePublished' => $g->published_at?->toIso8601String(), 'dateModified' => $g->updated_at?->toIso8601String(), 'url' => $root.'/guides/'.$g->slug,
            'author' => ['@type' => 'Organization', 'name' => 'WURK', 'url' => $root], 'publisher' => ['@type' => 'Organization', 'name' => 'WURK', 'url' => $root]]];
        if (($g->faq ?? []) !== []) {
            $jsonLd[] = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn (array $f) => ['@type' => 'Question', 'name' => $f['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $g->faq ?? [])];
        }

        return $this->page('Marketing::Guide', ['guide' => ['title' => $g->title, 'description' => $g->description, 'blocks' => ArticleText::blocks($g->body), 'faq' => $g->faq ?? [],
            'date' => $g->published_at?->toDateString(), 'trade' => $trade === null ? null : ['slug' => $trade['slug'], 'name' => $trade['name']]],
            'more' => Guide::query()->where('status', 'published')->where('id', '!=', $g->id)->when($g->industry !== null, fn ($q) => $q->orderByRaw('industry = ? desc', [$g->industry]))
                ->orderByDesc('published_at')->limit(3)->get(['slug', 'title'])->map(fn (Guide $x) => ['slug' => $x->slug, 'title' => $x->title])->all()], jsonLd: $jsonLd);
    }

    /** An industry's page (29.1): what WURK does for that trade, its three designs, the price and its questions. */
    public function industry(string $industry, SiteTemplates $templates): Response
    {
        $page = IndustryPages::bySlug($industry) ?? abort(404);
        $category = collect($templates->catalogue())->firstWhere('key', $page['key']);
        $designs = array_map(fn (array $t) => ['key' => $t['key'], 'name' => $t['name'], 'description' => $t['description'], 'colour' => $t['colour'], 'image' => $t['image']],
            (array) ($category['templates'] ?? []));
        $related = array_values(array_map(fn (array $p) => ['slug' => $p['slug'], 'name' => $p['name']],
            array_filter(IndustryPages::all(), fn (array $p) => $p['group'] === $page['group'] && $p['slug'] !== $page['slug'])));
        $root = 'https://'.config('wurk.domains.root');
        $url = $root.'/'.$page['slug'];
        $faq = array_map(fn (array $f) => ['q' => $f[0], 'a' => $f[1]], $page['faq']);
        $from = collect($this->catalog->onSale())->min(fn (array $p) => (int) $p['monthly_cents']);

        return $this->page('Marketing::Industry', [
            'industry' => [...$page, 'faq' => $faq, 'groupName' => IndustryPages::GROUPS[$page['group']] ?? ''],
            'designs' => $designs, 'related' => $related, 'fromCents' => $from === null ? null : (int) round($from * 1.15),
            'previewBase' => 'https://'.config('wurk.domains.app').'/templates',
        ], jsonLd: [
            ['@context' => 'https://schema.org', '@type' => 'Service', 'name' => 'WURK for '.$page['name'], 'serviceType' => 'Business management software',
                'description' => $page['lead'], 'url' => $url, 'areaServed' => 'ZA', 'provider' => ['@type' => 'Organization', 'name' => 'WURK', 'url' => $root.'/'],
                ...($from === null ? [] : ['offers' => ['@type' => 'Offer', 'priceCurrency' => 'ZAR', 'price' => number_format(round($from * 1.15 / 100), 2, '.', ''),
                    'priceSpecification' => ['@type' => 'UnitPriceSpecification', 'price' => number_format(round($from * 1.15 / 100), 2, '.', ''), 'priceCurrency' => 'ZAR',
                        'billingDuration' => 'P1M', 'valueAddedTaxIncluded' => true]]])],
            $this->faqPage($faq),
            ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'WURK', 'item' => $root.'/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $page['name'], 'item' => $url],
            ]],
        ]);
    }

    public function faq(): Response
    {
        return $this->page('Marketing::Faq');
    }

    public function contact(): Response
    {
        return $this->page('Marketing::Contact');
    }

    public function legal(string $page): Response
    {
        abort_unless(in_array($page, ['terms', 'privacy'], true), 404);

        // The company's details as set for WURK's invoices (Admin → Billing settings); never the sample ones.
        $issuer = array_filter((array) app(PlatformSettings::class)->get('invoice_issuer', []), fn ($v) => is_string($v) && trim($v) !== '');

        return $this->page('Marketing::Legal', [
            'page' => $page,
            'company' => ['name' => (string) ($issuer['name'] ?? config('wurk.company.name')), 'address' => $issuer['address'] ?? null, 'registration' => $issuer['registration'] ?? null],
            'contact' => ['support' => (string) config('wurk.support_email'), 'privacy' => (string) config('wurk.company.privacy_email'), 'security' => (string) config('wurk.security.contact')],
            'updated' => '2 December 2026',
        ]);
    }

    /** How WURK looks after businesses' data, in plain words (18.1b). */
    public function trust(): Response
    {
        return $this->page('Marketing::Trust', ['contact' => (string) config('wurk.security.contact')]);
    }

    /** WURK's accessibility statement (18.5b): what we aim for, how we test, what's known not to work, how to tell us. */
    public function accessibility(): Response
    {
        return $this->page('Marketing::Accessibility', ['contact' => (string) config('wurk.support_email')]);
    }

    /** Reporting a security problem: the responsible-disclosure policy (18.1b). */
    public function security(): Response
    {
        return $this->page('Marketing::Security', ['contact' => (string) config('wurk.security.contact')]);
    }

    public function sendContact(Request $request): RedirectResponse
    {
        // Bots fill every field; people never see this one.
        if ($request->filled('website')) {
            return back()->with('status', 'Thanks — we’ll be in touch within one working day.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'contact' => ['required', 'string', 'max:255'],
            'business' => ['nullable', 'string', 'max:120'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        app(RecordContactMessage::class)([
            'name' => (string) $data['name'], 'contact' => (string) $data['contact'],
            'business' => isset($data['business']) ? (string) $data['business'] : null, 'message' => (string) $data['message'],
        ], $request->ip());

        return back()->with('status', 'Thanks — we’ll be in touch within one working day.');
    }

    /**
     * @param  array<string, mixed>  $props
     * @param  list<array<string, mixed>>  $jsonLd  structured data for search engines and AI answers (28.4)
     */
    private function page(string $component, array $props = [], array $jsonLd = []): Response
    {
        $modules = array_map(fn ($m) => (string) ($m['name'] ?? ''), (array) config('wurk.modules', []));
        $site = app(SiteSettings::class)->all();
        $digits = $site['whatsapp'] === null ? null : preg_replace('/\D/', '', $site['whatsapp']);

        return Inertia::render($component, [...$props, 'moduleNames' => $modules, 'signupUrl' => 'https://'.config('wurk.domains.app').'/signup',
            'signInUrl' => 'https://'.config('wurk.domains.app').'/sign-in', 'helpUrl' => 'https://'.config('wurk.domains.help').'/', 'whatsapp' => $digits])
            ->withViewData([
                // Server-written into <head> (app.blade.php), so search engines see it with or without JavaScript.
                'seo' => [
                    'canonical' => request()->getSchemeAndHttpHost().request()->getPathInfo(),
                    'jsonLd' => $jsonLd === [] ? null : json_encode(count($jsonLd) === 1 ? $jsonLd[0] : ['@context' => 'https://schema.org', '@graph' => $jsonLd],
                        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG),
                    'google' => $site['google_verification'],
                    'bing' => $site['bing_verification'],
                ],
            ]);
    }

    /** @return array<string, mixed> */
    private function organisation(): array
    {
        $root = 'https://'.config('wurk.domains.root');

        return ['@context' => 'https://schema.org', '@type' => 'Organization', '@id' => $root.'/#organization', 'name' => 'WURK', 'url' => $root.'/',
            'legalName' => (string) config('wurk.company.name'), 'areaServed' => 'ZA', 'email' => (string) config('wurk.support_email'),
            'description' => 'One app for running a small business in South Africa: website, bookings, online shop, customers and WhatsApp.'];
    }

    /**
     * @param  list<array<string, mixed>>  $packages
     * @return array<string, mixed>
     */
    private function software(array $packages): array
    {
        $root = 'https://'.config('wurk.domains.root');
        $offers = array_map(fn (array $p) => ['@type' => 'Offer', 'name' => (string) $p['name'], 'priceCurrency' => 'ZAR',
            'price' => number_format(round(((int) $p['monthly_cents']) * 1.15 / 100), 2, '.', ''), 'url' => 'https://'.config('wurk.domains.app').'/signup?package='.$p['key'],
            'priceSpecification' => ['@type' => 'UnitPriceSpecification', 'price' => number_format(round(((int) $p['monthly_cents']) * 1.15 / 100), 2, '.', ''),
                'priceCurrency' => 'ZAR', 'billingDuration' => 'P1M', 'valueAddedTaxIncluded' => true]], $packages);

        return ['@context' => 'https://schema.org', '@type' => 'SoftwareApplication', 'name' => 'WURK', 'url' => $root.'/', 'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web, Android, iOS', 'publisher' => ['@id' => $root.'/#organization'], 'offers' => $offers];
    }

    /**
     * @param  list<array{q: string, a: string}>  $faq
     * @return array<string, mixed>
     */
    private function faqPage(array $faq): array
    {
        return ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn (array $f) => ['@type' => 'Question', 'name' => $f['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $faq)];
    }
}
