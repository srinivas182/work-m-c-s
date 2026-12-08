<?php

declare(strict_types=1);

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Http\Client\Request;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Support\InteractsWithIdentity;
use Wurk\Messaging\Models\ProviderSetting;
use Wurk\Messaging\Support\MailConfigurator;
use Wurk\Messaging\Support\ProviderSettings;

uses(InteractsWithIdentity::class);

/*
 * Sprint 91: WURK's email can go through a provider's HTTP API (Brevo, SendGrid, Mailgun, Postmark, Resend) or Amazon
 * SES, as well as SMTP. Every email WURK sends works unchanged, attachments included.
 */

function useEmail(string $driver, array $credentials, array $settings = []): void
{
    app(ProviderSettings::class)->save('email', $driver, $credentials, ['from_address' => 'hello@wurk.co.za', 'from_name' => 'WURK', ...$settings], true, null);
    app(MailConfigurator::class)->applyActive();
}

function sendInvoiceEmail(): void
{
    Mail::send([], [], fn (Message $m) => $m->to('thandi@example.com', 'Thandi')->cc('books@example.com')->replyTo('glow@example.com')
        ->subject('Your invoice')->text('Thanks for your business.')->html('<p>Thanks for your business.</p>')
        ->attachData('%PDF-1.4 invoice', 'INV-0001.pdf', ['mime' => 'application/pdf']));
}

it('sends through Brevo’s API with the sender, recipients, both bodies and the attachment', function () {
    Http::fake(['api.brevo.com/*' => Http::response(['messageId' => '<abc@smtp-relay.brevo.com>'], 201)]);
    useEmail('brevo', ['api_key' => 'xkeysib-1']);

    sendInvoiceEmail();

    Http::assertSent(fn (Request $r) => $r->url() === 'https://api.brevo.com/v3/smtp/email' && $r->header('api-key') === ['xkeysib-1']
        && $r['sender'] === ['email' => 'hello@wurk.co.za', 'name' => 'WURK']
        && $r['to'] === [['email' => 'thandi@example.com', 'name' => 'Thandi']] && $r['cc'] === [['email' => 'books@example.com']]
        && $r['replyTo'] === ['email' => 'glow@example.com'] && $r['subject'] === 'Your invoice'
        && $r['textContent'] === 'Thanks for your business.' && $r['htmlContent'] === '<p>Thanks for your business.</p>'
        && $r['attachment'] === [['name' => 'INV-0001.pdf', 'content' => base64_encode('%PDF-1.4 invoice')]]);
});

it('sends through SendGrid, Postmark and Resend in each one’s own shape', function () {
    Http::fake([
        'api.sendgrid.com/*' => Http::response(null, 202, ['X-Message-Id' => 'sg-1']),
        'api.postmarkapp.com/*' => Http::response(['MessageID' => 'pm-1', 'ErrorCode' => 0]),
        'api.resend.com/*' => Http::response(['id' => 're-1']),
    ]);

    useEmail('sendgrid', ['api_key' => 'SG.key']);
    sendInvoiceEmail();
    Http::assertSent(fn (Request $r) => str_contains($r->url(), 'sendgrid') && $r->header('Authorization') === ['Bearer SG.key']
        && $r['personalizations'][0]['to'] === [['email' => 'thandi@example.com', 'name' => 'Thandi']]
        && $r['content'][0] === ['type' => 'text/plain', 'value' => 'Thanks for your business.']
        && $r['attachments'][0]['filename'] === 'INV-0001.pdf' && $r['attachments'][0]['type'] === 'application/pdf');

    useEmail('postmark', ['api_key' => 'pm-token']);
    sendInvoiceEmail();
    Http::assertSent(fn (Request $r) => str_contains($r->url(), 'postmarkapp') && $r->header('X-Postmark-Server-Token') === ['pm-token']
        && $r['From'] === '"WURK" <hello@wurk.co.za>' && $r['To'] === '"Thandi" <thandi@example.com>' && $r['MessageStream'] === 'outbound'
        && $r['Attachments'][0]['Name'] === 'INV-0001.pdf');

    useEmail('resend', ['api_key' => 're_key']);
    sendInvoiceEmail();
    Http::assertSent(fn (Request $r) => str_contains($r->url(), 'api.resend.com/emails') && $r->header('Authorization') === ['Bearer re_key']
        && $r['to'] === ['thandi@example.com'] && $r['cc'] === ['books@example.com'] && $r['reply_to'] === 'glow@example.com'
        && $r['attachments'][0]['filename'] === 'INV-0001.pdf');
});

it('sends through Mailgun to the domain and region set, as a form with the file attached', function () {
    Http::fake(['api.eu.mailgun.net/*' => Http::response(['id' => '<mg-1>', 'message' => 'Queued. Thank you.'])]);
    useEmail('mailgun', ['api_key' => 'mg-key'], ['domain' => 'mg.wurk.co.za', 'region' => 'eu']);

    sendInvoiceEmail();

    Http::assertSent(function (Request $r) {
        $parts = collect($r->data())->keyBy('name');

        return $r->url() === 'https://api.eu.mailgun.net/v3/mg.wurk.co.za/messages' && $r->header('Authorization') === ['Basic '.base64_encode('api:mg-key')]
            && $parts['from']['contents'] === '"WURK" <hello@wurk.co.za>' && $parts['to']['contents'] === '"Thandi" <thandi@example.com>'
            && $parts['attachment']['filename'] === 'INV-0001.pdf' && $parts['attachment']['contents'] === '%PDF-1.4 invoice';
    });
});

