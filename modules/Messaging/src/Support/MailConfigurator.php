<?php

declare(strict_types=1);

namespace Wurk\Messaging\Support;

use Illuminate\Mail\MailManager;
use Wurk\Messaging\Drivers\Email\ApiMailTransport;
use Wurk\Messaging\Models\ProviderSetting;

/**
 * Points Laravel's mailer at the active email provider: SMTP (any provider), a provider's HTTP API (Sprint 91: Brevo,
 * SendGrid, Mailgun, Postmark, Resend), or Amazon SES through its API.
 */
final readonly class MailConfigurator
{
    public function __construct(private ProviderSettings $providers, private MailManager $mail) {}

    public function applyActive(): void
    {
        // Sprint 101: never while the settings cache is built (`optimize` at container start). The provider and its key
        // would be baked into the cache file, so switching it off or changing it in Admin did nothing until a restart.
        if (app()->runningConsoleCommand('config:cache', 'optimize')) {
            return;
        }
        // Sprint 101: remember the server's own mail settings, so switching the provider off goes back to them in a
        // long-running process (the queue worker re-applies before every job).
        if (! app()->bound('wurk.mail.server')) {
            app()->instance('wurk.mail.server', ['default' => config('mail.default'), 'from' => config('mail.from')]);
        }
        $active = $this->providers->active('email');
        if ($active !== null) {
            $this->apply($active);

            return;
        }
        /** @var array{default: mixed, from: mixed} $server */
        $server = app('wurk.mail.server');
        if (config('mail.default') !== $server['default']) {
            config(['mail.default' => $server['default'], 'mail.from' => $server['from']]);
            $this->mail->forgetMailers();
        }
    }

    public function apply(ProviderSetting $setting): void
    {
        $this->applyProvider($setting);
        // Sprint 100 (test servers): also a copy of every email in the server's own mailbox (Mailpit).
        if ($this->copyToMailpit((string) ($setting->settings['copy_to_mailpit'] ?? ''))) {
            $primary = (string) config('mail.default');
            config(['mail.default' => 'wurk-copy', 'mail.mailers.wurk-copy' => ['transport' => 'wurk-copy', 'primary' => $primary, 'copy' => 'mailpit']]);
            $this->mail->purge('wurk-copy');
        }
    }

    private function applyProvider(ProviderSetting $setting): void
    {
        $settings = $setting->settings ?? [];
        $credentials = $setting->credentials ?? [];
        config([
            'mail.from.address' => $settings['from_address'] ?? config('mail.from.address'),
            'mail.from.name' => $settings['from_name'] ?? 'WURK',
        ]);

        if (in_array($setting->driver, ApiMailTransport::PROVIDERS, true)) {
            config(['mail.default' => 'wurk-api', 'mail.mailers.wurk-api' => [
                'transport' => 'wurk-api', 'provider' => $setting->driver, 'credentials' => $credentials, 'settings' => $settings,
            ]]);
            $this->mail->purge('wurk-api');

            return;
        }
        if ($setting->driver === 'ses') {
            config([
                'mail.default' => 'ses-v2', 'mail.mailers.ses-v2' => ['transport' => 'ses-v2'],
                'services.ses' => ['key' => $credentials['access_key_id'] ?? null, 'secret' => $credentials['secret_access_key'] ?? null, 'region' => $settings['region'] ?? 'af-south-1'],
            ]);
            $this->mail->purge('ses-v2');

            return;
        }
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => $settings['host'] ?? 'smtp-relay.brevo.com',
            'mail.mailers.smtp.port' => (int) ($settings['port'] ?? 587),
            'mail.mailers.smtp.username' => $credentials['username'] ?? null,
            'mail.mailers.smtp.password' => $credentials['password'] ?? null,
        ]);
        $this->mail->purge('smtp');
    }

    /** Sprint 101: on by default on the test server (its mail host is the Mailpit container); "0" turns it off. */
    private function copyToMailpit(string $setting): bool
    {
        return $setting === '1' || ($setting !== '0' && config('mail.mailers.mailpit.host') === 'mailpit');
    }
}
