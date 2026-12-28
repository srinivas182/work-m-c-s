<?php

declare(strict_types=1);

namespace Wurk\Website\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Vite;
use Wurk\Billing\Contracts\ServiceStatus;
use Wurk\Messaging\Contracts\WhatsAppBusiness;
use Wurk\Platform\Contracts\PlatformCredit;
use Wurk\Platform\Support\FileOrigins;
use Wurk\Tenancy\Contracts\CurrentTenant;
use Wurk\Tenancy\Contracts\CustomDomains;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;
use Wurk\Tenancy\Contracts\TenantProvisioner;
use Wurk\Website\Analytics\SiteVisits;
use Wurk\Website\Models\Page;
use Wurk\Website\Models\PageRender;
use Wurk\Website\Models\PageSlug;
use Wurk\Website\Models\PageVersion;
use Wurk\Website\Models\ProductRender;
use Wurk\Website\Models\Site;
use Wurk\Website\Support\ChatBot;
use Wurk\Website\Support\FontPreloads;
use Wurk\Website\Support\HeadlineTests;
use Wurk\Website\Support\ProductPages;
use Wurk\Website\Support\PublicAssets;
use Wurk\Website\Support\SiteFacts;
use Wurk\Website\Support\SiteSeo;

/**
 * Public websites at {handle}.{root}: each page's newest rendered version, wrapped in the page
 * shell from the current build. Suspended → 503; not yet published → coming soon; renamed → 301.
 */
final class PublicSiteController
{
    public function __invoke(Request $request, string $handle, TenantDirectory $tenants, TenantContext $context): Response|RedirectResponse
    {
        $path = trim($request->path(), '/');
        $slug = $path === '' ? null : $path;
        $tenant = $tenants->findByHandle($handle);
        // On hold (Sprint 66: a week after an unpaid trial, or suspended or closed): every address shows the paused
        // page. Decided on each request, so paying brings the website back on the next visit.
        if ($tenant !== null && $tenant->isActive() && app()->bound(ServiceStatus::class) && app(ServiceStatus::class)->websiteOnHold($tenant->tenantId())) {
            return $context->run($tenant, fn (): Response => $this->holding($tenant));
        }
        if ($tenant !== null && $tenant->isActive() && $slug === 'cart') {
            $cart = $context->run($tenant, function () use ($tenant): ?Response {
                $render = ProductRender::query()->find(ProductPages::cartId($tenant->tenantId())); // only while the business takes orders online

                return $render === null ? null : $this->respond($tenant, $render->path, $render->rendered_at?->getTimestamp(), '/cart', false);
            });
            if ($cart !== null) {
                return $cart;
            }
            // Not taking orders: an older page at /cart (made before the shop reserved it) still shows.
        }
        if ($tenant !== null && $tenant->isActive() && preg_match('#^shop/([a-z0-9-]+)$#', (string) $slug, $m) === 1) {
            return $context->run($tenant, function () use ($tenant, $m): Response {
                $render = ProductRender::query()->where('slug', $m[1])->first(); // only published products have one
                if ($render === null) {
                    return $this->status($tenant->displayName(), 404, 'Product not found', 'This product isn’t available.', home: true);
                }

                return $this->respond($tenant, $render->path, $render->rendered_at?->getTimestamp(), '/shop/'.$m[1], false);
            });
        }
        if ($tenant === null || ($slug !== null && preg_match('/^[a-z0-9-]+$/', $slug) !== 1)) {
            return $this->status($tenant?->displayName() ?? 'WURK', 404, 'Page not found', 'This page doesn’t exist.', home: $tenant !== null);
        }
        if (! $tenant->isActive()) {
            return $this->status($tenant->displayName(), 503, 'Temporarily unavailable', 'This website is temporarily unavailable. Please check back soon.', home: false, headers: ['Retry-After' => '3600']);
        }

        return $context->run($tenant, function () use ($slug, $tenant): Response|RedirectResponse {
            $page = $slug === null ? Page::query()->where('is_home', true)->first() : Page::query()->where('slug', $slug)->first();
            if ($page === null && $slug !== null && ($old = PageSlug::query()->find($slug)) !== null) {
                $now = Page::query()->find($old->page_id);
                if ($now !== null) {
                    return new RedirectResponse($now->is_home ? '/' : '/'.$now->slug, 301, $this->securityHeaders()); // shared links keep working
                }
            }
            // Sprint 129: "Contact us" never leads nowhere. Many designs keep contact details as a section rather than a
            // page, so /contact goes to the published page that has them (or the home page) instead of "Page not found".
            if ($page === null && in_array($slug, ['contact', 'contact-us', 'contacts'], true) && ($to = $this->contactSection()) !== null) {
                return new RedirectResponse($to, 302, $this->securityHeaders());
            }
            // Only pages that are published now. Prefer the published version's render; while a new
            // publish is still rendering, the previous render stays live.
            $render = $page === null || $page->published_version_id === null ? null
                : (PageRender::query()->whereKey($page->published_version_id)->whereNotNull('path')->first()
                    ?? PageRender::query()->whereIn('page_version_id', PageVersion::query()->where('page_id', $page->id)->select('id'))
                        ->whereNotNull('path')->orderByDesc('rendered_at')->first());
            if ($render === null || $render->path === null) {
                return $slug === null
                    ? $this->status($tenant->displayName(), 200, 'Coming soon', 'This website is being prepared. Please check back soon.', home: false)
                    : $this->status($tenant->displayName(), 404, 'Page not found', 'This page doesn’t exist.', home: true);
            }

            return $this->respond($tenant, $render->path, $render->rendered_at?->getTimestamp(), $page->is_home ? '/' : '/'.$page->slug, $page->is_home);
        });
    }

