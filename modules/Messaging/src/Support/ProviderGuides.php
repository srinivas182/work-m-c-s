<?php

declare(strict_types=1);

namespace Wurk\Messaging\Support;

use Illuminate\Support\Facades\Route;
use Wurk\Messaging\Models\ProviderSetting;

/**
 * Sprint 94: how to get each provider's keys, shown under "How to get these keys" in Admin → Providers.
 *
 * Each guide has the provider's page to open, the steps in plain words, and any WURK addresses to paste back into the
 * provider (webhooks, OAuth redirect URLs), built from this server's own routes so they're always right. Provider
 * menus change: the link goes to the provider's own page, and the steps name what to look for.
 *
 * @phpstan-type Guide array{link: string, link_label: string, steps: list<string>, paste: list<array{label: string, value: string}>, note: string|null}
 */
final class ProviderGuides
{
    public const TOKEN_PLACEHOLDER = 'YOUR-WEBHOOK-TOKEN';

    /** @return Guide|null */
    public static function for(string $channel, string $driver): ?array
    {
        $g = self::all()["{$channel}.{$driver}"] ?? null;
        if ($g === null) {
            return null;
        }

        return ['link' => $g['link'], 'link_label' => $g['link_label'], 'steps' => $g['steps'], 'paste' => self::paste($channel, $driver), 'note' => $g['note'] ?? null];
    }

