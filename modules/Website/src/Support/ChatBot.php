<?php

declare(strict_types=1);

namespace Wurk\Website\Support;

use Illuminate\Support\Facades\Mail;
use Wurk\Crm\Contracts\ContactBook;
use Wurk\Crm\Contracts\LeadBook;
use Wurk\Messaging\Contracts\MessageTemplates;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Platform\Money\Money;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Mail\ChatHandoffMail;
use Wurk\Website\Models\ChatAnswer;
use Wurk\Website\Models\ChatHandoff;
use Wurk\Website\Models\Site;

/**
 * The rule-based chatbot (no AI): ready-made answers from what WURK knows about the business (SiteFacts), which
 * follow the facts until the owner rewrites them, plus the owner's own buttons and keyword answers.
 */
final readonly class ChatBot
{
    /** Ready-made answers, in order: [fact, button label, keywords]. */
    private const READY = [
        ['hours', 'Opening hours', 'open, opening, hours, time, times, close, closing, today'],
        ['services', 'Prices', 'price, prices, cost, costs, how much, rate, rates, fee, fees, services'],
        ['address', 'Where are you?', 'where, address, location, directions, find you, map, parking'],
        ['phone', 'Call us', 'call, phone, number, contact, speak, talk'],
        ['whatsapp', 'WhatsApp us', 'whatsapp, message, text, chat'],
    ];

    public function __construct(private SiteFacts $facts, private TenantContext $context) {}

    /** The optional "We got your message" email (decision C, Sprint 12.5): standard wording. */
    public const AUTO_REPLY = [
        'group' => 'Forms and chat', 'label' => '“We got your message” auto-reply', 'placeholders' => ['client', 'business', 'reply'], 'required' => [],
        'subject' => 'We got your message — {business}', 'text' => 'Hi {client}, thanks for getting in touch with {business}. {reply}',
        'sample' => ['client' => 'Thandi', 'business' => 'Glow Salon', 'reply' => 'We’ll get back to you as soon as we can.'], 'channels' => ['email'], 'optional' => true,
    ];

    /** Send the auto-reply if the business switched it on and the person gave an email (never SMS: credits unasked). */
    public function autoReply(?string $email, string $name, string $business): void
    {
        $t = app(MessageTemplates::class);
        if ($email === null || $email === '' || ! $t->enabled('reply.received')) {
            return;
        }
        $t->email('reply.received', $email, ['client' => $name, 'business' => $business, 'reply' => $this->replyTime()]);
    }

    /** @return array{enabled: bool, greeting: string, fallback: string, hidden: list<string>, leads: bool} */
    public function settings(): array
    {
        $c = (array) (Site::query()->first()?->settings['chat'] ?? []);

        return [
            'enabled' => (bool) ($c['enabled'] ?? true), // on for every website until the owner switches it off (Sprint 28.5)
            'greeting' => (string) ($c['greeting'] ?? 'Hi! How can we help? Tap a question or type your own.'),
            'fallback' => (string) ($c['fallback'] ?? 'I’m not sure about that one — would you like someone to get back to you?'),
            'hidden' => array_values(array_map('strval', (array) ($c['hidden'] ?? []))),
            'leads' => (bool) ($c['leads'] ?? true),
        ];
    }

    /** Whether visitors see the chat: switched on by the owner and included in the business's package (Sprint 28.2). */
    public function live(): bool
    {
        return $this->settings()['enabled'] && app(Entitlements::class)->entitled(app(TenantContext::class)->id(), 'chatbot');
    }

    /** Create the ready-made answers the first time (only for facts the business has). */
    public function ensureReady(): void
    {
        if (ChatAnswer::query()->exists()) {
            return;
        }
        $facts = $this->facts->collect();
        $position = 0;
        foreach (self::READY as [$fact, $label, $keywords]) {
            $text = $this->factAnswer($fact, $facts);
            if ($text === null) {
                continue;
            }
            ChatAnswer::query()->create(['kind' => 'button', 'label' => $label, 'keywords' => $keywords, 'answer' => $text, 'fact' => $fact,
                ...$this->factLink($fact, $facts), 'position' => $position++]);
        }
    }

    /**
     * What the website's chat loads: the greeting, buttons, keyword answers and reply time. Ready-made answers the
     * owner hasn't rewritten are re-written from today's facts; an answer whose fact is gone is left out.
     *
     * @return array{greeting: string, fallback: string, hidden: list<string>, buttons: list<array{label: string, answer: string, link: array{kind: string, href: string}|null}>, keywords: list<array{words: list<string>, answer: string, link: array{kind: string, href: string}|null}>, reply: string}
     */
    public function publicConfig(): array
    {
        $s = $this->settings();
        $facts = $this->facts->collect();
        $buttons = $keywords = [];
        foreach (ChatAnswer::query()->orderBy('position')->get() as $a) {
            $answer = $a->fact !== null && ! $a->edited ? $this->factAnswer($a->fact, $facts) : $a->answer;
            if ($answer === null) {
                continue;
            }
            $link = $this->href($a->fact !== null && ! $a->edited ? $this->factLink($a->fact, $facts) : ['link_kind' => $a->link_kind, 'link_target' => $a->link_target], $facts);
            if ($a->kind === 'button' && $a->label !== null && $a->label !== '') {
                $buttons[] = ['label' => $a->label, 'answer' => $answer, 'link' => $link];
            }
            $words = array_values(array_filter(array_map(fn ($w) => mb_strtolower(trim($w)), explode(',', (string) $a->keywords))));
            if ($words !== []) {
                $keywords[] = ['words' => $words, 'answer' => $answer, 'link' => $link];
            }
        }

        // Sprint 107: "Can I book…?" and "Where's my car?" got "I'm not sure" from the rule-based chat. They now lead to
        // the booking page and Track my job (the owner's own answers still win: they come first).
        if (is_string($facts['book_path'] ?? null) && $facts['book_path'] !== '') {
            $keywords[] = ['words' => self::BOOK_WORDS, 'answer' => 'You can book online: choose a service and a time that suits you.', 'link' => ['kind' => 'page', 'href' => $facts['book_path']]];
        }
        if (app(Entitlements::class)->entitled($this->context->id(), 'jobs')) {
            $keywords[] = ['words' => self::TRACK_WORDS, 'answer' => 'You can follow your job online: enter your job number and the last 4 digits of your phone number.', 'link' => ['kind' => 'page', 'href' => '/track']];
        }

        return ['greeting' => $s['greeting'], 'fallback' => $s['fallback'], 'hidden' => $s['hidden'], 'buttons' => $buttons, 'keywords' => $keywords, 'reply' => $this->replyTime($facts)];
    }

    /** Words that lead to the booking page (Sprint 107). */
    public const BOOK_WORDS = ['book', 'booking', 'appointment', 'reserve', 'slot', 'available', 'availability'];

    /** Words that lead to Track my job (Sprint 107): two-word ones outscore "where" (the address). */
    public const TRACK_WORDS = ['my car', 'my job', 'job number', 'track', 'status', 'ready', 'where s my', 'my vehicle', 'my order', 'collect'];

    /**
     * Decision C: confirmed hours if the site has them; otherwise "as soon as we can".
     *
     * @param  array<string, mixed>|null  $facts
     */
    public function replyTime(?array $facts = null): string
    {
        $hours = ($facts ?? $this->facts->collect())['hours'];

        return $hours === null || $hours === []
            ? 'We’ll get back to you as soon as we can.'
            : 'We’ll get back to you during our opening hours ('.implode(', ', array_map(fn ($h) => $h['opens'].'–'.$h['closes'], $hours)).').';
    }

    /** @param array<string, mixed> $facts */
    public function factAnswer(string $fact, array $facts): ?string
    {
        $c = (array) $facts['contact'];

        return match ($fact) {
            'hours' => empty($facts['hours']) ? null : 'We’re open '.implode(', ', array_map(fn ($h) => $h['opens'].'–'.$h['closes'], (array) $facts['hours'])).'.',
            'services' => empty($facts['services']) ? null : implode("\n", array_map(fn ($sv) => $sv['name'].': '.($sv['from'] ? 'from ' : '').Money::short((int) $sv['price']), array_slice((array) $facts['services'], 0, 8))),
            'address' => ($c['address'] ?? '') === '' ? null : 'You’ll find us at '.$c['address'].'.',
            'phone' => ($c['phone'] ?? '') === '' ? null : 'Call us on '.$c['phone'].'.',
            'whatsapp' => ($c['whatsapp'] ?? '') === '' ? null : 'Send us a WhatsApp on '.$c['whatsapp'].'.',
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $facts
     * @return array{link_kind: string, link_target: string|null}
     */
    private function factLink(string $fact, array $facts): array
    {
        return ['link_kind' => match ($fact) {
            'address' => 'map', 'phone' => 'call', 'whatsapp' => 'whatsapp', default => 'none'
        }, 'link_target' => null];
    }

    /**
     * @param  array{link_kind: string, link_target: string|null}  $link
     * @param  array<string, mixed>  $facts
     * @return array{kind: string, href: string}|null
     */
    private function href(array $link, array $facts): ?array
    {
        $c = (array) $facts['contact'];
        $digits = fn (string $n) => preg_replace('/\D+/', '', str_starts_with(trim($n), '0') ? '27'.substr(trim($n), 1) : $n);
        $href = match ($link['link_kind']) {
            'call' => ($c['phone'] ?? '') === '' ? null : 'tel:'.preg_replace('/[^\d+]/', '', (string) $c['phone']),
            'whatsapp' => ($c['whatsapp'] ?? '') === '' ? null : 'https://wa.me/'.$digits((string) $c['whatsapp']),
            'map' => ($c['address'] ?? '') === '' ? null : 'https://www.google.com/maps/search/?api=1&query='.rawurlencode((string) $c['address']),
            'email' => ($c['email'] ?? '') === '' ? null : 'mailto:'.$c['email'],
            'page' => in_array($link['link_target'], array_column((array) $facts['pages'], 'path'), true) ? (string) $link['link_target'] : null, // only the site's own pages
            default => null,
        };

        return $href === null ? null : ['kind' => $link['link_kind'], 'href' => $href];
    }

    /**
     * A visitor asks for a person (the rule-based chat's form, or the AI receptionist's "hand_over"): the chat is
     * stored with the contact (and a lead if the owner wants them), the optional auto-reply goes out, and the owner is
     * emailed. Returns when they can expect a reply.
     *
     * @param  array{name: string, phone?: string|null, email?: string|null, message?: string|null}  $data
     * @param  list<array{from: string, text: string}>  $transcript
     */
    public function handOff(array $data, array $transcript, string $ipHash, bool $news): string
    {
        $chat = ChatHandoff::query()->create([
            'name' => $data['name'], 'phone' => $data['phone'] ?? null, 'email' => isset($data['email']) ? mb_strtolower((string) $data['email']) : null,
            'message' => $data['message'] ?? null, 'transcript' => $transcript, 'marketing_consent_at' => $news ? now() : null,
            'ip_hash' => $ipHash, 'created_at' => now(),
        ]);
        $contact = app(ContactBook::class)->remember($data['name'], $data['phone'] ?? null, $data['email'] ?? null, 'chat', $chat->id, null, 'Website chat', $news ? 'Website chat' : null);
        $lead = $this->settings()['leads']
            ? app(LeadBook::class)->open($contact, 'Chat: '.$data['name'], 'chat', null, null, ($data['message'] ?? '') !== '' ? $data['message'] : null)
            : null;
        $chat->update(['contact_id' => $contact, 'lead_id' => $lead]);
        $business = app(TenantContext::class)->current()->displayName();
        $this->autoReply($data['email'] ?? null, $data['name'], $business); // optional
        // 28.5: the phones of the people who answer chats buzz too (free; the evening WhatsApp summary also lists it).
        app(PushNotifications::class)->notify('chat', 'New message from your website', trim($data['name'].' · Website chat'),
            route('tenant.website.chats'), 'website.edit');
        $notify = Site::query()->first()?->settings['enquiry_email'] ?? null;
        if (is_string($notify) && $notify !== '') {
            Mail::to($notify)->send(new ChatHandoffMail($business, [
                'name' => (string) $data['name'], 'phone' => $data['phone'] ?? null, 'email' => $data['email'] ?? null, 'message' => $data['message'] ?? null,
                'transcript' => array_values(array_map(fn (array $l) => ['from' => (string) $l['from'], 'text' => (string) $l['text']], $transcript)),
            ]));
        }

        return 'Thanks — '.lcfirst($this->replyTime());
    }
}
