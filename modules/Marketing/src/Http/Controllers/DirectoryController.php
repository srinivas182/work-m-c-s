<?php

declare(strict_types=1);

namespace Wurk\Marketing\Http\Controllers;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Wurk\Marketing\Models\Listing;
use Wurk\Marketing\Support\Directories;
use Wurk\Marketing\Support\Directory;
use Wurk\Marketing\Support\DirectoryStats;
use Wurk\Marketing\Support\IndustryPages;
use Wurk\Marketing\Support\RendersMarketingPages;
use Wurk\Marketing\Support\SampleBusinesses;

/** wurk.co.za/find (Sprint 34): find a business by what it does and where; each one's page links to its own site, booking and WhatsApp. */
final class DirectoryController
{
    use RendersMarketingPages;

    public function find(Request $request, Directory $directory, ?string $trade = null, ?string $city = null): Response
    {
        abort_unless(app(Directories::class)->businessesOn(), 404); // 67: HQ's switch
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 80);
        $tradeSlug = $trade ?? (is_string($request->query('trade')) && IndustryPages::bySlug((string) $request->query('trade')) ? (string) $request->query('trade') : null);
        $town = $city !== null ? Str::of($city)->replace('-', ' ')->title()->toString() : mb_substr(trim((string) $request->query('area', '')), 0, 80);
        $filters = self::filters($request);
        $found = $directory->search($q, $tradeSlug, $town, max(1, (int) $request->query('page', 1)), $filters);
        if (DirectoryStats::human($request)) {
            DirectoryStats::add(array_values(array_map('strval', $found['results']->pluck('tenant_id')->all())), 'shown'); // 76: shown in a search
        }
        $tradeName = $tradeSlug === null ? null : IndustryPages::bySlug($tradeSlug)['name'] ?? null;
        $title = match (true) {
            $tradeName !== null && $town !== '' => "{$tradeName} in {$town}",
            $tradeName !== null => "{$tradeName} near you",
            $town !== '' => "Local businesses in {$town}",
            default => 'Find a local business',
        };
        if ($trade !== null && $found['total'] === 0) {
            abort(404); // a landing page only exists while it has businesses
        }