    /** @return array<string, array{link: string, link_label: string, steps: list<string>, note?: string}> */
    private static function all(): array
    {
        $from = 'Set the From address to an address on a domain you have verified with the provider (add the DNS records it gives you), or emails will be refused or land in spam. On the test server, put 1 in “Also copy every email to Mailpit” to read every email there too.';

        return [
            // WURK AI
            'ai.anthropic.anthropic' => ['link' => 'https://platform.claude.com/settings/keys', 'link_label' => 'Claude Console → API keys', 'steps' => [
                'Sign in to the Claude Console (or create an account) with WURK’s company email.',
                'Under Settings → Billing, buy usage credits — keys don’t work without a balance. Turn on auto-reload so WURK AI never stops.',
                'Open Settings → API keys and press Create key. Name it “WURK production” (one key per server, so you can switch one off without the other).',
                'Copy the key (it starts with sk-ant-) — it is shown only once — and paste it here, then press Save and Test.',
            ], 'note' => 'Then pick the models for each task in Admin → WURK AI.'],
            'ai.google.google' => ['link' => 'https://aistudio.google.com/apikey', 'link_label' => 'Google AI Studio → API keys', 'steps' => [
                'Sign in to Google AI Studio with WURK’s Google account and accept the terms.',
                'Press Create API key and choose (or create) a Google Cloud project for WURK.',
                'Turn on billing for that project (the free tier has low limits and may use your data for training).',
                'Copy the key and paste it here, then press Save and Test.',
            ], 'note' => 'New keys are “auth keys”, which WURK supports. Old unrestricted keys are being switched off by Google.'],
            'ai.openai.openai' => ['link' => 'https://platform.openai.com/api-keys', 'link_label' => 'OpenAI Platform → API keys', 'steps' => [
                'Sign in to the OpenAI Platform with WURK’s company email.',
                'Under Settings → Billing, add a payment method and credit; set a monthly limit.',
                'Open API keys, press Create new secret key, name it “WURK production”, and choose the WURK project.',
                'Copy the key (it starts with sk-) — it is shown only once — and paste it here, then press Save and Test.',
            ], 'note' => 'OpenAI is also used for images and speech; choose those models in Admin → WURK AI.'],
            'domains.cloudflare.cloudflare' => ['link' => 'https://dash.cloudflare.com/', 'link_label' => 'Cloudflare dashboard', 'steps' => [
                'WURK’s own domain must be on Cloudflare (its nameservers pointed there). Open it in the Cloudflare dashboard and copy the Zone ID from its Overview page.',
                'Under DNS, add the two names below: the origin as an A record to this server’s IP address (proxied), and the name owners point at as a CNAME to the origin (proxied).',
                'Under SSL/TLS → Custom Hostnames, turn on Cloudflare for SaaS and set the fallback origin to the origin below.',
                'Under My Profile → API Tokens, create a token for this zone with Zone → SSL and Certificates: Edit (it covers custom hostnames). Paste it and the Zone ID here, Save, Test, then switch it on.',
                'Each business then adds its domain in Website → Your domain and points it at the name below; WURK checks it and Cloudflare issues the certificate.',
            ], 'note' => 'Cloudflare for SaaS includes a number of custom hostnames free; check Cloudflare’s current pricing for more.'],
            'places.google.google' => ['link' => 'https://console.cloud.google.com/apis/credentials', 'link_label' => 'Google Cloud → Credentials', 'steps' => [
                'In Google Cloud, pick WURK’s project (with billing on).',
                'Under APIs & Services → Library, enable “Places API (New)”.',
                'Under Credentials, press Create credentials → API key.',
                'Press Edit on the new key: under API restrictions choose “Restrict key” and tick only Places API (New). Save.',
                'Copy the key and paste it here.',
            ]],

            // Email
            'email.brevo' => ['link' => 'https://app.brevo.com/settings/keys/api', 'link_label' => 'Brevo → SMTP & API → API keys', 'steps' => [
                'Sign in to Brevo and open SMTP & API → API keys.',
                'Press Generate a new API key, name it “WURK”, and copy it (it starts with xkeysib-).',
                'Under Senders, Domains & Dedicated IPs → Domains, add WURK’s domain and add the DNS records Brevo shows, so emails aren’t marked as spam.',
                'Paste the key here, fill in the From address and name, press Save, then Test with your own email.',
            ], 'note' => $from],
            'email.sendgrid' => ['link' => 'https://app.sendgrid.com/settings/api_keys', 'link_label' => 'SendGrid → Settings → API keys', 'steps' => [
                'In SendGrid, open Settings → API Keys and press Create API Key.',
                'Choose Restricted Access and give it Mail Send only. Copy the key (it starts with SG.).',
                'Under Settings → Sender Authentication, authenticate WURK’s domain.',
                'Paste the key here, fill in the From address, Save and Test.',
            ], 'note' => $from],
            'email.mailgun' => ['link' => 'https://app.mailgun.com/', 'link_label' => 'Mailgun dashboard', 'steps' => [
                'In Mailgun, add and verify a sending domain (for example mg.wurk.co.za) with the DNS records it gives you.',
                'Create a sending API key for that domain and copy it.',
                'Paste it here, with the sending domain, and “eu” as the region if your Mailgun account is in the EU.',
                'Fill in the From address, Save and Test.',
            ], 'note' => $from],
            'email.postmark' => ['link' => 'https://account.postmarkapp.com/servers', 'link_label' => 'Postmark → Servers', 'steps' => [
                'In Postmark, create a Server for WURK (or open the existing one).',
                'Open its API Tokens tab and copy the Server API token.',
                'Under Sender Signatures, verify WURK’s domain.',
                'Paste the token here, fill in the From address, Save and Test.',
            ], 'note' => $from],
            'email.resend' => ['link' => 'https://resend.com/api-keys', 'link_label' => 'Resend → API keys', 'steps' => [
                'In Resend, add and verify WURK’s domain under Domains.',
                'Under API Keys, create a key with Sending access and copy it (it starts with re_).',
                'Paste it here, fill in the From address, Save and Test.',
            ], 'note' => $from],
            'email.ses' => ['link' => 'https://console.aws.amazon.com/ses/home', 'link_label' => 'Amazon SES console', 'steps' => [
                'In Amazon SES (region af-south-1, Cape Town, if available to you), verify WURK’s domain under Identities.',
                'Request production access — new SES accounts can only send to verified addresses.',
                'In IAM, create a user for WURK with only the ses:SendEmail and ses:SendRawEmail permissions, and create an access key for it.',
                'Paste the access key ID and secret here with the region, fill in the From address, Save and Test.',
            ], 'note' => $from],
            'email.smtp' => ['link' => 'https://app.brevo.com/settings/keys/smtp', 'link_label' => 'Brevo → SMTP (example)', 'steps' => [
                'Your email provider shows an SMTP host, port, username and password (or SMTP key).',
                'For Brevo: SMTP & API → SMTP — host smtp-relay.brevo.com, port 587, your login, and a generated SMTP key.',
                'Paste them here, fill in the From address, Save and Test.',
            ], 'note' => 'An API provider (such as Brevo API) is more reliable than SMTP when the server’s SMTP ports are blocked.'],

            // SMS
            'sms.smsportal' => ['link' => 'https://cp.smsportal.com/', 'link_label' => 'SMSPortal control panel', 'steps' => [
                'Sign in to SMSPortal and buy credits.',
                'Open API Keys (from the profile menu) → Create API Key → REST, and choose Auto-generate.',
                'Copy the Client ID and the Secret — the secret is shown only once.',
                'Paste both here. Set Test mode to 1 while testing (messages are checked but not sent), then remove it.',
            ]],
            'sms.clickatell' => ['link' => 'https://portal.clickatell.com/', 'link_label' => 'Clickatell portal', 'steps' => [
                'Sign in to the Clickatell portal and add an SMS integration (HTTP/REST).',
                'Copy the integration’s API key.',
                'Paste it here, Save and Test with your own number.',
            ]],
            'sms.bulksms' => ['link' => 'https://www.bulksms.com/account/#!/advanced-settings/api-tokens', 'link_label' => 'BulkSMS → API tokens', 'steps' => [
                'Sign in to BulkSMS and open Settings → API Tokens.',
                'Create a token and copy the Token ID and Token Secret (shown only once).',
                'Paste both here, Save and Test.',
            ]],
            'sms.brevo' => ['link' => 'https://app.brevo.com/settings/keys/api', 'link_label' => 'Brevo → API keys', 'steps' => [
                'Brevo SMS uses the same API key as Brevo email: SMS & API → API keys → Generate.',
                'Buy SMS credits in Brevo, and set an approved Sender ID.',
                'Paste the key and the sender here, Save and Test.',
            ]],
            'sms.twilio' => ['link' => 'https://console.twilio.com/', 'link_label' => 'Twilio Console', 'steps' => [
                'In the Twilio Console, copy the Account SID and Auth Token from the home page.',
                'Buy a number (or set up a Messaging Service) that can send SMS to South Africa.',
                'Paste the SID and token here with the sender number or Messaging Service SID.',
                'Paste WURK’s status callback (below) so delivery reports come back.',
            ]],

            // WhatsApp
            'whatsapp.meta' => ['link' => 'https://developers.facebook.com/apps', 'link_label' => 'Meta for Developers → My apps', 'steps' => [
                'In Meta for Developers, create a Business app for WURK and add the WhatsApp product.',
                'In Meta Business Suite → Business settings → System users, create a system user, give it the WURK app and WhatsApp account, and generate a permanent token with whatsapp_business_messaging and whatsapp_business_management. Paste it as the access token.',
                'Copy the Phone number ID (WhatsApp → API setup) and the App secret (App settings → Basic) into the fields here.',
                'Make up a long random verify token, paste it here, then in WhatsApp → Configuration set the callback URL and verify token (below) and subscribe to messages (plus smb_message_echoes, smb_app_state_sync and history for businesses’ own numbers).',
                'For businesses to connect their own numbers: in Facebook Login for Business → Configurations, create an Embedded Signup configuration (WhatsApp ticked) and paste its ID and the App ID here.',
            ], 'note' => 'Sign-in codes by WhatsApp need an approved authentication template; put its name in “Sign-in code template name”.'],

            // Voice, USSD, errors, payments, OAuth apps
            'ussd.africastalking' => ['link' => 'https://account.africastalking.com/', 'link_label' => 'Africa’s Talking account', 'steps' => [
                'In Africa’s Talking, create a team app for WURK, then under Settings → API Key generate the key. Copy it with the app’s username.',
                'Under USSD, create a service code (or use the sandbox one while testing).',
                'Make up a webhook token of 16+ letters and digits, put it in the settings here, and Save.',
                'Paste the USSD callback (below) into the service code, and the SMS callback into your SMS short code’s incoming messages.',
            ]],
            'voice.africastalking' => ['link' => 'https://account.africastalking.com/', 'link_label' => 'Africa’s Talking account', 'steps' => [
                'In Africa’s Talking, open Voice and buy a number for WURK.',
                'Generate an API key under Settings → API Key (one key covers USSD, SMS and voice) and copy the app username.',
                'Make up a webhook token of 16+ letters and digits, put it here, and Save.',
                'Paste the voice callback (below) as the number’s callback URL.',
            ]],
            'errors.sentry.sentry' => ['link' => 'https://sentry.io/', 'link_label' => 'Sentry', 'steps' => [
                'In Sentry, create a project of type Laravel.',
                'Open Project settings → Client Keys (DSN) and copy the DSN.',
                'Paste it here with the environment name (production or staging).',
            ], 'note' => 'Optional: Watchtower already records and emails errors. Sentry is a second copy.'],
            'payments.paystack.paystack' => ['link' => 'https://dashboard.paystack.com/#/settings/developers', 'link_label' => 'Paystack → Settings → API keys & webhooks', 'steps' => [
                'Open a Paystack business account for WURK and complete its verification (needed for live keys).',
                'In Settings → API Keys & Webhooks, copy the Test public and secret keys while testing (Live keys when you go live).',
                'Paste the webhook URL (below) into the same page and Save there.',
                'Paste the keys here and Save.',
            ], 'note' => 'This is how businesses pay WURK by card. Businesses’ own payment accounts are set in Admin → Payment methods.'],
            'meetings.google.google' => ['link' => 'https://console.cloud.google.com/apis/credentials', 'link_label' => 'Google Cloud → Credentials', 'steps' => [
                'In Google Cloud (WURK’s project), enable the Google Calendar API.',
                'Set up the OAuth consent screen (External, WURK’s name, logo and privacy policy) and submit it for verification.',
                'Create credentials → OAuth client ID → Web application, and add the redirect URL below.',
                'Copy the client ID and secret here.',
            ]],
            'google.business.google' => ['link' => 'https://console.cloud.google.com/apis/credentials', 'link_label' => 'Google Cloud → Credentials', 'steps' => [
                'Apply for Google Business Profile API access for WURK’s project (Google approves it — this takes a while).',
                'Once approved, enable the Business Profile APIs in the project.',
                'Create credentials → OAuth client ID → Web application, and add the redirect URL below.',
                'Copy the client ID and secret here.',
            ]],
            'social.meta.meta' => ['link' => 'https://developers.facebook.com/apps', 'link_label' => 'Meta for Developers → My apps', 'steps' => [
                'Use WURK’s Business app (the WhatsApp one is fine) and add Facebook Login for Business.',
                'Add the redirect URL below under Valid OAuth Redirect URIs.',
                'Request pages_manage_posts and instagram_content_publish in App Review.',
                'Copy the App ID and App secret (App settings → Basic) here.',
            ]],
            'meetings.zoom.zoom' => ['link' => 'https://marketplace.zoom.us/develop/create', 'link_label' => 'Zoom App Marketplace → Develop', 'steps' => [
                'In the Zoom App Marketplace, create a General app (user-managed).',
                'Add the redirect URL below as the OAuth redirect and allow list URL, and add the meeting:write scope.',
                'Copy the Client ID and Client Secret here.',
            ]],
        ];
    }

