<?php

declare(strict_types=1);

namespace Wurk\Website\Support;

use Illuminate\Support\Facades\Storage;
use Wurk\Website\Models\Site;
use Wurk\Website\Models\SiteAsset;
use Wurk\Website\Models\SiteTemplate;

/**
 * Sprint 82: the photos Ask WURK may put on a page — the business's own (described when uploaded) first, then the
 * licensed photos of its design. Each has a short id ("p3", "d2") so WURK AI refers to photos only by id, never by
 * address: what goes on the page always comes from this list.
 */
final readonly class PhotoCatalogue
{
    /** Sections that show the business's real work, people or place: only the owner's own photos (never stock, never AI). */
    public const OWN_ONLY = ['Team', 'BeforeAfter', 'Portfolio', 'Gallery', 'Accreditations', 'Logos', 'Listings', 'RoomsRates', 'FoodMenu'];

    public function __construct(private SiteAssets $assets) {}

    /**
     * @return array<string, array{src: string, about: string, own: bool, ai: bool}> by id
     */
    public function all(): array
    {
        $out = [];
        $i = 1;
        foreach (SiteAsset::query()->where('kind', 'photo')->latest()->limit(60)->get() as $a) {
            $out['p'.$i++] = ['src' => $this->assets->photo($a)['src'], 'about' => mb_substr((string) ($a->description ?: $a->name), 0, 140), 'own' => true, 'ai' => (bool) $a->ai_generated];
        }
        $i = 1;
        foreach ($this->design() as $d) {
            $out['d'.$i++] = [...$d, 'own' => false, 'ai' => false];
        }

        return $out;
    }

    /** The list as WURK AI reads it. */
    public function forPrompt(): string
    {
        $lines = [];
        foreach ($this->all() as $id => $p) {
            $lines[] = $id.': '.$p['about'].($p['own'] ? ($p['ai'] ? ' (the owner\'s, AI-made: decoration only)' : ' (the owner\'s own photo)') : ' (design photo: decoration only)');
        }

        return $lines === [] ? '(no photos yet)' : implode("\n", $lines);
    }

    /**
     * May photo $id go in a section of $type? Real work, people and places: only the owner's own, real photos.
     *
     * @param  array{src: string, about: string, own: bool, ai: bool}  $photo
     */
    public static function allowed(array $photo, string $type): bool
    {
        return ! in_array($type, self::OWN_ONLY, true) || ($photo['own'] && ! $photo['ai']);
    }

    /**
     * The design's photos: HQ's licensed photo for a slot where there is one, else the design's stand-in.
     *
     * @return list<array{src: string, about: string}>
     */
    private function design(): array
    {
        $site = Site::query()->first();
        $key = (string) ($site->template_key ?? '');
        $slots = (array) (self::slots()[$key] ?? []);
        if ($key === '' || $slots === []) {
            return [];
        }
        $template = SiteTemplate::query()->where('key', $key)->first();
        $chosen = $template === null ? [] : app(TemplatePhotos::class)->chosen($template);
        $disk = Storage::disk((string) config('wurk.site_assets_disk'));
        $out = [];
        foreach ($slots as $slot => $info) {
            $asset = $chosen[$slot] ?? null;
            $src = $asset !== null && $asset->variants !== [] ? $disk->url((string) $asset->variants[max(array_keys($asset->variants))]) : '/images/templates/'.$key.'/'.$slot.'-1600.webp';
            $out[] = ['src' => $src, 'about' => mb_substr((string) ($info['shows'] ?? $slot), 0, 140)];
        }

        return array_slice($out, 0, 24);
    }

    /** @return array<string, array<string, array{shows?: string}>> */
    private static function slots(): array
    {
        static $slots = null;

        return $slots ??= (array) json_decode((string) file_get_contents(base_path('modules/Website/templates/photos/slots.json')), true);
    }
}
