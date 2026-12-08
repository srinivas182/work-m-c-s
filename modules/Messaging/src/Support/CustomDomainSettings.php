<?php

declare(strict_types=1);

namespace Wurk\Messaging\Support;

/**
 * Sprint 99: owners' own domains use the Cloudflare for SaaS details WURK staff saved in Admin → Providers. Where nothing
 * is saved and switched on there, the server's settings file (CLOUDFLARE_API_TOKEN, CLOUDFLARE_ZONE_ID) still counts.
 */
final class CustomDomainSettings
{
    public static function apply(): void
    {
        if (app()->runningConsoleCommand('config:cache', 'optimize')) {
            return; // Sprint 101: the token never goes into the settings cache file
        }
        $cf = app(ProviderSettings::class)->active('domains.cloudflare');
        if ($cf === null) {
            return;
        }
        $root = (string) config('wurk.domains.root');
        config([
            'wurk.custom_domains.cloudflare_token' => $cf->credentials['api_token'] ?? null,
            'wurk.custom_domains.cloudflare_zone' => $cf->settings['zone_id'] ?? null,
            'wurk.custom_domains.target' => ($cf->settings['target'] ?? '') ?: 'sites.'.$root,
            'wurk.custom_domains.origin' => ($cf->settings['origin'] ?? '') ?: 'origin.'.$root,
        ]);
    }
}
