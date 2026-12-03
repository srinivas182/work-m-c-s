<?php

declare(strict_types=1);

namespace Wurk\Website\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Wurk\Website\Support\TemplateBooking;
use Wurk\Website\Support\Templates;

/**
 * Booking in a template preview (Sprint 70). The preview runs the same booking steps a customer sees on a live site
 * (appointments, tables, classes), against this stand-in: the design's sample booking setup (TemplateBooking, HQ
 * edits it) and its example team, times within its sample opening hours, and the last step answers "this is a preview — no booking was made". Nothing
 * is stored, nobody is messaged.
 */
final class TemplatePreviewBookingController
{
    public const ZONE = 'Africa/Johannesburg';

    public const PREVIEW = 'This is a preview — no booking was made. On your live site it books straight into your calendar';

    public function __construct(private readonly Templates $templates) {}

    public function services(string $template): JsonResponse
    {
        return new JsonResponse(['timezone' => self::ZONE, 'branches' => [], 'health' => null, 'services' => $this->sampleServices($template)]);
    }

    public function times(Request $request, string $template): JsonResponse
    {
        $date = (string) $request->validate(['date' => ['required', 'date_format:Y-m-d']])['date'];

        return new JsonResponse(['date' => $date, 'times' => self::slots($date, $this->setup($template)['hours'])]);
    }

    public function book(Request $request, string $template): JsonResponse
    {
        $d = $request->validate(['service' => ['required', 'string', 'max:40'], 'starts_at' => ['required', 'date'], 'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40'], 'consent' => ['accepted']]);
        $service = collect($this->sampleServices($template))->firstWhere('id', $d['service']);

        return new JsonResponse(['booked' => true, 'preview' => true, 'service' => $service['name'] ?? 'Your booking',
            'when' => self::when((string) $d['starts_at']).'. '.self::PREVIEW], 201);
    }

    public function tableTimes(Request $request, string $template): JsonResponse
    {
        $date = (string) $request->validate(['date' => ['required', 'date_format:Y-m-d']])['date'];

        return new JsonResponse(['date' => $date, 'max_party' => 8, 'times' => self::slots($date, $this->setup($template)['hours'], 30)]);
    }

    public function reserve(Request $request, string $template): JsonResponse
    {
        $this->setup($template);
        $d = $request->validate(['starts_at' => ['required', 'date'], 'party' => ['required', 'integer', 'min:1', 'max:20'], 'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40'], 'consent' => ['accepted']]);

        return new JsonResponse(['booked' => true, 'preview' => true, 'service' => 'Table for '.$d['party'],
            'when' => self::when((string) $d['starts_at']).'. '.self::PREVIEW], 201);
    }

    public function classes(string $template): JsonResponse
    {
        $services = $this->sampleServices($template);
        $start = CarbonImmutable::now(self::ZONE)->addDay()->setTime(18, 0);
        $classes = [];
        foreach (array_slice($services, 0, 4) as $i => $s) {
            $at = $start->addDays($i * 2);
            $classes[] = ['id' => 'c'.($i + 1), 'title' => $s['name'], 'online' => false, 'when' => $at->format('l j F, H:i'), 'minutes' => $s['duration'],
                'price_cents' => $s['price_cents'], 'places_left' => 6 - $i, 'registration' => null];
        }

        return new JsonResponse(['classes' => $classes, 'health' => null]);
    }

    public function joinClass(Request $request, string $template, string $class): JsonResponse
    {
        $this->setup($template);
        $request->validate(['name' => ['required', 'string', 'max:120'], 'phone' => ['required', 'string', 'max:40'], 'consent' => ['accepted']]);

        return new JsonResponse(['booked' => true, 'preview' => true, 'service' => 'Your class', 'when' => self::PREVIEW], 201);
    }

    /**
     * The design's sample booking setup (published designs only).
     *
     * @return array{mode: string, services: list<array{name: string, minutes: int, price_cents: int, description: string|null}>, hours: list<array{opens: string, closes: string}>, edited: bool, team: list<string>}
     */
    private function setup(string $template): array
    {
        $published = $this->templates->published($template) ?? abort(404);
        $definition = (array) $published['definition'];
        $team = [];
        foreach ((array) ($definition['sample']['blocks'] ?? []) as $block) {
            if ($team === [] && isset($block['people']) && is_array($block['people'])) {
                $team = array_values(array_map(fn ($p) => (string) ($p['name'] ?? 'Team member'), array_slice($block['people'], 0, 4)));
            }
        }

        return [...TemplateBooking::for($published['template'], $definition), 'team' => $team];
    }

    /**
     * As the live booking steps expect them.
     *
     * @return list<array{id: string, name: string, description: string|null, duration: int, price_cents: int, location: string, at: list<mixed>, members: list<array{id: string, name: string, registration: null}>}>
     */
    private function sampleServices(string $template): array
    {
        $setup = $this->setup($template);
        $members = array_map(fn (string $name, int $i) => ['id' => 'm'.($i + 1), 'name' => $name, 'registration' => null], $setup['team'], array_keys($setup['team']));

        return array_values(array_map(fn (array $s, int $i) => ['id' => 's'.($i + 1), 'name' => $s['name'], 'description' => $s['description'], 'duration' => $s['minutes'],
            'price_cents' => $s['price_cents'], 'location' => 'here', 'at' => [], 'members' => $members], $setup['services'], array_keys($setup['services'])));
    }

    /** "40 min", "1 hr", "1 hr 30 min", "1½ hrs" → minutes (45 when it doesn't say). */
    public static function minutes(string $text): int
    {
        $text = preg_replace('/(\d*)½/u', '$1.5', $text) ?? $text; // "1½ hrs" → "1.5 hrs"
        $h = preg_match('/(\d*[.,]?\d+)\s*(?:h|hr|hrs|hour|hours)\b/i', $text, $m) ? (float) str_replace(',', '.', $m[1]) : 0.0;
        $min = preg_match('/(\d+)\s*(?:m|min|mins|minutes)\b/i', $text, $m2) ? (int) $m2[1] : 0;
        $total = (int) round($h * 60) + $min;

        return $total > 0 ? min($total, 480) : 45;
    }

    /**
     * A sample day within the design's opening hours: none on a closed day or in the past, and a few taken.
     *
     * @param  list<array{opens: string, closes: string}>  $hours  Monday to Sunday
     * @return list<array{starts_at: string, label: string}>
     */
    public static function slots(string $date, array $hours, int $every = 60): array
    {
        $day = CarbonImmutable::createFromFormat('Y-m-d', $date, self::ZONE);
        $open = $day === null ? null : TemplateBooking::dayHours(['hours' => $hours], $day->dayOfWeekIso - 1);
        if ($day === null || $open === null) {
            return [];
        }
        [$from, $to] = $open;
        $out = [];
        $now = CarbonImmutable::now(self::ZONE);
        for ($t = $day->setTime($from, 0); $t->lt($day->setTime($to, 0)); $t = $t->addMinutes($every)) {
            if ($t->isAfter($now) && ($t->hour * 7 + $t->minute) % 3 !== 1) {
                $out[] = ['starts_at' => $t->utc()->toIso8601String(), 'label' => $t->format('H:i')];
            }
        }

        return $out;
    }

    private static function when(string $startsAt): string
    {
        return CarbonImmutable::parse($startsAt)->setTimezone(self::ZONE)->format('l j F, H:i');
    }
}
