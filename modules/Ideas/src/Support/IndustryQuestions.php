<?php

declare(strict_types=1);

namespace Wurk\Ideas\Support;

/**
 * Short questions per industry (Sprint 102), asked beside the open box. Structured answers tell HQ far more about
 * what a template needs than free text alone. Salons and barbers first; other industries are added here.
 */
final class IndustryQuestions
{
    private const SETS = [
        'salon' => [
            'deposits' => ['label' => 'Do you take a deposit to secure a booking?', 'options' => ['Always', 'For some services', 'No, but I would like to', 'No']],
            'products' => ['label' => 'Do you sell hair or beauty products?', 'options' => ['Yes, in the salon', 'Yes, in the salon and online', 'Not yet, but I would like to', 'No']],
            'walk_ins' => ['label' => 'How do clients come in?', 'options' => ['Bookings only', 'Mostly bookings', 'Mostly walk-ins', 'Walk-ins only']],
            'team' => ['label' => 'Do clients choose a stylist?', 'options' => ['Yes, each stylist does different services', 'Yes, any stylist does anything', 'No, it is just me']],
            'home_visits' => ['label' => 'Do you go to clients (home visits, weddings)?', 'options' => ['Often', 'Sometimes', 'No']],
        ],
    ];

    /** Which set an industry uses. */
    private const FOR = ['salon-beauty' => 'salon', 'barbershop' => 'salon', 'spa-wellness' => 'salon', 'beauty-supplies' => null];

    /** @return array<string, array{label: string, options: list<string>}> */
    public static function for(?string $category): array
    {
        $set = self::FOR[$category ?? ''] ?? null;

        return $set === null ? [] : self::SETS[$set];
    }

    /**
     * Only answers to this industry's questions, and only the offered options.
     *
     * @param  array<mixed>  $answers
     * @return array<string, string>
     */
    public static function clean(?string $category, array $answers): array
    {
        $clean = [];
        foreach (self::for($category) as $key => $q) {
            $a = $answers[$key] ?? null;
            if (is_string($a) && in_array($a, $q['options'], true)) {
                $clean[$key] = $a;
            }
        }

        return $clean;
    }

    /** "salon-beauty" → "Salon & beauty" for the few common ones; otherwise the key made readable. */
    public static function industryName(?string $category): string
    {
        return match ($category) {
            null, '' => 'Every industry',
            'salon-beauty' => 'Salon & beauty',
            'spa-wellness' => 'Spa & wellness',
            'trades-home' => 'Trades & home services',
            default => ucfirst(str_replace('-', ' ', $category)),
        };
    }
}
