<?php

declare(strict_types=1);

namespace Wurk\Marketing\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Wurk\Marketing\Models\Influencer;
use Wurk\Marketing\Support\Directories;
use Wurk\Marketing\Support\InfluencerProfile;
use Wurk\Marketing\Support\RendersMarketingPages;

/**
 * wurkafrica.com/influencers (Sprint 69): local creators that HQ has approved, while HQ has the directory switched on.
 * Never their phone, email or bank details: businesses reach them through their WURK back office.
 */
final class InfluencersController
{
    use RendersMarketingPages;

    public const PER_PAGE = 24;

    public function index(Request $request): Response|SymfonyResponse
    {
        abort_unless(app(Directories::class)->influencersOn(), 404);
        $city = mb_substr(trim((string) $request->query('city', '')), 0, 80);
        $niche = in_array($request->query('niche'), Influencer::NICHES, true) ? (string) $request->query('niche') : null;
        $platform = in_array($request->query('platform'), Influencer::PLATFORMS, true) ? (string) $request->query('platform') : null;
        $all = self::live()->get()
            ->filter(fn (Influencer $i) => $city === '' || mb_stripos((string) $i->city, $city) !== false || mb_stripos((string) $i->suburb, $city) !== false)
            ->filter(fn (Influencer $i) => $niche === null || in_array($niche, $i->niches ?? [], true))
            ->filter(fn (Influencer $i) => $platform === null || in_array($platform, array_column($i->platforms ?? [], 'platform'), true))
            ->sortBy(fn (Influencer $i) => [$i->sample ? 1 : 0, -$i->followers()])->values();
        $page = max(1, (int) $request->query('page', 1));

        return $this->page('Marketing::Influencers', [
            'city' => $city, 'niche' => $niche, 'platform' => $platform, 'total' => $all->count(), 'page' => $page, 'perPage' => self::PER_PAGE,
            'influencers' => $all->slice(($page - 1) * self::PER_PAGE, self::PER_PAGE)->map(fn (Influencer $i) => InfluencerProfile::forPublic($i))->values()->all(),
            'niches' => Influencer::NICHES, 'platforms' => Influencer::PLATFORMS,
            'cities' => self::live()->whereNotNull('city')->distinct()->orderBy('city')->pluck('city')->all(),
            'appUrl' => 'https://'.config('wurk.domains.app'),
        ]);
    }

    public function show(string $slug): Response|SymfonyResponse
    {
        abort_unless(app(Directories::class)->influencersOn(), 404);
        $i = self::live()->where('slug', $slug)->firstOrFail();
        $page = $this->page('Marketing::Influencer', ['influencer' => InfluencerProfile::forPublic($i), 'appUrl' => 'https://'.config('wurk.domains.app')]);
        if (! $i->sample) {
            return $page;
        }
        $response = $page->toResponse(request()); // a sample is never indexed
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }

    /** @return \Illuminate\Database\Eloquent\Builder<Influencer> */
    private static function live(): \Illuminate\Database\Eloquent\Builder
    {
        return Influencer::query()->where('status', 'live');
    }
}
