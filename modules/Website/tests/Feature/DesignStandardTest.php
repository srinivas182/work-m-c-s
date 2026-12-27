<?php

declare(strict_types=1);

use Illuminate\Validation\ValidationException;
use Tests\Support\InteractsWithShards;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Models\Page;
use Wurk\Website\Support\LegalPages;
use Wurk\Website\Support\SiteBuilder;
use Wurk\Website\Support\TemplateDefinition;

/*
 * Sprint 41: the design standard. A design should make an owner in that trade think "this is what I do": many real
 * pages, enough words to rank and to answer customers' questions, a photo picked for every photo place, and a believable
 * example business in previews that never reaches an owner's live site.
 */

uses(InteractsWithShards::class);

/** Designs rebuilt to the standard so far (beauty & wellness first; each trade group joins as it is done). */
const UPGRADED_DESIGNS = [
    'salon-hair-braids', 'salon-luxury', 'salon-nails-lashes-barbers',
    'barbershop-classic', 'barbershop-studio', 'barbershop-mobile',
    'spa-day-spa', 'spa-mobile-massage', 'spa-wellness-practitioner',
    'beauty-supply-store', 'beauty-skincare-brand', 'beauty-salon-wholesale',
    'fitness-gym-studio', 'fitness-personal-trainer', 'fitness-yoga-dance',
    'health-dental', 'health-doctor', 'health-physio',
    'stay-safari-lodge', 'stay-boutique-guesthouse', 'stay-coastal', 'hospitality-restaurant', 'hospitality-cafe-bakery', 'hospitality-takeaway',
    'catering-events', 'catering-corporate', 'catering-home-kitchen',
    'tailor-made-to-measure', 'fashion-label', 'alterations-repairs',
    'retail-boutique', 'retail-general-store', 'retail-gifts-homeware',
    'spaza-corner-shop', 'grocery-fresh-market', 'grocery-wholesale',
    'trades-builder-renovations', 'trades-home-services', 'trades-solar-electrical',
    'professional-advisory', 'professional-agency', 'professional-consultant',
    'law-firm', 'accounting-practice', 'business-services',
    'mechanics-workshop', 'mechanics-panel-auto-electrical', 'mechanics-tyres-fitment',
    'carwash-drive-in', 'carwash-detailing', 'carwash-mobile',
    'cleaning-home', 'cleaning-commercial', 'cleaning-specialist',
    'estate-agency', 'property-development', 'rentals-management',
    'education-tutor', 'education-early-learning', 'education-driving-school',
    'school-primary', 'school-high', 'skills-academy',
    'church-community', 'ngo-impact', 'ministry-outreach',
    'events-photographer', 'events-venue-planner', 'events-dj-sound',
    'funeral-home', 'funeral-cover-society', 'memorials-tombstones',
    'security-armed-response', 'security-guarding', 'security-installations',
    'transport-shuttles-tours', 'transport-couriers-removals', 'transport-freight',
    'farm-produce', 'agri-supplies', 'agri-cooperative',
];

/** Words a customer reads: every string prop except links, image paths and layout settings. */
function designWords(mixed $value, string $key = ''): int
{
    if (is_string($value)) {
        return in_array($key, ['type', 'id', 'icon', 'layout', 'variant', 'src', 'url', 'href', 'page', 'slot'], true) || preg_match('#^(/|https?:|\#)#', $value) ? 0 : str_word_count(strip_tags($value));
    }

    return is_array($value) ? array_sum(array_map(fn ($v, $k) => designWords($v, (string) $k), $value, array_keys($value))) : 0;
}

