<?php

declare(strict_types=1);

namespace Wurk\Messaging\Support;

use Wurk\Messaging\Drivers\Sms\BrevoSms;
use Wurk\Messaging\Drivers\Sms\BulkSms;
use Wurk\Messaging\Drivers\Sms\ClickatellSms;
use Wurk\Messaging\Drivers\Sms\SmsPortalSms;
use Wurk\Messaging\Drivers\Sms\TwilioSms;
use Wurk\Messaging\Drivers\WhatsApp\MetaCloudWhatsApp;

/**
 * Every provider WURK supports, per channel, with the credential and setting
 * fields the admin shows. Every key is encrypted, and has a "Test connection" (19.6).
 */
final class Drivers
{
    /** @return array<string, array<string, array{name: string, class?: class-string, fields: array<string, array{label: string, secret: bool}>, settings: array<string, string>}>> */
    public static function catalogue(): array
    {
        // Every message provider records what a message costs WURK, for the package cost tip.
        $catalogue = self::providers();
        foreach (['sms', 'whatsapp', 'email'] as $channel) {
            foreach ($catalogue[$channel] as $key => $driver) {
                $catalogue[$channel][$key]['settings']['cost_zar'] = 'Your cost per message in rands (for pricing estimates)';
            }
        }

        return $catalogue;
    }

