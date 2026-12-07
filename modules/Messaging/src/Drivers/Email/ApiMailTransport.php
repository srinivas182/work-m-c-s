<?php

declare(strict_types=1);

namespace Wurk\Messaging\Drivers\Email;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Message;
use Symfony\Component\Mime\MessageConverter;

/**
 * Sends email through a provider's HTTP API instead of SMTP (Sprint 91): Brevo, SendGrid, Mailgun, Postmark and
 * Resend. It works over HTTPS (port 443), where SMTP ports are often blocked, and each provider reports bounces against
 * the message ID it returns. Every Laravel Mailable works unchanged, attachments (invoices, receipts) included.
 */
final class ApiMailTransport extends AbstractTransport
{
    public const PROVIDERS = ['brevo', 'sendgrid', 'mailgun', 'postmark', 'resend'];

    /**
     * @param  array<string, string>  $credentials
     * @param  array<string, string>  $settings
     */
    public function __construct(private readonly string $provider, private readonly array $credentials, private readonly array $settings)
    {
        parent::__construct();
    }

    public function __toString(): string
    {
        return 'wurk-api+'.$this->provider;
    }

    protected function doSend(SentMessage $message): void
    {
        $original = $message->getOriginalMessage();
        if (! $original instanceof Message) {
            throw new TransportException('Only structured emails can be sent through a provider API.');
        }
        $email = MessageConverter::toEmail($original);
        $envelope = $message->getEnvelope();
        $from = $envelope->getSender();
        $all = array_map(fn (Address $a) => $a->getAddress(), $envelope->getRecipients());
        $cc = array_values(array_filter($email->getCc(), fn (Address $a) => in_array($a->getAddress(), $all, true)));
        $bcc = array_values(array_filter($email->getBcc(), fn (Address $a) => in_array($a->getAddress(), $all, true)));
        $copied = array_map(fn (Address $a) => $a->getAddress(), [...$cc, ...$bcc]);
        $to = array_values(array_filter($envelope->getRecipients(), fn (Address $a) => ! in_array($a->getAddress(), $copied, true)));
        $from = $email->getFrom()[0] ?? $from;

        try {
            $response = match ($this->provider) {
                'brevo' => $this->brevo($email, $from, $to, $cc, $bcc),
                'sendgrid' => $this->sendgrid($email, $from, $to, $cc, $bcc),
                'mailgun' => $this->mailgun($email, $from, $to, $cc, $bcc),
                'postmark' => $this->postmark($email, $from, $to, $cc, $bcc),
                'resend' => $this->resend($email, $from, $to, $cc, $bcc),
                default => throw new TransportException("Unknown email provider {$this->provider}."),
            };
        } catch (ConnectionException $e) {
            throw new TransportException(ucfirst($this->provider).' unreachable: '.$e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            throw new TransportException(ucfirst($this->provider).': '.self::error($response));
        }
        $id = (string) ($response->json('messageId') ?? $response->json('id') ?? $response->json('MessageID') ?? $response->header('X-Message-Id'));
        if ($id !== '') {
            $message->setMessageId($id);
        }
    }

    /** What the provider said went wrong, in its own words where it gives them. */
    public static function error(Response $response): string
    {
        $json = $response->json();
        $said = is_array($json) ? ($json['message'] ?? $json['Message'] ?? $json['errors'][0]['message'] ?? $json['error']['message'] ?? $json['error'] ?? null) : null;

        return is_string($said) && $said !== '' ? $said : 'HTTP '.$response->status();
    }

    private function http(): PendingRequest
    {
        return Http::timeout(15)->acceptJson();
    }

    private function key(): string
    {
        return (string) ($this->credentials['api_key'] ?? '');
    }

    /** "Name <email>", as Postmark, Resend and Mailgun take addresses. */
    private static function named(Address $a): string
    {
        return $a->toString();
    }

    /**
     * @param  list<Address>  $to
     * @param  list<Address>  $cc
     * @param  list<Address>  $bcc
     */
    private function brevo(Email $email, Address $from, array $to, array $cc, array $bcc): Response
    {
        $people = fn (array $list) => array_map(fn (Address $a) => array_filter(['email' => $a->getAddress(), 'name' => $a->getName()]), $list);

        return $this->http()->withHeaders(['api-key' => $this->key()])->post('https://api.brevo.com/v3/smtp/email', array_filter([
            'sender' => array_filter(['email' => $from->getAddress(), 'name' => $from->getName()]),
            'to' => $people($to), 'cc' => $people($cc), 'bcc' => $people($bcc),
            'replyTo' => ($r = $email->getReplyTo()[0] ?? null) === null ? null : array_filter(['email' => $r->getAddress(), 'name' => $r->getName()]),
            'subject' => (string) $email->getSubject(),
            'textContent' => self::text($email), 'htmlContent' => self::html($email),
            'attachment' => array_map(fn (array $f) => ['name' => $f['name'], 'content' => $f['content']], self::attachments($email)),
        ], fn ($v) => $v !== null && $v !== []));
    }

    /**
     * @param  list<Address>  $to
     * @param  list<Address>  $cc
     * @param  list<Address>  $bcc
     */
    private function sendgrid(Email $email, Address $from, array $to, array $cc, array $bcc): Response
    {
        $people = fn (array $list) => array_map(fn (Address $a) => array_filter(['email' => $a->getAddress(), 'name' => $a->getName()]), $list);
        $content = array_values(array_filter([
            self::text($email) === null ? null : ['type' => 'text/plain', 'value' => self::text($email)],
            self::html($email) === null ? null : ['type' => 'text/html', 'value' => self::html($email)],
        ]));

        return $this->http()->withToken($this->key())->post('https://api.sendgrid.com/v3/mail/send', array_filter([
            'personalizations' => [array_filter(['to' => $people($to), 'cc' => $people($cc), 'bcc' => $people($bcc)])],
            'from' => array_filter(['email' => $from->getAddress(), 'name' => $from->getName()]),
            'reply_to' => ($r = $email->getReplyTo()[0] ?? null) === null ? null : array_filter(['email' => $r->getAddress(), 'name' => $r->getName()]),
            'subject' => (string) $email->getSubject(),
            'content' => $content,
            'attachments' => array_map(fn (array $f) => ['content' => $f['content'], 'filename' => $f['name'], 'type' => $f['type'], 'disposition' => 'attachment'], self::attachments($email)),
        ], fn ($v) => $v !== null && $v !== []));
    }

    /**
     * @param  list<Address>  $to
     * @param  list<Address>  $cc
     * @param  list<Address>  $bcc
     */
    private function mailgun(Email $email, Address $from, array $to, array $cc, array $bcc): Response
    {
        $domain = trim((string) ($this->settings['domain'] ?? ''));
        if ($domain === '') {
            throw new TransportException('Mailgun: add your sending domain in the provider settings.');
        }
        $host = ($this->settings['region'] ?? '') === 'eu' ? 'https://api.eu.mailgun.net' : 'https://api.mailgun.net';
        $request = Http::timeout(15)->acceptJson()->withBasicAuth('api', $this->key())->asMultipart();
        foreach (self::attachments($email) as $f) {
            $request = $request->attach('attachment', (string) base64_decode($f['content'], true), $f['name']);
        }
        $fields = array_filter([
            'from' => self::named($from),
            'to' => implode(',', array_map(self::named(...), $to)),
            'cc' => implode(',', array_map(self::named(...), $cc)),
            'bcc' => implode(',', array_map(self::named(...), $bcc)),
            'subject' => (string) $email->getSubject(),
            'text' => self::text($email), 'html' => self::html($email),
            'h:Reply-To' => ($r = $email->getReplyTo()[0] ?? null) === null ? null : self::named($r),
        ], fn ($v) => $v !== null && $v !== '');

        return $request->post("{$host}/v3/{$domain}/messages", $fields);
    }

    /**
     * @param  list<Address>  $to
     * @param  list<Address>  $cc
     * @param  list<Address>  $bcc
     */
    private function postmark(Email $email, Address $from, array $to, array $cc, array $bcc): Response
    {
        return $this->http()->withHeaders(['X-Postmark-Server-Token' => $this->key()])->post('https://api.postmarkapp.com/email', array_filter([
            'From' => self::named($from),
            'To' => implode(',', array_map(self::named(...), $to)),
            'Cc' => implode(',', array_map(self::named(...), $cc)),
            'Bcc' => implode(',', array_map(self::named(...), $bcc)),
            'ReplyTo' => ($r = $email->getReplyTo()[0] ?? null) === null ? null : self::named($r),
            'Subject' => (string) $email->getSubject(),
            'TextBody' => self::text($email), 'HtmlBody' => self::html($email),
            'MessageStream' => ($this->settings['stream'] ?? '') ?: 'outbound',
            'Attachments' => array_map(fn (array $f) => ['Name' => $f['name'], 'Content' => $f['content'], 'ContentType' => $f['type']], self::attachments($email)),
        ], fn ($v) => $v !== null && $v !== '' && $v !== []));
    }

    /**
     * @param  list<Address>  $to
     * @param  list<Address>  $cc
     * @param  list<Address>  $bcc
     */
    private function resend(Email $email, Address $from, array $to, array $cc, array $bcc): Response
    {
        return $this->http()->withToken($this->key())->post('https://api.resend.com/emails', array_filter([
            'from' => self::named($from),
            'to' => array_map(fn (Address $a) => $a->getAddress(), $to),
            'cc' => array_map(fn (Address $a) => $a->getAddress(), $cc),
            'bcc' => array_map(fn (Address $a) => $a->getAddress(), $bcc),
            'reply_to' => ($r = $email->getReplyTo()[0] ?? null) === null ? null : $r->getAddress(),
            'subject' => (string) $email->getSubject(),
            'text' => self::text($email), 'html' => self::html($email),
            'attachments' => array_map(fn (array $f) => ['filename' => $f['name'], 'content' => $f['content']], self::attachments($email)),
        ], fn ($v) => $v !== null && $v !== [] && $v !== ''));
    }

    private static function text(Email $email): ?string
    {
        return self::body($email->getTextBody());
    }

    private static function html(Email $email): ?string
    {
        return self::body($email->getHtmlBody());
    }

    /** @param  string|resource|null  $body */
    private static function body(mixed $body): ?string
    {
        if (is_resource($body)) {
            $body = stream_get_contents($body);
        }

        return is_string($body) && $body !== '' ? $body : null;
    }

    /** @return list<array{name: string, type: string, content: string}> content base64-encoded */
    private static function attachments(Email $email): array
    {
        $files = [];
        foreach ($email->getAttachments() as $i => $part) {
            $files[] = [
                'name' => (string) ($part->getFilename() ?? 'attachment-'.($i + 1)),
                'type' => $part->getMediaType().'/'.$part->getMediaSubtype(),
                'content' => base64_encode($part->getBody()),
            ];
        }

        return $files;
    }
}
