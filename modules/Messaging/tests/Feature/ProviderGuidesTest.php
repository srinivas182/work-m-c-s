<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Wurk\Messaging\Support\CustomDomainSettings;
use Wurk\Messaging\Support\Drivers;
use Wurk\Messaging\Support\ProviderGuides;
use Wurk\Messaging\Support\ProviderSettings;
use Wurk\Tenancy\Domains\CloudflareHostnames;

uses(InteractsWithIdentity::class);

/** Sprint 94: every provider in Admin → Providers says how to get its keys, and what to paste back into it. */
it('has a guide for every provider, with a link to the provider and steps', function () {
    foreach (Drivers::catalogue() as $channel => $drivers) {
        foreach (array_keys($drivers) as $driver) {
            $guide = ProviderGuides::for($channel, $driver);
            expect($guide)->not->toBeNull("{$channel} / {$driver} has no guide")
                ->and($guide['link'])->toStartWith('https://')
                ->and(count($guide['steps']))->toBeGreaterThanOrEqual(2);
        }
    }
});

it('gives this server’s own webhook and redirect addresses to paste into the provider', function () {
    $paste = fn (string $channel, string $driver) => collect(ProviderGuides::for($channel, $driver)['paste'])->pluck('value', 'label')->all();

    expect($paste('whatsapp', 'meta')['Callback URL'])->toBe(route('webhooks.meta'))
        ->and($paste('payments.paystack', 'paystack')['Webhook URL'])->toBe(route('webhooks.paystack'))
        ->and($paste('meetings.zoom', 'zoom')['OAuth redirect URL'])->toBe(route('bookings.video.callback', ['provider' => 'zoom']))
        ->and($paste('ussd', 'africastalking')['USSD callback URL'])->toEndWith('/webhooks/ussd/africastalking/YOUR-WEBHOOK-TOKEN'); // until a token is saved

    app(ProviderSettings::class)->save('ussd', 'africastalking', ['username' => 'wurk', 'api_key' => 'k'], ['webhook_token' => 'abcdef1234567890'], false, null);
    expect($paste('ussd', 'africastalking')['USSD callback URL'])->toEndWith('/webhooks/ussd/africastalking/abcdef1234567890')
        ->and($paste('ussd', 'africastalking')['SMS incoming messages URL'])->toEndWith('/webhooks/sms/africastalking/abcdef1234567890');
});

it('shows the guides on the Providers page', function () {
    $admin = $this->staffWithRole('super-admin', 'admin@wurk.co.za');

    $this->actingAs($admin)->get($this->admin('/providers'))->assertInertia(fn (Assert $p) => $p
        ->where('channels', fn ($channels) => collect($channels)->firstWhere('channel', 'ai.anthropic')['drivers'][0]['guide']['link'] === 'https://platform.claude.com/settings/keys'));
});

it('lets HQ switch on owners’ own domains from Providers, instead of the server’s settings file (Sprint 99)', function () {
    config(['wurk.custom_domains.cloudflare_token' => null, 'wurk.custom_domains.cloudflare_zone' => null]);
    expect(app(CloudflareHostnames::class)->configured())->toBeFalse();

    app(ProviderSettings::class)->save('domains.cloudflare', 'cloudflare', ['api_token' => 'cf-token'], ['zone_id' => 'zone-1'], true, null);
    CustomDomainSettings::apply();

    expect(app(CloudflareHostnames::class)->configured())->toBeTrue()
        ->and(config('wurk.custom_domains.target'))->toBe('sites.'.config('wurk.domains.root'));
});
