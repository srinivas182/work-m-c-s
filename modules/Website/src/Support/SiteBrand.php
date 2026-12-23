<?php

declare(strict_types=1);

namespace Wurk\Website\Support;

use Wurk\Platform\Contracts\PublicBrand;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Models\Site;

/** 125.6: the business's name, logo and main colour from its website, for its customers' pages. */
final class SiteBrand implements PublicBrand
{
    public function current(): ?array
    {
        $context = app(TenantContext::class);
        if (! $context->has()) {
            return null;
        }
        $tenant = $context->current();
        $site = Site::query()->find($tenant->tenantId());
        $color = (string) ($site?->branding['primary'] ?? '');
        $color = preg_match('/^#[0-9a-fA-F]{6}$/', $color) === 1 ? $color : '#1b1640'; // into a style: a colour only
        $logo = $site?->branding['logo'] ?? null;

        return ['name' => $tenant->displayName(), 'logo' => is_string($logo) && $logo !== '' ? $logo : null, 'color' => $color, 'on' => self::readableOn($color)];
    }

    /** White or near-black, whichever reads better on the colour (WCAG relative luminance). */
    public static function readableOn(string $hex): string
    {
        $c = array_map(fn (string $h) => hexdec($h) / 255, str_split(substr($hex, 1, 6), 2));
        $l = array_map(fn (float $v) => $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4, $c);
        $lum = 0.2126 * $l[0] + 0.7152 * $l[1] + 0.0722 * $l[2];

        return (1.05 / ($lum + 0.05)) >= (($lum + 0.05) / 0.05) ? '#ffffff' : '#14121f';
    }
}