        return $this->page('Marketing::Find', [
            'title' => $title, 'q' => $q, 'trade' => $tradeSlug, 'area' => $town, 'total' => $found['total'],
            'page' => max(1, (int) $request->query('page', 1)), 'perPage' => Directory::PER_PAGE,
            'results' => $found['results']->map(fn (Listing $l) => [...self::card($l), 'km' => $found['km'][$l->handle] ?? null])->all(),
            // 74: the filters in use, and the map
            'filters' => ['open' => $filters['open'], 'verified' => $filters['verified'], 'rated' => $filters['rated'], 'max' => $filters['max'] === null ? null : intdiv($filters['max'], 100),
                'saved' => $filters['saved'] !== null, 'near' => $filters['near'] !== null, 'view' => $request->query('view') === 'map' ? 'map' : 'list'],
            'mapStyle' => (string) config('wurk.maps.style'),
            'trades' => array_map(fn (array $p) => ['slug' => $p['slug'], 'name' => $p['name']], IndustryPages::all()),
            'popular' => array_slice(array_values(array_filter($directory->places(), fn ($p) => $p['trade'] !== null)), 0, 24),
        ]);
    }

    /**
     * Sprint 74's filters from the address: ?open=1&verified=1&rated=1&max=300 (rand)&saved=a,b&lat=…&lng=… — all
     * optional, bounded.
     *
     * @return array{open: bool, verified: bool, rated: bool, max: int|null, saved: list<string>|null, near: array{0: float, 1: float}|null}
     */
    private static function filters(Request $request): array
    {
        $on = fn (string $k): bool => in_array((string) $request->query($k), ['1', 'true', 'on'], true);
        $max = (int) $request->query('max', 0);
        $saved = is_string($s = $request->query('saved')) ? array_values(array_filter(array_slice(explode(',', $s), 0, 100), fn ($h) => preg_match('/^[a-z0-9-]{1,63}$/', $h) === 1)) : null;
        $lat = $request->query('lat');
        $lng = $request->query('lng');
        $near = is_numeric($lat) && is_numeric($lng) && abs((float) $lat) <= 90 && abs((float) $lng) <= 180 ? [round((float) $lat, 4), round((float) $lng, 4)] : null;

        return ['open' => $on('open'), 'verified' => $on('verified'), 'rated' => $on('rated'), 'max' => $max > 0 ? min($max, 1_000_000) * 100 : null,
            'saved' => $saved, 'near' => $near];
    }

    /** Sprint 74: a QR code to a business's Shop Local profile — for its counter, flyers and vehicles. */
    public function qr(string $handle): SymfonyResponse
    {
        abort_unless(app(Directories::class)->businessesOn(), 404);
        Listing::query()->where('handle', $handle)->where('visible', true)->firstOrFail();
        $svg = (new Writer(new ImageRenderer(new RendererStyle(480, 2), new SvgImageBackEnd)))->writeString(route('marketing.listing', ['handle' => $handle]));

        return response($svg, 200, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'public, max-age=86400']);
    }

    /** Sprint 76: a tap on a way to reach the business (sent by the page as it goes; counts only). */
    public function tap(Request $request, string $handle): SymfonyResponse
    {
        $kind = (string) $request->input('kind', '');
        $tenant = in_array($kind, DirectoryStats::TAPS, true) && DirectoryStats::human($request)
            ? Listing::query()->where('handle', $handle)->where('visible', true)->value('tenant_id') : null;
        if ($tenant !== null) {
            DirectoryStats::add([(string) $tenant], $kind);
        }

        return response()->noContent();
    }

    /** Sprint 76: links to the business's own website say they came from Shop Local (its visitors, bookings and orders are credited to it). */
    private static function tagged(string $url): string
    {
        $parts = explode('#', $url, 2);
        $base = $parts[0];

        return $base.(str_contains($base, '?') ? '&' : '?').'utm_source=shoplocal'.(isset($parts[1]) ? '#'.$parts[1] : '');
    }

    public function listing(Request $request, string $handle): Response|SymfonyResponse
    {
        abort_unless(app(Directories::class)->businessesOn(), 404); // 67: HQ's switch
        $l = Listing::query()->where('handle', $handle)->where('visible', true)->firstOrFail();
        if (DirectoryStats::human($request)) {
            DirectoryStats::add([(string) $l->tenant_id], 'views'); // 76
        }
        $trade = $l->trade === null ? null : IndustryPages::bySlug($l->trade);
        $jsonLd = array_filter(['@context' => 'https://schema.org', '@type' => 'LocalBusiness', 'name' => $l->name, 'description' => $l->summary, 'url' => $l->website,
            'image' => $l->photo, 'telephone' => $l->phone ?? $l->whatsapp,
            'address' => $l->city === null ? null : ['@type' => 'PostalAddress', 'addressLocality' => $l->city, 'streetAddress' => $l->suburb, 'addressCountry' => 'ZA'],
            'geo' => $l->lat === null ? null : ['@type' => 'GeoCoordinates', 'latitude' => $l->lat, 'longitude' => $l->lng], // 74
            'aggregateRating' => $l->rating === null || $l->reviews === 0 ? null : ['@type' => 'AggregateRating', 'ratingValue' => (string) $l->rating, 'reviewCount' => $l->reviews],
        ]);

        $page = $this->page('Marketing::Listing', ['listing' => [...self::card($l), 'services' => $l->services ?? [], 'hours' => $l->hours,
            'trustParts' => array_map(fn (array $p) => ['label' => $p['label'], 'points' => $p['points'], 'max' => $p['max']], $l->trust ?? []),
            'map' => $l->lat !== null && $l->lng !== null ? 'https://www.google.com/maps/dir/?api=1&destination='.$l->lat.','.$l->lng // 74: to its pin
                : ($l->suburb !== null || $l->city !== null ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode(implode(', ', array_filter([$l->name, $l->suburb, $l->city]))) : null),
            'tradeName' => $trade['name'] ?? null, 'tradeSlug' => $trade['slug'] ?? null, 'profile' => self::profile($l),
            'url' => route('marketing.listing', ['handle' => $l->handle]), 'qr' => route('marketing.listing.qr', ['handle' => $l->handle])], 'mapStyle' => (string) config('wurk.maps.style')], jsonLd: SampleBusinesses::isSample($l->handle) ? [] : [$jsonLd]);

        // A sample business (67) is marked as one, never described to search engines and never indexed.
        if (! SampleBusinesses::isSample($l->handle)) {
            return $page;
        }
        $response = $page->toResponse(request());
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }

    /**
     * Sprint 71: the business page as a profile — what its website says about it, its latest reviews on WURK. A
     * business's own testimonials only when it says they're real (Testimonials block); a sample's are its design's
     * example ones, marked as such, and it has no address or email (they'd reach a real stranger).
     *
     * @return array<string, mixed>
     */
    private static function profile(Listing $l): array
    {
        $p = (array) ($l->profile ?? []);
        $sample = SampleBusinesses::isSample($l->handle);
        $list = fn (string $k): array => array_values((array) ($p[$k] ?? []));

        return ['highlights' => $list('highlights'), 'about' => $list('about'), 'features' => $list('features'), 'stats' => $list('stats'),
            'team' => $list('team'), 'faqs' => $list('faqs'), 'accreditations' => $list('accreditations'), 'reviews' => $sample ? [] : $list('reviews'),
            'testimonials' => array_values(array_filter($list('testimonials'), fn ($t) => $sample || ($t['real'] ?? false) === true)),
            'address' => $sample ? null : ($p['address'] ?? null), 'email' => $sample ? null : ($p['email'] ?? null)];
    }

    /** @return array<string, mixed> */
    private static function card(Listing $l): array
    {
        $sample = SampleBusinesses::isSample($l->handle); // 67: no contact details for a sample — they'd reach a real stranger
        $wa = $sample || $l->whatsapp === null ? null : preg_replace('/\D/', '', str_starts_with(trim($l->whatsapp), '0') ? '27'.substr(trim($l->whatsapp), 1) : $l->whatsapp);

        return ['handle' => $l->handle, 'name' => $l->name, 'summary' => $l->summary, 'trade' => $l->trade === null ? null : (IndustryPages::bySlug($l->trade)['name'] ?? null),
            'area' => implode(', ', array_filter([$l->suburb, $l->city])), 'photo' => $l->photo, 'website' => self::tagged($l->website),
            'book' => $l->bookable && $l->book_path !== null ? self::tagged(rtrim($l->website, '/').$l->book_path) : null, /* 70: the website's booking page */ 'whatsapp' => $wa === null || $wa === '' ? null : 'https://wa.me/'.$wa, 'phone' => $sample ? null : $l->phone, 'sample' => $sample,
            'rating' => $l->rating === null ? null : (float) $l->rating, 'reviews' => $l->reviews,
            'from' => collect($l->services ?? [])->where('price', '>', 0)->min('price'),
            'next' => $l->next_slot !== null && $l->next_slot->isFuture() ? $l->next_slot->toIso8601String() : null, // 35
            // 70: Shop Local
            'logo' => $l->logo, 'gallery' => $l->gallery ?? [], 'verified' => $l->verified, 'registered' => $l->registered,
            'google' => $l->google_rating === null && $l->google_url === null ? null : ['rating' => $l->google_rating === null ? null : (float) $l->google_rating,
                'count' => $l->google_reviews, 'url' => $l->google_url, 'verified' => $l->google_verified],
            'trust' => $l->trust_score, 'open' => self::openNow($l->hours),
            'pin' => $l->lat === null || $l->lng === null ? null : ['lat' => $l->lat, 'lng' => $l->lng], // 74: on the map
            /* 71: the website's own main button ("Book a free assessment", "Get a quote"), where there's no booking page */
            'cta' => is_array($c = $l->profile['cta'] ?? null) ? ['label' => (string) $c['label'], 'url' => self::tagged(rtrim($l->website, '/').(string) $c['path'])] : null];
    }

    /**
     * Open now, by the hours the website shows (South African time): "Open until 17:00", "Opens 08:00", or null.
     *
     * @param  list<array{opens: string, closes: string}>|null  $hours
     * @return array{open: bool, text: string}|null
     */
    public static function openNow(?array $hours): ?array
    {
        return Directory::openAt($hours); // 74: moved, for the open-now filter
    }
}
