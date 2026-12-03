<?php

declare(strict_types=1);

namespace Wurk\Marketing\Support;

use Inertia\Inertia;
use Inertia\Response;

/** A page of WURK's own site: the shell's props and what search engines read in <head> (28.4). */
trait RendersMarketingPages
{
    /**
     * @param  array<string, mixed>  $props
     * @param  list<array<string, mixed>>  $jsonLd  structured data for search engines and AI answers (28.4)
     */
    private function page(string $component, array $props = [], array $jsonLd = []): Response
    {
        $modules = array_map(fn ($m) => (string) ($m['name'] ?? ''), (array) config('wurk.modules', []));
        $site = app(SiteSettings::class)->all();
        $digits = $site['whatsapp'] === null ? null : preg_replace('/\D/', '', $site['whatsapp']);

        return Inertia::render($component, [...$props, 'moduleNames' => $modules, 'signupUrl' => 'https://'.config('wurk.domains.app').'/signup',
            'signInUrl' => 'https://'.config('wurk.domains.app').'/sign-in', 'helpUrl' => 'https://'.config('wurk.domains.help').'/', 'whatsapp' => $digits,
            'directoryOn' => app(Directories::class)->businessesOn(), 'influencersOn' => app(Directories::class)->influencersOn()]) // 67: "Find a business" in the menu only while it's open
            ->withViewData([
                // Server-written into <head> (app.blade.php), so search engines see it with or without JavaScript.
                'seo' => [
                    'canonical' => request()->getSchemeAndHttpHost().request()->getPathInfo(),
                    'jsonLd' => $jsonLd === [] ? null : json_encode(count($jsonLd) === 1 ? $jsonLd[0] : ['@context' => 'https://schema.org', '@graph' => $jsonLd],
                        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG),
                    'google' => $site['google_verification'],
                    'bing' => $site['bing_verification'],
                ],
            ]);
    }
}
