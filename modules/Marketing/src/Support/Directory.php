<?php

declare(strict_types=1);

namespace Wurk\Marketing\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Wurk\Marketing\Models\Listing;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\BusinessBadge;
use Wurk\Platform\Contracts\BusinessFacts;
use Wurk\Platform\Contracts\NextOpening;
use Wurk\Platform\Contracts\PublicReviews;
use Wurk\Tenancy\Contracts\CurrentTenant;
use Wurk\Tenancy\Contracts\CustomDomains;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * The WURK Directory (Sprint 34): every live business with a published website, free, in one search. Listings repeat
 * only what the business's website already publishes (name, services and prices, contact, its own reviews) and the
 * owner can leave at any time. Ranking is the same for everyone: what matches, then reviews and how complete the
 * listing is — never who pays.
 */
final readonly class Directory
{
    public const PER_PAGE = 20;

    /** Open now and nearest are worked out over at most this many matches (74). */
    public const SCAN = 3000;

    public function __construct(private TenantContext $context, private TenantDirectory $tenants, private Entitlements $entitlements) {}

    /** Brings one business's listing in step with its website (call inside or outside its context). */
    public function refresh(CurrentTenant $tenant): Listing
    {
        return $this->context->run($tenant, function () use ($tenant): Listing {
            $facts = app(BusinessFacts::class)->collect();
            $reviews = app()->bound(PublicReviews::class) ? app(PublicReviews::class)->summary(6) : ['count' => 0, 'average' => null, 'reviews' => []];
            $google = app()->bound(PublicReviews::class) ? app(PublicReviews::class)->google() : ['rating' => null, 'count' => 0, 'url' => null, 'verified' => false];
            $badge = app()->bound(BusinessBadge::class) ? app(BusinessBadge::class)->for($tenant->tenantId()) : ['verified' => false, 'registered' => false];
            $category = app(BusinessFacts::class)->category();
            $trade = collect(IndustryPages::all())->firstWhere('key', $category)['slug'] ?? null;
            $host = $tenant->handle().'.'.config('wurk.domains.root');
            foreach (app(CustomDomains::class)->list() as $d) {
                if ($d['primary'] && $d['status'] === 'active') {
                    $host = $d['host'];
                }
            }
            $listing = Listing::query()->firstOrNew(['tenant_id' => $tenant->tenantId()], ['listed' => true, 'owner_set' => false]); // listed unless the owner says no
            [$suburb, $city] = self::area($facts['contact']['address']);
            $services = array_values(array_map(fn ($s) => ['name' => mb_substr($s['name'], 0, 120), 'price' => $s['price'], 'from' => $s['from']], array_slice($facts['services'], 0, 30)));
            $listing->fill([
                'handle' => $tenant->handle(), 'name' => mb_substr($facts['name'] ?: $tenant->displayName(), 0, 190), 'trade' => $trade,
                'summary' => $facts['description'] === '' ? null : mb_substr($facts['description'], 0, 300),
                'phone' => $facts['contact']['phone'] ?: null, 'whatsapp' => $facts['contact']['whatsapp'] ?: null,
                'website' => 'https://'.$host.'/', 'photo' => $facts['image'], 'services' => $services,
                'price_from' => ($min = collect($services)->where('price', '>', 0)->min('price')) === null ? null : (int) round((float) $min), // 74: for the price filter
                'rating' => $reviews['average'], 'reviews' => (int) $reviews['count'],
                'bookable' => $bookable = $this->entitlements->entitled($tenant->tenantId(), 'bookings'),
                'next_slot' => $bookable && app()->bound(NextOpening::class) ? app(NextOpening::class)->next() : null,
                ...($listing->owner_set ? [] : ['suburb' => $suburb, 'city' => $city]),
                // 70: Shop Local
                'logo' => $facts['logo'] ?? null, 'gallery' => array_values($facts['gallery'] ?? []), 'hours' => $facts['hours'],
                'book_path' => $bookable ? ($facts['book_path'] ?? null) : null,
                'google_rating' => $google['rating'], 'google_reviews' => $google['count'], 'google_url' => $google['url'], 'google_verified' => $google['verified'],
                'verified' => $badge['verified'], 'registered' => $badge['registered'],
                // 71: the profile page — what the website says about the business, and its latest reviews on WURK
                'profile' => [...(array) ($facts['profile'] ?? []), 'address' => $facts['contact']['address'] ?: null, 'email' => $facts['contact']['email'] ?: null,
                    'reviews' => array_values(array_map(fn (array $r) => ['name' => mb_substr((string) $r['name'], 0, 80), 'rating' => (int) $r['rating'],
                        'comment' => $r['comment'] === null ? null : mb_substr((string) $r['comment'], 0, 600), 'reply' => $r['reply'] === null ? null : mb_substr((string) $r['reply'], 0, 600),
                        'date' => (string) $r['date']], array_slice((array) ($reviews['reviews'] ?? []), 0, 6)))],
            ]);
            $trust = TrustScore::compute(['verified' => $badge['verified'], 'registered' => $badge['registered'],
                'google_connected' => $google['url'] !== null || $google['count'] > 0, 'google_verified' => $google['verified'],
                'rating' => $reviews['average'], 'reviews' => (int) $reviews['count'], 'google_rating' => $google['rating'], 'google_reviews' => $google['count'],
                'logo' => ($facts['logo'] ?? null) !== null, 'photo' => $facts['image'] !== null, 'hours' => $facts['hours'] !== null && $facts['hours'] !== [],
                'prices' => collect($services)->where('price', '>', 0)->isNotEmpty()]);
            $listing->trust_score = $trust['score'];
            $listing->trust = $trust['parts'];
            $listing->search = mb_strtolower(implode(' ', array_filter([$listing->name, $listing->summary, $listing->suburb, $listing->city,
                IndustryPages::bySlug((string) $trade)['name'] ?? null, ...array_column($services, 'name')])));
            $listing->visible = $listing->listed && $tenant->isActive() && ! $tenant->isDemo() && $facts['pages'] !== [];
            $listing->refreshed_at = now();
            $listing->save();

            return $listing;
        });
    }

    /** Nightly: every business's listing; businesses that closed or were removed drop out. Returns how many are visible. */
    public function refreshAll(): int
    {
        $ids = DB::table('tenants')->pluck('id')->map(fn ($id) => (string) $id)->all();
        $live = [];
        foreach (array_chunk($ids, 500) as $chunk) {
            foreach ($this->tenants->activeAmong($chunk) as $tenant) {
                try {
                    $live[] = $tenant->tenantId();
                    $this->refresh($tenant);
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }
        Listing::query()->whereNotIn('tenant_id', $live)->update(['visible' => false]);

        return Listing::query()->where('visible', true)->count();
    }

    /**
     * Shop Local's search: words, an industry and a town (34), most trusted first (70), and Sprint 74's filters — open
     * now, verified, rated 4+, a highest "from" price, saved businesses — or nearest first ("near me": only businesses
     * that have placed themselves on the map, within about 100 km, with how far each is).
     *
     * @param  array{open?: bool, verified?: bool, rated?: bool, max?: int|null, saved?: list<string>|null, near?: array{0: float, 1: float}|null}  $filters  max in cents
     * @return array{total: int, results: Collection<int, Listing>, km: array<string, float>}
     */
    public function search(string $q, ?string $trade, ?string $city, int $page = 1, array $filters = []): array
    {
        $query = Listing::query()->where('visible', true);
        $words = array_slice(array_filter(preg_split('/\s+/', mb_strtolower(trim($q))) ?: [], fn ($w) => mb_strlen($w) >= 2), 0, 6);
        foreach ($words as $w) {
            $query->where('search', 'like', '%'.addcslashes($w, '%_\\').'%');
        }
        if ($trade !== null && $trade !== '') {
            $query->where('trade', $trade);
        }
        if ($city !== null && trim($city) !== '') {
            $c = '%'.addcslashes(mb_strtolower(trim($city)), '%_\\').'%';
            $query->where(fn ($w) => $w->whereRaw('lower(city) like ?', [$c])->orWhereRaw('lower(suburb) like ?', [$c]));
        }
        if ($filters['verified'] ?? false) {
            $query->where('verified', true);
        }
        if ($filters['rated'] ?? false) {
            $query->where(fn ($w) => $w->where('rating', '>=', 4)->orWhere('google_rating', '>=', 4));
        }
        if (($max = $filters['max'] ?? null) !== null && $max > 0) {
            $query->whereNotNull('price_from')->where('price_from', '<=', $max);
        }
        if (($saved = $filters['saved'] ?? null) !== null) {
            $query->whereIn('handle', array_slice($saved, 0, 100));
        }
        $near = $filters['near'] ?? null;
        if ($near !== null) {
            [$lat, $lng] = $near;
            $dLng = 1.0 / max(0.2, cos(deg2rad($lat))); // about 100 km either way
            $query->whereNotNull('lat')->whereBetween('lat', [$lat - 0.9, $lat + 0.9])->whereBetween('lng', [$lng - 0.9 * $dLng, $lng + 0.9 * $dLng]);
        }
        $open = (bool) ($filters['open'] ?? false);
        $ordered = fn ($b) => $b->orderByDesc('trust_score')->orderByRaw('rating is null')->orderByDesc('rating')->orderByRaw('summary is null')->orderBy('name');
        $page = max(1, $page);

        // Open now and nearest are worked out per business, over at most a few thousand matches; the rest in the database.
        if ($open || $near !== null) {
            $all = $ordered($query)->limit(self::SCAN)->get();
            if ($open) {
                $all = $all->filter(fn (Listing $l) => (self::openAt($l->hours)['open'] ?? false) === true);
            }
            $km = [];
            if ($near !== null) {
                foreach ($all as $l) {
                    $km[$l->handle] = round(self::km($near[0], $near[1], (float) $l->lat, (float) $l->lng), 1);
                }
                $all = $all->filter(fn (Listing $l) => $km[$l->handle] <= 100)->sortBy(fn (Listing $l) => $km[$l->handle]);
            }
            $all = $all->values();

            return ['total' => $all->count(), 'results' => $all->forPage($page, self::PER_PAGE)->values(), 'km' => array_intersect_key($km, $all->keyBy('handle')->all())];
        }
        $total = (clone $query)->count();

        return ['total' => $total, 'results' => $ordered($query)->forPage($page, self::PER_PAGE)->get(), 'km' => []];
    }

    /** Distance in km between two points (haversine). */
    public static function km(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 6371.0 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * Whether a business is open now, from its confirmed opening hours (Monday first), in South African time.
     *
     * @param  list<array{opens: string, closes: string}>|null  $hours
     * @return array{open: bool, text: string}|null
     */
    public static function openAt(?array $hours): ?array
    {
        if ($hours === null || count($hours) < 7) {
            return null;
        }
        $now = now('Africa/Johannesburg');
        $today = $hours[$now->dayOfWeekIso - 1];
        $time = $now->format('H:i');
        if ($today['opens'] !== '' && $today['closes'] !== '' && $time >= $today['opens'] && $time < $today['closes']) {
            return ['open' => true, 'text' => 'Open until '.$today['closes']];
        }
        if ($today['opens'] !== '' && $time < $today['opens']) {
            return ['open' => false, 'text' => 'Opens '.$today['opens']];
        }
        for ($d = 1; $d <= 7; $d++) {
            $day = $now->copy()->addDays($d);
            $h = $hours[$day->dayOfWeekIso - 1];
            if ($h['opens'] !== '') {
                return ['open' => false, 'text' => 'Opens '.($d === 1 ? 'tomorrow' : $day->format('l')).' '.$h['opens']];
            }
        }

        return null;
    }

    /**
     * Towns with listings, for browsing and the sitemap.
     *
     * @return list<array{city: string, trade: string|null, n: int}>
     */
    public function places(): array
    {
        return array_values(Listing::query()->where('visible', true)->whereNotNull('city')->groupBy('city', 'trade')
            ->selectRaw('city, trade, count(*) as n')->orderByDesc('n')->limit(2000)->get()
            ->map(fn ($r) => ['city' => (string) $r->getAttribute('city'), 'trade' => is_string($t = $r->getAttribute('trade')) ? $t : null, 'n' => (int) $r->getAttribute('n')])->all());
    }

    /**
     * "12 Long Street, Gardens, Cape Town" → ["Gardens", "Cape Town"]; a postal code or province at the end is skipped.
     *
     * @return array{0: string|null, 1: string|null}
     */
    public static function area(string $address): array
    {
        $parts = array_values(array_filter(array_map('trim', explode(',', $address)), fn ($p) => $p !== '' && preg_match('/^\d{4}$/', $p) !== 1
            && ! in_array(mb_strtolower($p), ['south africa', 'gauteng', 'western cape', 'eastern cape', 'northern cape', 'kwazulu-natal', 'kzn', 'free state', 'limpopo', 'mpumalanga', 'north west'], true)));
        $parts = array_map(fn ($p) => trim((string) preg_replace('/\s+\d{4}$/', '', $p)), $parts);
        $city = count($parts) >= 2 ? end($parts) : null;
        $suburb = count($parts) >= 3 ? $parts[count($parts) - 2]
            : (count($parts) === 2 && preg_match('/\d/', $parts[0]) !== 1 ? $parts[0] : null); // "Soweto, Johannesburg"; not "12 Long Street, Cape Town"

        return [$suburb !== null ? mb_substr($suburb, 0, 80) : null, $city !== null ? mb_substr($city, 0, 80) : null];
    }
}
