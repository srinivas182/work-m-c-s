<?php

declare(strict_types=1);

namespace Wurk\Website\Support;

use Wurk\Website\Http\Controllers\TemplatePreviewBookingController;
use Wurk\Website\Models\SiteTemplate;

/**
 * A design's sample booking setup (Sprint 70): what is booked (appointments, tables or classes), the services with
 * their length and price, and the opening hours Monday to Sunday. HQ edits it in Admin → Templates; until then it's
 * read from the design's own example price list. The preview books against it; a business that signs up with the
 * design starts with it (and changes it in Booking settings).
 */
final class TemplateBooking
{
    public const MODES = ['appointments', 'tables', 'classes'];

    /**
     * @param  array<string, mixed>|null  $definition  the published design (for the default)
     * @return array{mode: string, services: list<array{name: string, minutes: int, price_cents: int, description: string|null}>, hours: list<array{opens: string, closes: string}>, edited: bool, generic: bool}
     */
    public static function for(SiteTemplate $template, ?array $definition): array
    {
        $saved = $template->booking;
        if (is_array($saved) && isset($saved['services'], $saved['hours'], $saved['mode'])) {
            return [...self::clean($saved), 'edited' => true, 'generic' => false];
        }

        return [...self::fromDesign($definition ?? []), 'edited' => false];
    }

    /**
     * @param  array<string, mixed>  $definition
     * @return array{mode: string, services: list<array{name: string, minutes: int, price_cents: int, description: string|null}>, hours: list<array{opens: string, closes: string}>, generic: bool}
     */
    public static function fromDesign(array $definition): array
    {
        $mode = 'appointments';
        array_walk_recursive($definition, function ($v, $k) use (&$mode): void {
            if ($k === 'mode' && in_array($v, self::MODES, true) && $v !== 'appointments') {
                $mode = $v;
            }
        });
        $items = [];
        foreach ((array) ($definition['sample']['blocks'] ?? []) as $block) {
            if ($items === [] && isset($block['items'][0]['price'], $block['items'][0]['name']) && is_array($block['items'])) {
                $items = array_slice($block['items'], 0, 12);
            }
        }
        $generic = $items === [];
        if ($generic) {
            $items = [['name' => 'Consultation', 'duration' => '30 min', 'price' => 0], ['name' => 'Standard appointment', 'duration' => '1 hr', 'price' => 45000],
                ['name' => 'Follow-up', 'duration' => '30 min', 'price' => 25000]];
        }
        $services = array_values(array_map(fn (array $i) => ['name' => mb_substr((string) $i['name'], 0, 120),
            'minutes' => TemplatePreviewBookingController::minutes((string) ($i['duration'] ?? '')), 'price_cents' => max(0, (int) ($i['price'] ?? 0)),
            'description' => isset($i['description']) && $i['description'] !== '' ? mb_substr((string) $i['description'], 0, 300) : null], $items));
        $weekday = $mode === 'tables' ? ['opens' => '12:00', 'closes' => '22:00'] : ['opens' => '08:00', 'closes' => '17:00'];
        $saturday = $mode === 'tables' ? ['opens' => '12:00', 'closes' => '23:00'] : ['opens' => '08:00', 'closes' => '13:00'];
        $sunday = $mode === 'tables' ? ['opens' => '12:00', 'closes' => '16:00'] : ['opens' => '', 'closes' => ''];

        return ['mode' => $mode, 'services' => $services, 'hours' => [$weekday, $weekday, $weekday, $weekday, $weekday, $saturday, $sunday], 'generic' => $generic];
    }

    /**
     * @param  array<string, mixed>  $setup
     * @return array{mode: string, services: list<array{name: string, minutes: int, price_cents: int, description: string|null}>, hours: list<array{opens: string, closes: string}>}
     */
    public static function clean(array $setup): array
    {
        $hours = array_values(array_slice((array) $setup['hours'], 0, 7));
        $hours = array_pad(array_map(fn ($h) => ['opens' => (string) ($h['opens'] ?? ''), 'closes' => (string) ($h['closes'] ?? '')], $hours), 7, ['opens' => '', 'closes' => '']);

        return ['mode' => in_array($setup['mode'], self::MODES, true) ? (string) $setup['mode'] : 'appointments',
            'services' => array_values(array_map(fn ($s) => ['name' => (string) $s['name'], 'minutes' => (int) $s['minutes'], 'price_cents' => (int) $s['price_cents'],
                'description' => isset($s['description']) && $s['description'] !== '' ? (string) $s['description'] : null], array_slice((array) $setup['services'], 0, 30))),
            'hours' => $hours];
    }

    /**
     * The day's sample opening hours (0 = Monday), for the preview's times: [from, to] in whole hours, or null when closed.
     *
     * @param  array{hours: list<array{opens: string, closes: string}>}  $setup
     * @return array{0: int, 1: int}|null
     */
    public static function dayHours(array $setup, int $weekday): ?array
    {
        $h = $setup['hours'][$weekday] ?? null;
        if ($h === null || $h['opens'] === '' || $h['closes'] === '') {
            return null;
        }

        return [(int) substr($h['opens'], 0, 2), (int) substr($h['closes'], 0, 2)];
    }
}
