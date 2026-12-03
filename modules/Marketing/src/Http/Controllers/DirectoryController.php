<?php

declare(strict_types=1);

namespace Wurk\Marketing\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Wurk\Marketing\Models\Listing;
use Wurk\Marketing\Support\Directories;
use Wurk\Marketing\Support\Directory;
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
        $found = $directory->search($q, $tradeSlug, $town, max(1, (int) $request->query('page', 1)));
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
            'results' => $found['results']->map(fn (Listing $l) => self::card($l))->all(),
            'trades' => array_map(fn (array $p) => ['slug' => $p['slug'], 'name' => $p['name']], IndustryPages::all()),
            'popular' => array_slice(array_values(array_filter($directory->places(), fn ($p) => $p['trade'] !== null)), 0, 24),
        ]);
    }

    public function listing(string $handle): Response|SymfonyResponse
    {
        abort_unless(app(Directories::class)->businessesOn(), 404); // 67: HQ's switch
        $l = Listing::query()->where('handle', $handle)->where('visible', true)->firstOrFail();
        $trade = $l->trade === null ? null : IndustryPages::bySlug($l->trade);
        $jsonLd = array_filter(['@context' => 'https://schema.org', '@type' => 'LocalBusiness', 'name' => $l->name, 'description' => $l->summary, 'url' => $l->website,
            'image' => $l->photo, 'telephone' => $l->phone ?? $l->whatsapp,
            'address' => $l->city === null ? null : ['@type' => 'PostalAddress', 'addressLocality' => $l->city, 'streetAddress' => $l->suburb, 'addressCountry' => 'ZA'],
            'aggregateRating' => $l->rating === null || $l->reviews === 0 ? null : ['@type' => 'AggregateRating', 'ratingValue' => (string) $l->rating, 'reviewCount' => $l->reviews],
        ]);

        $page = $this->page('Marketing::Listing', ['listing' => [...self::card($l), 'services' => $l->services ?? [],
            'tradeName' => $trade['name'] ?? null, 'tradeSlug' => $trade['slug'] ?? null]], jsonLd: SampleBusinesses::isSample($l->handle) ? [] : [$jsonLd]);

        // A sample business (67) is marked as one, never described to search engines and never indexed.
        if (! SampleBusinesses::isSample($l->handle)) {
            return $page;
        }
        $response = $page->toResponse(request());
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }

    /** @return array<string, mixed> */
    private static function card(Listing $l): array
    {
        $sample = SampleBusinesses::isSample($l->handle); // 67: no contact details for a sample — they'd reach a real stranger
        $wa = $sample || $l->whatsapp === null ? null : preg_replace('/\D/', '', str_starts_with(trim($l->whatsapp), '0') ? '27'.substr(trim($l->whatsapp), 1) : $l->whatsapp);

        return ['handle' => $l->handle, 'name' => $l->name, 'summary' => $l->summary, 'trade' => $l->trade === null ? null : (IndustryPages::bySlug($l->trade)['name'] ?? null),
            'area' => implode(', ', array_filter([$l->suburb, $l->city])), 'photo' => $l->photo, 'website' => $l->website,
            'book' => $l->bookable ? $l->website.'book' : null, 'whatsapp' => $wa === null || $wa === '' ? null : 'https://wa.me/'.$wa, 'phone' => $sample ? null : $l->phone, 'sample' => $sample,
            'rating' => $l->rating === null ? null : (float) $l->rating, 'reviews' => $l->reviews,
            'from' => collect($l->services ?? [])->where('price', '>', 0)->min('price'),
            'next' => $l->next_slot !== null && $l->next_slot->isFuture() ? $l->next_slot->toIso8601String() : null]; // 35
    }
}