    /** @return list<array{label: string, value: string}> addresses to paste into the provider */
    private static function paste(string $channel, string $driver): array
    {
        $url = fn (string $name, array $params = []) => Route::has($name) ? route($name, $params) : null;
        // Until a webhook token is saved, the addresses show where it goes; save one first, then copy them.
        $token = (string) (ProviderSetting::query()->find($channel)?->settings['webhook_token'] ?? '') ?: self::TOKEN_PLACEHOLDER;
        $items = match ("{$channel}.{$driver}") {
            'whatsapp.meta' => [['Callback URL', $url('webhooks.meta')], ['Verify token', 'the one you typed in “Webhook verify token” here']],
            'sms.twilio' => [['Status callback URL', $url('webhooks.twilio')]],
            'payments.paystack.paystack' => [['Webhook URL', $url('webhooks.paystack')]],
            'ussd.africastalking' => [['USSD callback URL', $url('webhooks.ussd', ['provider' => 'africastalking', 'token' => $token])], ['SMS incoming messages URL', $url('webhooks.sms-booking', ['token' => $token])]],
            'voice.africastalking' => [['Voice callback URL', $url('webhooks.voice', ['token' => $token])]],
            'meetings.google.google' => [['Authorised redirect URI', $url('bookings.video.callback', ['provider' => 'google'])]],
            'domains.cloudflare.cloudflare' => [['Name owners point their domain at (CNAME)', (string) config('wurk.custom_domains.target')], ['Fallback origin', (string) config('wurk.custom_domains.origin')]],
            'meetings.zoom.zoom' => [['OAuth redirect URL', $url('bookings.video.callback', ['provider' => 'zoom'])]],
            'google.business.google' => [['Authorised redirect URI', $url('reviews.google.callback')]],
            'social.meta.meta' => [['Valid OAuth redirect URI', $url('social.callback')]],
            default => [],
        };

        return array_values(array_map(fn (array $i) => ['label' => $i[0], 'value' => (string) $i[1]], array_filter($items, fn (array $i) => $i[1] !== null)));
    }
}