    /** The address the visitor used: the business's own domain (17.3, always HTTPS) or its WURK address. */
    /** Where a visitor finds the business's contact details: the first published page with a contact section. */
    private function contactSection(): ?string
    {
        $pages = Page::query()->whereNotNull('published_version_id')->orderByDesc('is_home')->get(['id', 'slug', 'is_home', 'published_version_id']);
        $withContact = PageVersion::query()->whereIn('id', $pages->pluck('published_version_id')->filter())
            ->where(fn ($q) => $q->where('content', 'like', '%"type":"Contact"%')->orWhere('content', 'like', '%"type": "Contact"%'))->pluck('id')->all();
        $page = $pages->first(fn (Page $p) => ! $p->is_home && in_array($p->published_version_id, $withContact, true))
            ?? $pages->first(fn (Page $p) => $p->is_home && in_array($p->published_version_id, $withContact, true));
        if ($page !== null) {
            return ($page->is_home ? '/' : '/'.$page->slug).'#contact';
        }

        return $pages->contains(fn (Page $p) => $p->is_home) ? '/' : null;
    }

    private static function origin(): string
    {
        $custom = request()->attributes->get(CustomDomains::REQUEST_HOST);

        return is_string($custom) ? 'https://'.$custom : request()->getSchemeAndHttpHost();
    }

    /**
     * 123.4: a product's structured data with its own address, and photos as full addresses.
     *
     * @param  array<string, mixed>  $ld
     * @return array<string, mixed>
     */
    private static function productLd(array $ld, string $url): array
    {
        $ld['url'] = $url;
        $ld['image'] = array_map(fn ($src) => str_starts_with((string) $src, 'http') ? (string) $src : self::origin().$src, (array) ($ld['image'] ?? []));
        if (is_array($ld['offers'] ?? null)) {
            $ld['offers']['url'] = $url;
        }

        return array_filter($ld, fn ($v) => $v !== null && $v !== []);
    }

    /** The page shell around stored content (pages and product pages share it): caching, assets, headers. */
    private function respond(CurrentTenant $tenant, string $path, ?int $renderedAt, string $canonical, bool $home): Response
    {
        app(SiteVisits::class)->record(request(), $canonical); // website analytics (15.2) — also for "not modified"
        // Revalidation: the tag changes with the render and with the build, so a new publish or a
        // deploy is never hidden behind a cached copy. Cache-Tag lets the CDN purge a whole site (Sprint 17).
        $assets = app(PublicAssets::class);
        // The chat: on, and not hidden on this page (decision B). Part of the ETag, so switching it reaches visitors at once.
        $bot = app(ChatBot::class);
        $chatHere = $bot->live() && ! in_array($canonical, $bot->settings()['hidden'], true);
        // The developer credit (28.3) is drawn here, outside the owner's content, so it can't be edited away.
        $credit = app(PlatformCredit::class)->get();
        // 137: a running headline test shows each visitor their half's words — part of the ETag, so halves never mix.
        $test = $home ? app(HeadlineTests::class)->running() : null;
        $version = $test === null ? null : app(HeadlineTests::class)->bucket(request(), $test);
        if ($test !== null && $version !== null) {
            app(HeadlineTests::class)->recordView(request(), $test, $version);
        }
        $etag = '"'.sha1($path.'|'.$renderedAt.'|'.$assets->stylesheet().'|'.($chatHere ? 'chat' : '').'|'.json_encode($credit).'|'.($test === null ? '' : $test->id.$version)).'"';
        $caching = ['ETag' => $etag, 'Cache-Control' => 'public, max-age=0, must-revalidate', 'Cache-Tag' => 'site-'.$tenant->tenantId()];
        if (request()->header('If-None-Match') === $etag) {
            return new Response('', 304, [...$caching, ...$this->securityHeaders()]);
        }

        $site = Site::query()->find($tenant->tenantId());
        $facts = app(SiteFacts::class)->collect(); // once per request: structured data and the WhatsApp button
        $stored = (array) json_decode((string) Storage::disk((string) config('wurk.site_pages_disk', 'local'))->get($path), true);
        $body = (string) ($stored['body'] ?? '');
        if ($test !== null && $version !== null) {
            $body = HeadlineTests::swap($body, $test, $version);
        }
        $html = view('website::public.page', [
            'demo' => $tenant->isDemo(), // an agent's demo (Sprint 14.8): banner and noindex
            'claim' => $tenant->isDemo() ? route('signup.claim', ['token' => app(TenantProvisioner::class)->claimToken($tenant->tenantId(), CarbonImmutable::instance($tenant->createdAt() ?? now())->addDays((int) config('wurk.demo_days', 14)))]) : null, // Make it yours (14.8b)
            'title' => (string) ($stored['title'] ?? $tenant->displayName()),
            'description' => $stored['description'] ?? null,
            'preloads' => app(FontPreloads::class)->for(array_values(array_filter((array) ($stored['fonts'] ?? []), 'is_string'))),
            'stylesheet' => $assets->stylesheet(),
            // Also for the phone's floating booking button, which keeps keyboard focus from landing behind it.
            'islands' => str_contains($body, 'data-island=') || str_contains($body, 's-dock') ? $assets->islands() : null,
            'chat' => $chatHere, // decided here — never by whether an asset address exists
            'chatScript' => $chatHere ? $assets->chat() : null,
            'body' => $body,
            'credit' => $credit,
            'canonical' => self::origin().$canonical,
            'image' => ($img = $stored['image'] ?? null) ? self::origin().$img : null,
            'siteName' => $tenant->displayName(),
            // WhatsApp chat button from the published contact details: digits, a leading 0 becomes 27
            // (as the Contact section does), or the business's connected number. A plain link — no third-party script.
            // With a connected number, the chat starts with the owner's message (click-to-chat, 21.5).
            'whatsapp' => ($wa = preg_replace('/\D/', '', $facts['contact']['whatsapp']) ?? '') === '' ? app(WhatsAppBusiness::class)->number() : (str_starts_with($wa, '0') ? '27'.substr($wa, 1) : $wa),
            'whatsappText' => app(WhatsAppBusiness::class)->connected() ? app(WhatsAppBusiness::class)->chatText() : null,
            'favicon' => $site?->branding['favicon'] ?? null,
            'jsonLd' => $home ? json_encode(app(SiteSeo::class)->localBusiness($facts, self::origin()), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)
                : (is_array($ld = $stored['ld'] ?? null) ? json_encode(self::productLd($ld, self::origin().$canonical), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) : null), // 123.4
        ])->render();

        return new Response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8', ...$caching, ...($tenant->isDemo() ? ['X-Robots-Tag' => 'noindex, nofollow'] : []), ...$this->securityHeaders()]);
    }