it('says what the provider said when it refuses, on the Test button too', function () {
    Http::fake(['api.brevo.com/*' => Http::response(['code' => 'unauthorized', 'message' => 'Key not found'], 401)]);
    $admin = $this->staffWithRole('super-admin', 'admin@wurk.co.za');
    app(ProviderSettings::class)->save('email', 'brevo', ['api_key' => 'wrong'], ['from_address' => 'hello@wurk.co.za'], false, null);

    $this->actingAs($admin)->post($this->admin('/providers/email/test'), ['to' => 'admin@wurk.co.za'])
        ->assertSessionHas('status', 'Test failed: Email: Brevo: Key not found');
    expect(ProviderSetting::query()->find('email'))->last_test_ok->toBeFalse()->active->toBeFalse();
});

it('points the mailer at Amazon SES or SMTP as chosen', function () {
    useEmail('ses', ['access_key_id' => 'AKIA1', 'secret_access_key' => 'secret'], ['region' => 'eu-west-1']);
    expect(config('mail.default'))->toBe('ses-v2')->and(config('services.ses'))->toBe(['key' => 'AKIA1', 'secret' => 'secret', 'region' => 'eu-west-1']);

    useEmail('smtp', ['username' => 'u', 'password' => 'p'], ['host' => 'smtp-relay.brevo.com', 'port' => '587']);
    expect(config('mail.default'))->toBe('smtp')->and(config('mail.mailers.smtp.host'))->toBe('smtp-relay.brevo.com')
        ->and(config('mail.from.address'))->toBe('hello@wurk.co.za');
});

it('also copies every email to Mailpit when asked — and a made-up address Brevo refuses still lands there (Sprint 100)', function () {
    config(['mail.mailers.mailpit' => ['transport' => 'array']]);
    $mailpit = fn () => app('mail.manager')->mailer('mailpit')->getSymfonyTransport()->messages();
    Http::fake(['api.brevo.com/*' => Http::sequence()
        ->push(['messageId' => '<1@brevo>'], 201)
        ->push(['code' => 'invalid_parameter', 'message' => 'email is not valid'], 400)]);
    Exceptions::fake();
    useEmail('brevo', ['api_key' => 'xkeysib-1'], ['copy_to_mailpit' => '1']);

    sendInvoiceEmail();
    Http::assertSentCount(1);
    expect($mailpit())->toHaveCount(1)->and($mailpit()->first()->getOriginalMessage()->getSubject())->toBe('Your invoice');

    Mail::raw('Your code is 123456', fn (Message $m) => $m->to('nobody@dummy.test')->subject('Your code')); // Brevo refuses it
    expect($mailpit())->toHaveCount(2);
    Http::assertSentCount(2);
    expect(collect(app(ExceptionHandler::class)->reported())->contains(fn ($e) => str_contains($e->getMessage(), 'Brevo: email is not valid')))->toBeTrue(); // told to Watchtower
});

it('sends only through the provider when the copy is off', function () {
    config(['mail.mailers.mailpit' => ['transport' => 'array']]);
    Http::fake(['api.brevo.com/*' => Http::response(['messageId' => '<1@brevo>'], 201)]);
    useEmail('brevo', ['api_key' => 'xkeysib-1']);

    sendInvoiceEmail();
    expect(app('mail.manager')->mailer('mailpit')->getSymfonyTransport()->messages())->toHaveCount(0)
        ->and(config('mail.default'))->toBe('wurk-api');
});

it('copies to Mailpit by default on the test server, unless turned off with 0 (Sprint 101)', function () {
    config(['mail.mailers.mailpit' => ['transport' => 'array', 'host' => 'mailpit']]);
    Http::fake(['api.brevo.com/*' => Http::response(['messageId' => '<1@brevo>'], 201)]);
    useEmail('brevo', ['api_key' => 'xkeysib-1']);
    expect(config('mail.default'))->toBe('wurk-copy');

    useEmail('brevo', ['api_key' => 'xkeysib-1'], ['copy_to_mailpit' => '0']);
    expect(config('mail.default'))->toBe('wurk-api');
});

it('keeps the email provider out of the cached settings, so a change in Admin takes effect without a restart (Sprint 101)', function () {
    $argv = $_SERVER['argv'] ?? null;
    $_SERVER['argv'] = ['artisan', 'optimize'];
    try {
        useEmail('brevo', ['api_key' => 'xkeysib-secret']);
        expect(config('mail.default'))->toBe('array')
            ->and(json_encode(config('mail.mailers')))->not->toContain('xkeysib-secret');
    } finally {
        $_SERVER['argv'] = $argv;
    }
});

it('goes back to the server’s own mail settings when the provider is switched off, without a restart (Sprint 101)', function () {
    Http::fake(['api.brevo.com/*' => Http::response(['messageId' => '<1@brevo>'], 201)]);
    useEmail('brevo', ['api_key' => 'xkeysib-1']);
    expect(config('mail.default'))->toBe('wurk-api');

    ProviderSetting::query()->where('channel', 'email')->update(['active' => false]);
    dispatch(fn () => null); // any queued job (the test queue runs them at once)
    expect(config('mail.default'))->toBe('array');
});