it('holds every upgraded design to the standard: pages, home sections, words and a real photo for each place', function (string $key) {
    $source = json_decode((string) file_get_contents(base_path("modules/Website/templates/{$key}.json")), true, flags: JSON_THROW_ON_ERROR);
    $definition = $source['definition'];
    $pages = $definition['pages'];
    $home = collect($pages)->firstWhere('key', 'home');
    $photos = collect(json_decode((string) file_get_contents(base_path('modules/Website/templates/photos/photos.json')), true))
        ->where('template', $key)->pluck('slot')->all();
    $json = (string) json_encode($pages, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    preg_match_all('#/images/templates/'.preg_quote($key, '#').'/([a-z0-9-]+)-(?:640|1600)\.webp#', (string) json_encode($definition, JSON_UNESCAPED_SLASHES), $m);
    $slots = array_unique($m[1]);

    expect(count($pages))->toBeGreaterThanOrEqual(8, "{$key}: too few pages")
        ->and(count($home['content']['blocks']))->toBeGreaterThanOrEqual(10, "{$key}: the home page is thin")
        ->and(designWords($pages))->toBeGreaterThanOrEqual(1000, "{$key}: not enough to read")
        ->and(count($slots))->toBeGreaterThanOrEqual(10, "{$key}: too few photos")
        ->and(array_diff($slots, $photos))->toBe([], "{$key}: photo places still on a stand-in")
        ->and($definition['sample']['business'] ?? '')->not->toBe('', "{$key}: no example business for previews");
    foreach (['lorem', 'ipsum', 'your business name', 'add your', 'placeholder', 'insert ', 'tbd', 'coming soon'] as $filler) {
        expect(mb_strtolower($json))->not->toContain($filler, "{$key}: filler text “{$filler}”");
    }
    foreach ($pages as $p) { // the editor saves a page only when every block id is unique
        $ids = array_column($p['content']['blocks'], 'id');
        expect(count($ids))->toBe(count(array_unique($ids)), "{$key}/{$p['key']}: duplicate block ids");
    }
    foreach (array_column($pages, 'key') as $page) {
        expect($page)->not->toBe('book', "{$key}: /book is the booking API on business sites"); // use 'booking'
        expect(in_array($page, (array) config('website.reserved_slugs'), true))->toBeFalse("{$key}: /{$page} is a reserved address");
    }
})->with(UPGRADED_DESIGNS);

it('shows the example business in previews but never copies it into an owner’s site', function () {
    $this->artisan('website:install-templates', ['--only' => ['salon-hair-braids'], '--no-photos' => true])->assertSuccessful();
    $sample = json_decode((string) file_get_contents(base_path('modules/Website/templates/salon-hair-braids.json')), true)['definition']['sample'];
    $review = $sample['blocks']['home:reviews']['items'][0]['quote'];

    $url = 'http://'.config('wurk.domains.app').'/templates/salon-hair-braids/preview';
    $this->get($url)->assertOk()->assertInertia(fn ($p) => $p->where('businessName', $sample['business'])
        ->where('content.blocks', fn ($blocks) => str_contains((string) json_encode($blocks, JSON_UNESCAPED_UNICODE), $review)));
    $this->get($url.'?name=Thandi%27s%20Braids')->assertOk()->assertInertia(fn ($p) => $p->where('businessName', 'Thandi\'s Braids'));

    $this->createShards(1);
    app(TenantContext::class)->run($this->createTenant('glow-salon', name: 'Glow Salon'), function () use ($sample, $review) {
        app(SiteBuilder::class)->apply('salon-hair-braids');
        $drafts = Page::query()->pluck('draft')->implode('');
        expect($drafts)->not->toContain($review)              // no invented reviews on a live site
            ->and($drafts)->not->toContain($sample['business']); // nor the example's name
    });
});

it('refuses an example business that breaks a page or points at a section that isn’t there', function () {
    $real = json_decode((string) file_get_contents(base_path('modules/Website/templates/salon-hair-braids.json')), true)['definition'];
    $home = collect($real['pages'])->firstWhere('key', 'home');
    $content = TemplateDefinition::withSample($home, ['home:reviews' => ['heading' => 'What clients say']]);
    expect(collect($content['blocks'])->firstWhere('id', 'reviews')['props']['heading'])->toBe('What clients say');

    $real['pages'] = [...$real['pages'], ...LegalPages::pages()];
    expect(TemplateDefinition::validate($real)['sample']['business'])->toBe('Crown & Coil'); // the real one passes
    $definition = fn (array $sample) => [...$real, 'sample' => $sample];
    expect(fn () => TemplateDefinition::validate($definition(['business' => '', 'blocks' => []])))->toThrow(ValidationException::class)
        ->and(fn () => TemplateDefinition::validate($definition(['business' => 'Glow', 'blocks' => ['home:nope' => ['heading' => 'x']]])))->toThrow(ValidationException::class)
        ->and(fn () => TemplateDefinition::validate($definition(['business' => 'Glow', 'blocks' => ['home:reviews' => ['heading' => str_repeat('x', (int) config('website.max_document_bytes'))]]])))->toThrow(ValidationException::class);
});

it('gives every design in a category its own look and ground: never the same style with the same colours (Sprint 43)', function () {
    $seen = [];
    foreach (glob(base_path('modules/Website/templates/*.json')) ?: [] as $file) {
        $t = json_decode((string) file_get_contents($file), true);
        $b = $t['definition']['branding'];
        // The backgrounds are tinted by the accent (or the main colour), per style: the pair decides the ground.
        $ground = ($b['style'] ?? 'minimal').'|'.strtoupper((string) ($b['secondary'] ?? $b['primary']));
        $look = $ground.'|'.$b['font_pairing'];
        expect($seen[$t['category']][$look] ?? null)->toBeNull("{$t['key']} looks like ".($seen[$t['category']][$look] ?? ''));
        $seen[$t['category']][$look] = $t['key'];
    }
    foreach (['salon-hair-braids', 'salon-luxury', 'salon-nails-lashes-barbers'] as $key) {
        $b = json_decode((string) file_get_contents(base_path("modules/Website/templates/{$key}.json")), true)['definition']['branding'];
        $grounds[] = ($b['style'] ?? 'minimal').'|'.strtoupper((string) ($b['secondary'] ?? $b['primary']));
    }
    expect(array_unique($grounds))->toHaveCount(3); // the three salon designs stand on three different grounds
});
