<?php

declare(strict_types=1);

namespace Wurk\Marketing\Support;

use Wurk\Marketing\Models\Listing;

/**
 * Sprint 72: how complete a business's Shop Local profile is, out of 100%, and what to add next. Every part is
 * something a customer looks for on the profile, filled in on the business's own website (one place to edit):
 *
 * cover photo of their own 10 · logo 10 · introduction 6 · highlights 6 · their story 10 · prices 12 ·
 * photos of their own (6 for all of it) 10 · team 6 · questions 8 · opening hours 8 · phone or WhatsApp 6 ·
 * place on the map 4 (74) · accreditations 4.
 *
 * Separate from the Trust Score, which says what customers can rely on (verified, registered, Google, reviews); a
 * complete profile also earns the Trust Score's "complete listing" points.
 */
final class ProfileStrength
{
    /** The parts an owner can add as a section of their website. */
    public const SECTIONS = ['about', 'prices', 'photos', 'team', 'faqs', 'hours', 'contact', 'accreditations'];

    /**
     * @return array{percent: int, parts: list<array{key: string, label: string, points: int, max: int, done: bool, tip: string}>}
     */
    public static function of(Listing $l): array
    {
        $p = (array) ($l->profile ?? []);
        $n = fn (string $k): int => count((array) ($p[$k] ?? []));
        $priced = collect($l->services ?? [])->where('price', '>', 0)->count();
        $own = (int) ($p['own_photos'] ?? 0);
        $parts = [
            ['cover', 'Cover photo of your own', ! empty($p['own_cover']) ? 10 : 0, 10, 'The first photo on your home page is your cover. Use a bright photo of your business, your team or your best work.'],
            ['logo', 'Logo', $l->logo !== null ? 10 : 0, 10, 'Add your logo in Website → Colours & logo.'],
            ['intro', 'Introduction', $l->summary !== null && mb_strlen($l->summary) >= 40 ? 6 : 0, 6, 'One or two sentences on your home page’s main banner: what you do, where, and for whom.'],
            ['highlights', 'Highlights', $n('highlights') >= 2 ? 6 : 0, 6, 'Two to four short facts under your main banner, like “Walk-ins welcome” or “10 years’ experience”.'],
            ['about', 'Your story', $n('about') > 0 ? 10 : 0, 10, 'A section with a photo about you: how you started and what makes you different.'],
            ['prices', 'Prices', $priced >= 3 ? 12 : ($priced > 0 ? 6 : 0), 12, 'List at least three services with prices. Customers choose businesses that show them.'],
            ['photos', 'Photos of your own', (int) round(10 * min($own, 6) / 6), 10, 'Six or more photos of your own: your place, your team, your work. Replace the design’s demo photos.'],
            ['team', 'Team', $n('team') > 0 ? 6 : 0, 6, 'Show the people customers will meet, with a photo and what they do.'],
            ['faqs', 'Questions answered', $n('faqs') >= 3 ? 8 : ($n('faqs') > 0 ? 4 : 0), 8, 'Answer three or more questions customers ask you: parking, payment, how long it takes.'],
            ['hours', 'Opening hours', $l->hours !== null && $l->hours !== [] ? 8 : 0, 8, 'Check your opening hours and confirm them, so Shop Local can show “Open now”.'],
            ['contact', 'Phone or WhatsApp', $l->phone !== null || $l->whatsapp !== null ? 6 : 0, 6, 'Add a phone or WhatsApp number so customers can reach you in one tap.'],
            ['map', 'Your place on the map', $l->lat !== null ? 4 : 0, 4, 'Put a pin where you are, so customers nearby find you with “near me”.'],
            ['accreditations', 'Accreditations', $n('accreditations') > 0 ? 4 : 0, 4, 'Bodies you’re registered with or awards you’ve won.'],
        ];
        $out = array_values(array_map(fn (array $x) => ['key' => $x[0], 'label' => $x[1], 'points' => $x[2], 'max' => $x[3], 'done' => $x[2] >= $x[3], 'tip' => $x[4]], $parts));

        return ['percent' => min(100, array_sum(array_column($out, 'points'))), 'parts' => $out];
    }
}
