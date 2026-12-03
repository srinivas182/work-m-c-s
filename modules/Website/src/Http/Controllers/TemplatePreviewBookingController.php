<?php

declare(strict_types=1);

namespace Wurk\Website\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Wurk\Website\Support\Templates;

/**
 * Booking in a template preview (Sprint 70). The preview runs the same booking steps a customer sees on a live site
 * (appointments, tables, classes), against this stand-in: the services and team come from the template's example
 * business, the times are a sample week, and the last step answers "this is a preview — no booking was made". Nothing
 * is stored, nobody is messaged.
 */
final class TemplatePreviewBookingController
{
    public const ZONE = 'Africa/Johannesburg';

    public const PREVIEW = 'This is a preview — no booking was made. On your live site it books straight into your calendar';

    public function __construct(private readonly Templates $templates) {}

    public function services(string $template): JsonResponse
    {
        return new JsonResponse(['timezone' => self::ZONE, 'branches' => [], 'health' => null, 'services' => $this->sampleServices($this->sample($template))]);
    }

    public function times(Request $request, string $template): JsonResponse
    {
        $this->sample($template);
        $date = (string) $request->validate(['date' => ['required', 'date_format:Y-m-d']])['date'];

        return new JsonResponse(['date' => $date, 'times' => self::slots($date)]);
    }

    public function book(Request $request, string $template): JsonResponse
    {
        $sample = $this->sample($template);
        $d = $request->validate(['service' => ['required', 'string', 'max:40'], 'starts_at' => ['required', 'date'], 'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40'], 'consent' => ['accepted']]);
        $service = collect($this->sampleServices($sample))->firstWhere('id', $d['service']);

        return new JsonResponse(['booked' => true, 'preview' => true, 'service' => $service['name'] ?? 'Your booking',
            'when' => self::when((string) $d['starts_at']).'. '.self::PREVIEW], 201);
    }

    public function tableTimes(Request $request, string $template): JsonResponse
    {
        $this->sample($template);
        $date = (string) $request->validate(['date' => ['required', 'date_format:Y-m-d']])['date'];

        return new JsonResponse(['date' => $date, 'max_party' => 8, 'times' => self::slots($date, 17, 21, 30)]);
    }

    public function reserve(Request $request, string $template): JsonResponse
    {
        $this->sample($template);
        $d = $request->validate(['starts_at' => ['required', 'date'], 'party' => ['required', 'integer', 'min:1', 'max:20'], 'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40'], 'consent' => ['accepted']]);

        return new JsonResponse(['booked' => true, 'preview' => true, 'service' => 'Table for '.$d['party'],
            'when' => self::when((string) $d['starts_at']).'. '.self::PREVIEW], 201);
    }

    public function classes(string $template): JsonResponse
    {
        $services = $this->sampleServices($this->sample($template));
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
        $this->sample($template);
        $request->validate(['name' => ['required', 'string', 'max:120'], 'phone' => ['required', 'string', 'max:40'], 'consent' => ['accepted']]);

        return new JsonResponse(['booked' => true, 'preview' => true, 'service' => 'Your class', 'when' => self::PREVIEW], 201);
    }

    /** @return array<string, mixed> the template's example business (published templates only) */
    private function sample(string $template): array
    {
        $published = $this->templates->published($template) ?? abort(404);

        return (array) ($published['definition']['sample'] ?? []);
    }

    /**
     * The example business's price list as bookable services (its first list with prices), else three general ones.
     *
     * @param  array<string, mixed>  $sample
     * @return list<array{id: string, name: string, description: string|null, duration: int, price_cents: int, location: string, at: list<mixed>, members: list<array{id: string, name: string, registration: null}>}>
     */
    private function sampleServices(array $sample): array
    {
        $items = [];
        $people = [];
        foreach ((array) ($sample['blocks'] ?? []) as $block) {
            if ($items === [] && isset($block['items']) && is_array($block['items']) && isset($block['items'][0]['price'], $block['items'][0]['name'])) {
                $items = array_slice($block['items'], 0, 8);
            }
            if ($people === [] && isset($block['people']) && is_array($block['people'])) {
                $people = array_slice($block['people'], 0, 4);
            }
        }
        if ($items === []) {
            $items = [['name' => 'Consultation', 'duration' => '30 min', 'price' => 0], ['name' => 'Standard appointment', 'duration' => '1 hr', 'price' => 45000],
                ['name' => 'Follow-up', 'duration' => '30 min', 'price' => 25000]];
        }
        $members = array_values(array_map(fn (array $p, int $i) => ['id' => 'm'.($i + 1), 'name' => (string) ($p['name'] ?? 'Team member'), 'registration' => null], $people, array_keys($people)));

        return array_values(array_map(fn (array $it, int $i) => ['id' => 's'.($i + 1), 'name' => mb_substr((string) $it['name'], 0, 80),
            'description' => isset($it['description']) ? (string) $it['description'] : null, 'duration' => self::minutes((string) ($it['duration'] ?? '')),
            'price_cents' => (int) ($it['price'] ?? 0), 'location' => 'here', 'at' => [], 'members' => $members], $items, array_keys($items)));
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

    /** @return list<array{starts_at: string, label: string}> a sample day: closed on Sundays, none in the past */
    public static function slots(string $date, int $from = 8, int $to = 18, int $every = 60): array
    {
        $day = CarbonImmutable::createFromFormat('Y-m-d', $date, self::ZONE);
        if ($day === null || $day->isSunday()) {
            return [];
        }
        $out = [];
        $now = CarbonImmutable::now(self::ZONE);
        for ($t = $day->setTime($from, 0); $t->hour < $to || ($t->hour === $to && $t->minute === 0); $t = $t->addMinutes($every)) {
            if ($t->isAfter($now) && ($t->hour * 7 + $t->minute) % 3 !== 1) { // a few taken, as on a real day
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