    /**
     * The paused page (Sprint 66): the business's name and logo in its colour, and that the website is temporarily
     * unavailable — no contact details, photos or prices, so it never stands in for the website (the owner's decision,
     * 3 Dec 2026). 503 with Retry-After, so search engines keep the site's place for a while; never cached.
     */
    private function holding(CurrentTenant $tenant): Response
    {
        app(SiteVisits::class)->record(request(), '/'); // counted, so the owner hears how many people they're missing
        $site = Site::query()->find($tenant->tenantId());
        $brand = (string) ($site?->branding['primary'] ?? '');
        $html = view('website::public.holding', [
            'name' => $tenant->displayName(),
            'favicon' => $site?->branding['favicon'] ?? null,
            'logo' => $site?->branding['logo'] ?? null,
            'brand' => preg_match('/^#[0-9a-fA-F]{3,8}$/', $brand) === 1 ? $brand : '#1b1640', // into a style: colours only
            'credit' => app(PlatformCredit::class)->get(),
        ])->render();

        return new Response($html, 503, ['Content-Type' => 'text/html; charset=UTF-8', 'Retry-After' => '86400',
            'Cache-Control' => 'no-store', ...$this->securityHeaders()]);
    }

    /** @param  array<string, string>  $headers */
    private function status(string $business, int $code, string $heading, string $message, bool $home, array $headers = []): Response
    {
        $html = view('website::public.status', compact('business', 'heading', 'message', 'home'))->render();

        return new Response($html, $code, ['Content-Type' => 'text/html; charset=UTF-8', 'X-Robots-Tag' => 'noindex', ...$headers, ...$this->securityHeaders()]);
    }

    /**
     * Nothing from other sites (no third-party requests — POPIA), no framing, no sniffing.
     * Inline style attributes carry each site's theme colours, hence 'unsafe-inline' for styles only.
     *
     * @return array<string, string>
     */
    private function securityHeaders(): array
    {
        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'X-Frame-Options' => 'DENY',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), interest-cohort=()',
            'Vary' => 'Save-Data, Cookie', // lite mode (24.4) changes the page
        ];
        // frame-src: the "Map and directions" section's map, loaded only when a visitor taps "Show the map" (20.2).
        if (! Vite::isRunningHot()) { // the development server lives on another origin
            // Photos and videos come from WURK's file address (or its CDN), not the business's own domain.
            $files = implode('', array_map(fn (string $o) => ' '.$o, FileOrigins::all()));
            $headers['Content-Security-Policy'] = "default-src 'self'; img-src 'self' data:{$files}; media-src 'self'{$files}; style-src 'self' 'unsafe-inline'; font-src 'self'; script-src 'self'; connect-src 'self'; frame-src https://www.google.com; form-action 'self'; frame-ancestors 'none'; base-uri 'none'; object-src 'none'";
        }

        return $headers;
    }
}
