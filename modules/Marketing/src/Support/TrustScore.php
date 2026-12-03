<?php

declare(strict_types=1);

namespace Wurk\Marketing\Support;

/**
 * The WURK Trust Score (Sprint 70), out of 100, that orders Shop Local and that owners see with how to raise it.
 * Every part is something a customer would want to know and the owner can do something about:
 *
 * - Verified by WURK — ID checked against a selfie, phone confirmed                        30
 * - Registered company — matched with the registry                                         10
 * - Google Business Profile connected, and verified by Google                              15 (8 connected, +7 verified)
 * - Rating — the better of WURK's and Google's averages, trusted more with more reviews    25
 * - How many reviews — WURK and Google together, 50 or more for all of it                  10
 * - Complete listing — logo, photo, opening hours, prices                                  10
 *
 * Ratings are weighted towards 3.5 stars until there are enough reviews, so two 5-star reviews don't beat two hundred
 * 4.8-star ones.
 */
final class TrustScore
{
    /**
     * @param  array{verified: bool, registered: bool, google_connected: bool, google_verified: bool, rating: float|null, reviews: int,
     *   google_rating: float|null, google_reviews: int, logo: bool, photo: bool, hours: bool, prices: bool}  $f
     * @return array{score: int, parts: list<array{key: string, label: string, points: int, max: int, tip: string}>}
     */
    public static function compute(array $f): array
    {
        $count = $f['reviews'] + $f['google_reviews'];
        $avg = self::combined($f['rating'], $f['reviews'], $f['google_rating'], $f['google_reviews']);
        // A Bayesian average: 10 imaginary 3.5-star reviews, so a few reviews count for less than many.
        $weighted = $avg === null ? null : ($avg * $count + 3.5 * 10) / ($count + 10);
        $ratingPoints = $weighted === null ? 0 : (int) round(max(0.0, min(1.0, ($weighted - 3.0) / 2.0)) * 25);
        $countPoints = (int) min(10, round(10 * log(1 + $count) / log(51)));
        $complete = (int) $f['logo'] + (int) $f['photo'] + (int) $f['hours'] + (int) $f['prices'];

        $parts = [
            ['key' => 'verified', 'label' => 'Verified by WURK', 'points' => $f['verified'] ? 30 : 0, 'max' => 30,
                'tip' => 'Verify your identity in Account → Verified business: a photo of your ID and a selfie.'],
            ['key' => 'registered', 'label' => 'Registered company', 'points' => $f['registered'] ? 10 : 0, 'max' => 10,
                'tip' => 'Add your company registration number in Account → Verified business.'],
            ['key' => 'google', 'label' => 'Google Business Profile', 'points' => ($f['google_connected'] ? 8 : 0) + ($f['google_verified'] ? 7 : 0), 'max' => 15,
                'tip' => $f['google_connected'] ? 'Finish Google’s verification of your Business Profile.' : 'Connect your Google Business Profile in Marketing → Google.'],
            ['key' => 'rating', 'label' => 'Customer rating', 'points' => $ratingPoints, 'max' => 25,
                'tip' => 'Ask happy customers for a review after each visit — WURK can ask for you automatically.'],
            ['key' => 'reviews', 'label' => 'Number of reviews', 'points' => $countPoints, 'max' => 10,
                'tip' => 'Every review counts, on WURK and on Google.'],
            ['key' => 'complete', 'label' => 'Complete listing', 'points' => (int) round($complete * 2.5), 'max' => 10,
                'tip' => 'Add your logo, a photo, your opening hours and your prices to your website.'],
        ];

        return ['score' => min(100, array_sum(array_column($parts, 'points'))), 'parts' => $parts];
    }

    /** The two ratings together, each by how many reviews it has. */
    public static function combined(?float $wurk, int $wurkCount, ?float $google, int $googleCount): ?float
    {
        $n = ($wurk === null ? 0 : $wurkCount) + ($google === null ? 0 : $googleCount);
        if ($n === 0) {
            return null;
        }

        return (($wurk ?? 0.0) * ($wurk === null ? 0 : $wurkCount) + ($google ?? 0.0) * ($google === null ? 0 : $googleCount)) / $n;
    }
}
