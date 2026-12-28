<?php

declare(strict_types=1);

namespace Wurk\Website\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Branding inputs (FR-WB-03). Only what the owner chose is stored; the accessible
 * palette is computed from these colours by the Sprint 0 engine wherever the site
 * renders (editor and public engine), so there is one implementation of it.
 */
final class Branding
{
    /** One design, four looks (Sprint 20.1; Dark added in Sprint 43): luxury, modern minimal, bold, dark. */
    public const STYLES = ['luxury', 'minimal', 'bold', 'dark'];

    /** Sprint 136: page backgrounds (the same as GROUND_TONES in site/theme.ts); null keeps the style's own ground. */
    public const GROUNDS = ['ivory', 'sand', 'bone', 'white', 'stone', 'sage', 'mint', 'sky', 'blush', 'lilac', 'butter', 'clay'];

    /** What choosing a style sets (the owner may change fonts and corners after); the same as STYLES in site/theme.ts. */
    public const STYLE_PRESETS = [
        'luxury' => ['font_pairing' => 'elegant', 'corners' => 'square'],
        'minimal' => ['font_pairing' => 'clean', 'corners' => 'soft'],
        'bold' => ['font_pairing' => 'bold', 'corners' => 'round'],
        'dark' => ['font_pairing' => 'bold', 'corners' => 'soft'],
    ];

    /** @return array{primary: string, secondary: string|null, font_pairing: string, corners: string, style: string, ground: string|null, logo: string|null, favicon: string|null} */
    public function defaults(): array
    {
        return ['primary' => '#6D4AFF', 'secondary' => null, 'font_pairing' => 'modern', 'corners' => 'soft', 'style' => 'minimal', 'ground' => null, 'logo' => null, 'favicon' => null];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{primary: string, secondary: string|null, font_pairing: string, corners: string, style: string, ground: string|null, logo: string|null, favicon: string|null}
     *
     * @throws ValidationException
     */
    public function validate(array $input): array
    {
        $hex = 'regex:/^#[0-9A-Fa-f]{6}$/';
        /** @var array{primary: string, secondary?: string|null, font_pairing: string, corners: string, style?: string|null, ground?: string|null} $data */
        $data = Validator::make($input, [
            'primary' => ['required', $hex],
            'secondary' => ['nullable', $hex],
            'font_pairing' => ['required', Rule::in(array_keys((array) config('website.font_pairings')))],
            'corners' => ['required', Rule::in((array) config('website.corner_styles'))],
            'style' => ['nullable', Rule::in(self::STYLES)], // 20.1: a design's three looks
            'ground' => ['nullable', Rule::in(self::GROUNDS)], // 136: the page background
            // Only photos this business uploaded — never an image hosted elsewhere.
            'logo' => ['nullable', 'string', 'max:500', fn ($attr, $value, $fail) => $this->ownAsset($value) || $fail('Upload the logo here.')],
            'favicon' => ['nullable', 'string', 'max:500', fn ($attr, $value, $fail) => $this->ownAsset($value) || $fail('Upload the icon here.')],
        ], ['primary.regex' => 'Choose a colour like #6D4AFF.', 'secondary.regex' => 'Choose a colour like #6D4AFF.'])->validate();

        return [
            'primary' => strtoupper($data['primary']),
            'secondary' => isset($data['secondary']) ? strtoupper((string) $data['secondary']) : null,
            'font_pairing' => $data['font_pairing'],
            'corners' => $data['corners'],
            'style' => in_array($data['style'] ?? null, self::STYLES, true) ? (string) $data['style'] : 'minimal',
            'ground' => in_array($data['ground'] ?? null, self::GROUNDS, true) ? (string) $data['ground'] : null,
            'logo' => isset($data['logo']) && $data['logo'] !== '' ? (string) $data['logo'] : null,
            'favicon' => isset($data['favicon']) && $data['favicon'] !== '' ? (string) $data['favicon'] : null,
        ];
    }

    private function ownAsset(mixed $value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }
        // Resolved per call: this class is a singleton, and under Octane a captured
        // context would outlive the request (and belong to another business).
        $context = app(TenantContext::class);
        $prefix = Storage::disk((string) config('wurk.site_assets_disk'))->url('sites/'.$context->id().'/');

        return is_string($value) && str_starts_with($value, $prefix) && ! str_contains($value, '..');
    }

    /**
     * Colours, fonts and corners only — what a template carries (never a logo or icon).
     *
     * @param  array<string, mixed>  $input
     * @return array{primary: string, secondary: string|null, font_pairing: string, corners: string, style: string, ground: string|null}
     */
    public function validateColoursAndType(array $input): array
    {
        $clean = $this->validate([...$input, 'logo' => null, 'favicon' => null]);

        return ['primary' => $clean['primary'], 'secondary' => $clean['secondary'], 'font_pairing' => $clean['font_pairing'], 'corners' => $clean['corners'], 'style' => $clean['style'], 'ground' => $clean['ground']];
    }
}