    /** @return array<string, array<string, array{name: string, class?: class-string, fields: array<string, array{label: string, secret: bool}>, settings: array<string, string>}>> */
    private static function providers(): array
    {
        $smsSettings = ['sender' => 'Sender ID or number'];
        $from = ['from_address' => 'From address (a sender verified with the provider)', 'from_name' => 'From name',
            'copy_to_mailpit' => 'Also copy every email to Mailpit — test servers only (on by default there; 0 = off)']; // Sprint 100

        return [
            'sms' => [
                'smsportal' => ['name' => 'SMSPortal', 'class' => SmsPortalSms::class, 'fields' => SmsPortalSms::fields(), 'settings' => ['test_mode' => 'Test mode (1 = validate only, nothing sent)']],
                'clickatell' => ['name' => 'Clickatell', 'class' => ClickatellSms::class, 'fields' => ClickatellSms::fields(), 'settings' => []],
                'bulksms' => ['name' => 'BulkSMS', 'class' => BulkSms::class, 'fields' => BulkSms::fields(), 'settings' => []],
                'brevo' => ['name' => 'Brevo', 'class' => BrevoSms::class, 'fields' => BrevoSms::fields(), 'settings' => $smsSettings],
                'twilio' => ['name' => 'Twilio', 'class' => TwilioSms::class, 'fields' => TwilioSms::fields(), 'settings' => $smsSettings + ['messaging_service_sid' => 'Messaging service SID (optional)', 'status_callback' => 'Status callback URL (optional)']],
            ],
            'whatsapp' => [
                'meta' => ['name' => 'Meta WhatsApp Cloud API', 'class' => MetaCloudWhatsApp::class, 'fields' => MetaCloudWhatsApp::fields(), 'settings' => [
                    'phone_number_id' => 'Phone number ID', 'api_version' => 'Graph API version (default '.MetaCloudWhatsApp::DEFAULT_VERSION.')',
                    'verify_token' => 'Webhook verify token', 'otp_template' => 'Sign-in code template name', 'otp_language' => 'Template language (e.g. en)',
                    // Sprint 21.1: businesses connect their own numbers through Embedded Signup (WURK as Tech Provider).
                    'app_id' => 'Meta app ID (businesses connect their own numbers)', 'signup_config_id' => 'Embedded Signup configuration ID (v4: Facebook Login for Business → Configurations → Embedded Signup, WhatsApp products ticked)',
                ]],
            ],
            // Sprint 91: a provider's HTTP API (over HTTPS, so blocked SMTP ports don't matter), or SMTP for any other.
            'email' => [
                'brevo' => ['name' => 'Brevo (API)', 'fields' => ['api_key' => ['label' => 'API key (Brevo → SMTP & API → API keys)', 'secret' => true]], 'settings' => $from],
                'sendgrid' => ['name' => 'SendGrid (API)', 'fields' => ['api_key' => ['label' => 'API key (Mail Send permission)', 'secret' => true]], 'settings' => $from],
                'mailgun' => ['name' => 'Mailgun (API)', 'fields' => ['api_key' => ['label' => 'API key', 'secret' => true]], 'settings' => [
                    'domain' => 'Sending domain (e.g. mg.wurk.co.za)', 'region' => 'Region: us or eu (default us)', ...$from,
                ]],
                'postmark' => ['name' => 'Postmark (API)', 'fields' => ['api_key' => ['label' => 'Server API token', 'secret' => true]], 'settings' => [
                    ...$from, 'stream' => 'Message stream (default outbound)',
                ]],
                'resend' => ['name' => 'Resend (API)', 'fields' => ['api_key' => ['label' => 'API key', 'secret' => true]], 'settings' => $from],
                'ses' => ['name' => 'Amazon SES (API)', 'fields' => ['access_key_id' => ['label' => 'Access key ID', 'secret' => false], 'secret_access_key' => ['label' => 'Secret access key', 'secret' => true]], 'settings' => [
                    'region' => 'Region (default af-south-1, Cape Town)', ...$from,
                ]],
                'smtp' => ['name' => 'SMTP (any provider)', 'fields' => ['username' => ['label' => 'SMTP username', 'secret' => false], 'password' => ['label' => 'SMTP password / key', 'secret' => true]], 'settings' => [
                    'host' => 'Host (Brevo: smtp-relay.brevo.com)', 'port' => 'Port (587)', ...$from,
                ]],
            ],
            // WURK's USSD code (Reach, 25.2): one code for every business. The gateway posts each step to
            // /webhooks/ussd/africastalking/{webhook token}; set that address as the code's callback URL.
            'ussd' => ['africastalking' => ['name' => 'Africa’s Talking', 'fields' => ['username' => ['label' => 'Username', 'secret' => false], 'api_key' => ['label' => 'API key', 'secret' => true]], 'settings' => [
                'service_code' => 'Service code (e.g. *384*1234#)', 'webhook_token' => 'Webhook token (16+ letters and digits, also in the callback URLs)',
                'sms_number' => 'SMS booking number or short code (its incoming-messages URL: /webhooks/sms/africastalking/{webhook token})',
            ]]],
            // Error tracking (17.5, decision G): server errors, already masked by Watchtower, also go to Sentry.
            'errors.sentry' => ['sentry' => ['name' => 'Sentry', 'fields' => ['dsn' => ['label' => 'DSN (Settings → Client Keys)', 'secret' => true]], 'settings' => [
                'environment' => 'Environment name (production or staging)', 'sample_rate' => 'Share of errors sent, 0–1 (default 1)',
            ]]],
            // How WURK collects its own subscriptions (Billing). WURK's keys for the payment methods businesses offer
            // (PayFast, Yoco, Ozow, Peach) are set in Admin → Payment methods, where they're checked when saved (19.6).
            'payments.paystack' => ['paystack' => ['name' => 'Paystack', 'fields' => ['public_key' => ['label' => 'Public key', 'secret' => false], 'secret_key' => ['label' => 'Secret key', 'secret' => true]], 'settings' => []]],
            // WURK AI providers (Ai module): one secret key each; the model per task is chosen in AI settings.
            // Video meetings (Sprint 9): businesses connect their own accounts through WURK's apps.
            'meetings.google' => ['google' => ['name' => 'Google (Meet)', 'fields' => ['client_id' => ['label' => 'OAuth client ID', 'secret' => false], 'client_secret' => ['label' => 'OAuth client secret', 'secret' => true]], 'settings' => []]],
            // Google Business Profile (Sprint 31): owners connect their own listing through WURK's Google app (needs Google's API approval).
            'google.business' => ['google' => ['name' => 'Google Business Profile', 'fields' => ['client_id' => ['label' => 'OAuth client ID', 'secret' => false], 'client_secret' => ['label' => 'OAuth client secret', 'secret' => true]], 'settings' => []]],
            // Social media calendar (Sprint 33): businesses connect their own Facebook Page and Instagram through WURK's Meta app
            // (Facebook Login for Business; needs Meta's app review for pages_manage_posts and instagram_content_publish).
            'social.meta' => ['meta' => ['name' => 'Meta (Facebook and Instagram posting)', 'fields' => ['app_id' => ['label' => 'App ID', 'secret' => false], 'app_secret' => ['label' => 'App secret', 'secret' => true]], 'settings' => [
                'config_id' => 'Facebook Login for Business configuration ID (optional)', 'api_version' => 'Graph API version (default v23.0)',
            ]]],
            // Missed calls (Sprint 35): WURK's numbers ring here; set the voice callback to /webhooks/voice/{webhook token}.
            'voice' => ['africastalking' => ['name' => 'Africa’s Talking (voice)', 'fields' => ['username' => ['label' => 'Username', 'secret' => false], 'api_key' => ['label' => 'API key', 'secret' => true]], 'settings' => [
                'webhook_token' => 'Webhook token (16+ letters and digits, also in the voice callback URL)',
            ]]],
            'meetings.zoom' => ['zoom' => ['name' => 'Zoom', 'fields' => ['client_id' => ['label' => 'OAuth client ID', 'secret' => false], 'client_secret' => ['label' => 'OAuth client secret', 'secret' => true]], 'settings' => []]],
            'ai.anthropic' => ['anthropic' => ['name' => 'Anthropic (Claude)', 'fields' => ['api_key' => ['label' => 'API key', 'secret' => true]], 'settings' => []]],
            'ai.google' => ['google' => ['name' => 'Google (Gemini)', 'fields' => ['api_key' => ['label' => 'API key', 'secret' => true]], 'settings' => []]],
            'ai.openai' => ['openai' => ['name' => 'OpenAI', 'fields' => ['api_key' => ['label' => 'API key', 'secret' => true]], 'settings' => []]],
            // Sprint 99: owners' own domains (Sprint 17.3) through Cloudflare for SaaS — set here instead of the server's settings file.
            'domains.cloudflare' => ['cloudflare' => ['name' => 'Cloudflare for SaaS (owners’ own domains)', 'fields' => ['api_token' => ['label' => 'API token (Zone → SSL and Certificates: Edit, Custom Hostnames)', 'secret' => true]], 'settings' => [
                'zone_id' => 'Zone ID of WURK’s domain (the zone’s Overview page, right-hand side)', 'target' => 'Name owners point their domain at (default sites.<your domain>)', 'origin' => 'Fallback origin (default origin.<your domain>)',
            ]]],
            // Setting a business up from its Google listing (Sprint 23.2): Places API (New), one lookup per setup.
            'places.google' => ['google' => ['name' => 'Google Places', 'fields' => ['api_key' => ['label' => 'API key', 'secret' => true]], 'settings' => []]],
        ];
    }

    /** @return array{name: string, class?: class-string, fields: array<string, array{label: string, secret: bool}>, settings: array<string, string>}|null */
    public static function get(string $channel, string $driver): ?array
    {
        return self::catalogue()[$channel][$driver] ?? null;
    }
}
