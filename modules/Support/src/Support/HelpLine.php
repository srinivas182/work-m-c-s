<?php

declare(strict_types=1);

namespace Wurk\Support\Support;

use Illuminate\Support\Facades\Cache;
use Throwable;
use Wurk\Ai\Contracts\Ai;
use Wurk\Ai\Contracts\AiUnavailable;
use Wurk\Ai\Contracts\AskWurk;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Identity\Contracts\Accounts;
use Wurk\Messaging\Contracts\WurkWhatsApp;
use Wurk\Platform\Contracts\AssistantRefused;
use Wurk\Platform\Contracts\ExpenseSlips;
use Wurk\Platform\Contracts\SitePhotoUploads;
use Wurk\Platform\I18n\Locales;
use Wurk\Tenancy\Contracts\CurrentTenant;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * The WhatsApp help line (Sprint 25.6, decision H).
 *
 * - Owners and their team message WURK's own WhatsApp number from the mobile number confirmed on their WURK ID.
 *   Ask WURK answers from the help centre, in the language they chose in WURK (Sprint 24), with a link to the article.
 *   Voice notes are transcribed first (Sprint 21).
 * - It never makes changes and never reads the business's figures: those stay in the app, confirmed there.
 * - Each question counts toward Ask WURK's free questions for the month; after that it quotes the credits and asks
 *   for YES before spending them.
 * - "PERSON" hands over to WURK support: a ticket with the conversation attached; support's replies come back on
 *   WhatsApp (and by email).
 * - Someone in more than one business is answered for the one they chose last (BUSINESS switches; 88), else the first
 *   business they joined.
 * - 26.1: someone allowed to give WURK instructions (owners; others when the owner adds the permission) gets the
 *   whole Ask WURK, acting as themselves: questions about the business answered, changes read back and made only
 *   after they tap Yes. Charged at the AI receptionist's rate, up to the daily cap.
 * - 88: the first instructions each month are free. When WURK asks a question, the answers come as buttons (or numbers
 *   to reply). A website change shows its preview link and can be published now or kept as a draft. A photo is a till
 *   slip (read, then added as an expense after Yes) or a picture for the website (added and described, ready to place).
 */
final readonly class HelpLine
{
    /** Words that ask for a person, in the languages WURK speaks. */
    public const PERSON = ['person', 'human', 'agent', 'support', 'talk to a person', 'umuntu', 'mntu', 'persoon', 'motho', 'mtu', 'personne', 'pessoa', 'mutum', 'eniyan'];

    public const YES = ['yes', 'y', 'yebo', 'ewe', 'ja', 'ee', 'ndiyo', 'oui', 'sim', 'eh', 'bẹẹni'];

    public const NO = ['no', 'n', 'cha', 'hayi', 'nee', 'aowa', 'hapana', 'non', 'não', "a'a", 'rara'];

    /** A voice note longer than this (about three minutes) isn't transcribed. */
    public const VOICE_MAX_BYTES = 3_000_000;

    /** How long a "Reply YES to use credits" offer stays open. */
    public const QUOTE_MINUTES = 15;

    /** 88: words that ask to answer for another business. */
    public const BUSINESS = ['business', 'switch', 'businesses', 'switch business', 'change business', 'ibhizinisi', 'besigheid'];

    /** 88: a caption that says the photo is a till slip. */
    public const SLIP_WORDS = '/\b(slip|receipt|till|expense|spent|invoice|bought|paid)\b/i';

    /** WhatsApp reply buttons hold at most this many characters. */
    public const BUTTON_CHARS = 20;

    public function __construct(private Accounts $accounts, private TenantDirectory $tenants, private TenantContext $context, private AskWurk $ask,
        private Ai $ai, private WurkWhatsApp $whatsapp, private Tickets $tickets, private AuditLog $audit) {}

    /** Answers one message to the help line. `$from` is digits only. */
    public function handle(string $from, string $text, ?string $mediaId, ?string $mediaMime, ?string $buttonId = null): void
    {
        $caller = $this->accounts->byVerifiedPhone($from);
        $theirs = $caller === null ? [] : $this->tenants->activeAmong($caller['tenants']);
        $chosen = Cache::get('helpline:business:'.$from);
        $tenant = collect($theirs)->first(fn ($t) => $t->tenantId() === $chosen) ?? ($theirs[0] ?? null);
        if ($caller === null || $tenant === null) {
            // Once a day at most, so a wrong number isn't answered over and over.
            if (Cache::add('helpline:stranger:'.$from, true, now()->addDay())) {
                $this->whatsapp->sendText($from, (string) __('This is WURK’s help line for businesses. Message us from the mobile number on your WURK account (confirmed in your profile), or visit :url.',
                    ['url' => 'https://'.config('wurk.domains.root').'/help']));
            }

            return;
        }
        $lang = Locales::supported((string) $caller['locale']) ? (string) $caller['locale'] : 'en';
        $say = fn (string $line, array $replace = []) => (string) __($line, $replace, $lang);
        // 88: someone in several businesses says which one WURK answers for.
        if (count($theirs) > 1 && $this->switchBusiness($from, $text, $buttonId, $theirs, $say)) {
            return;
        }

        $this->context->run($tenant, function () use ($caller, $from, $text, $mediaId, $mediaMime, $buttonId, $lang, $say): void {
            // "Yes" or "No" to a change WURK read back (26.1): the button, or the word while one is waiting.
            $waiting = Cache::get('helpline:action:'.$from);
            $tapped = preg_match('/^act:(yes|no|draft):([0-9A-Za-z]{26})$/', (string) $buttonId, $b) === 1 ? [$b[1], $b[2]] : null;
            $typed = mb_strtolower(trim($text, " \t\n\r\0\x0B.!?"));
            if ($tapped === null && is_string($waiting) && (in_array($typed, self::YES, true) || in_array($typed, self::NO, true))) {
                $tapped = [in_array($typed, self::YES, true) ? 'yes' : 'no', $waiting];
            }
            if ($tapped !== null) {
                Cache::forget('helpline:action:'.$from);
                if ($tapped[0] === 'yes' || $tapped[0] === 'draft') {
                    $done = $this->ask->confirmFromWhatsApp($caller['id'], $tapped[1], $tapped[0] === 'draft' ? ['mode' => 'draft'] : []);
                    $this->whatsapp->sendText($from, $done['status'] === 'applied' ? '✅ '.$done['message'] : $done['message']);
                } else {
                    $this->ask->cancelFromWhatsApp($caller['id'], $tapped[1]);
                    $this->whatsapp->sendText($from, $say('OK — nothing was changed.'));
                }

                return;
            }
            // 88: a photo — a till slip, or a picture for the website.
            if (($mediaId !== null && str_starts_with((string) $mediaMime, 'image/')) || preg_match('/^photo:(slip|site)$/', (string) $buttonId) === 1) {
                $this->photo($caller['id'], $from, $text, $mediaId, (string) $mediaMime, $buttonId, $lang, $say);

                return;
            }
            // 88: a tap (or the number) answering a question WURK asked.
            $question = $this->chosen($from, $text, $buttonId) ?? trim($text);
            $added = Cache::pull('helpline:photo-added:'.$from);
            if (is_string($added) && $question !== '' && ! in_array(mb_strtolower($question), [...self::YES, ...self::NO], true)) {
                $question = $added.' '.$question; // "I just added a photo (…). Use it on my home page"
            }
            if ($question === '' && $mediaId !== null) {
                $question = $this->listen($mediaId, (string) $mediaMime);
                if ($question === null) {
                    $this->whatsapp->sendText($from, $say('Sorry, I couldn’t listen to that voice note. Please type your question, or send a shorter voice note.'));

                    return;
                }
            }
            if ($question === '') {
                return;
            }
            $word = mb_strtolower(trim($question, " \t\n\r\0\x0B.!?"));

            if (in_array($word, self::PERSON, true)) {
                $this->handOver($caller['id'], $from, $say);

                return;
            }
            $pending = Cache::pull('helpline:quote:'.$from);
            if (! is_string($pending) && mb_strlen(preg_replace('/[\d\s\p{P}]+/u', '', $question) ?? '') < 3) {
                // "1", "ok", "?" — not a question (a summary reply after it closed, say): never spend one on it.
                $this->whatsapp->sendText($from, $say('Ask your question in a few words, or send a voice note.'));

                return;
            }
            if (! is_string($pending) && $this->ask->canInstruct($caller['id'])) {
                $this->instruct($caller['id'], $from, $question, $lang, $say);

                return;
            }
            $accept = false;
            if (is_string($pending) && in_array($word, self::YES, true)) {
                [$question, $accept] = [$pending, true];
            }

            try {
                $result = $this->ask->helpLine($caller['id'], $question, $lang, $accept);
            } catch (Throwable) {
                $result = ['status' => 'failed'];
            }
            $more = $say('Reply PERSON to talk to someone at WURK.');
            $reply = match ($result['status']) {
                'answered' => trim((string) ($result['answer'] ?? ''))
                    .(($url = $result['sources'][0]['url'] ?? null) !== null ? "\n\n".$say('Read more: :url', ['url' => $url]) : '')
                    ."\n\n".$more,
                'quote' => $this->quote($from, $question, (float) ($result['credits'] ?? 0), $say),
                'refused' => trim((string) ($result['message'] ?? ''))."\n\n".$more,
                default => $say('Sorry, I can’t answer right now.').' '.$more,
            };
            $this->whatsapp->sendText($from, $reply);
            $this->audit->record('support.help_line', 'help_line', $this->context->id(), ['status' => $result['status'], 'voice' => $mediaId !== null, 'by' => $caller['id']]);
        });
    }

    /**
     * An owner's instruction (26.1): answered straight away when it's a question; a change is read back with Yes and
     * No buttons, and made only after Yes (within the assistant's confirmation window).
     *
     * @param  callable(string, array<string, string>=): string  $say
     */
    private function instruct(string $identityId, string $from, string $message, string $lang, callable $say): void
    {
        try {
            $r = $this->ask->instruct($identityId, $message, $lang);
        } catch (Throwable) {
            $r = ['status' => 'failed'];
        }
        if ($r['status'] === 'proposed' && isset($r['action'])) {
            $a = $r['action'];
            Cache::put('helpline:action:'.$from, $a['id'], now()->addMinutes(30));
            $body = trim((string) ($r['answer'] ?? ''))."\n\n*".$a['summary']."*\n".implode("\n", array_map(fn (string $c) => '• '.$c, $a['changes']))
                .(($a['preview'] ?? null) !== null ? "\n\n".$say('See it first: :url', ['url' => $a['preview']]) : '') // 88
                ."\n\n".$say(($a['modes'] ?? false) ? 'Publish it now, or keep it as a draft to finish in the app?' : 'Tap Yes to do it.');
            $buttons = ($a['modes'] ?? false)
                ? ['act:yes:'.$a['id'] => $say('Publish now'), 'act:draft:'.$a['id'] => $say('Keep as draft'), 'act:no:'.$a['id'] => $say('Cancel')]
                : ['act:yes:'.$a['id'] => $say('Yes, do it'), 'act:no:'.$a['id'] => $say('No, cancel')];
            if (! $this->whatsapp->sendButtons($from, trim($body), $buttons)) {
                $this->whatsapp->sendText($from, trim($body)."\n".$say('Reply YES to do it, or NO.'));
            }

            return;
        }
        $choices = array_values(array_slice((array) ($r['choices'] ?? []), 0, 5));
        if ($r['status'] === 'answered' && count($choices) >= 2) { // 88: WURK asked a question — answers to tap
            $this->offerChoices($from, trim((string) ($r['answer'] ?? '')), $choices, $say);

            return;
        }
        $this->whatsapp->sendText($from, match ($r['status']) {
            'answered' => trim((string) ($r['answer'] ?? '')).(($url = $r['sources'][0]['url'] ?? null) !== null ? "\n\n".$say('Read more: :url', ['url' => $url]) : ''),
            'refused' => trim((string) ($r['message'] ?? '')),
            default => $say('Sorry, I can’t do that right now. Try again in a minute, or use the app.'),
        });
    }

    /**
     * 88: BUSINESS lists the person's businesses to choose from; a tap (or its number) chooses. True when handled.
     *
     * @param  list<CurrentTenant>  $theirs
     * @param  callable(string, array<string, string>=): string  $say
     */
    private function switchBusiness(string $from, string $text, ?string $buttonId, array $theirs, callable $say): bool
    {
        $pick = null;
        if (preg_match('/^biz:([0-9A-Za-z]{26})$/', (string) $buttonId, $m) === 1) {
            $pick = collect($theirs)->first(fn ($t) => $t->tenantId() === $m[1]);
        } elseif (is_array($listed = Cache::get('helpline:businesses:'.$from)) && preg_match('/^\s*([1-9])\s*$/', $text, $m) === 1 && isset($listed[(int) $m[1] - 1])) {
            $pick = collect($theirs)->first(fn ($t) => $t->tenantId() === $listed[(int) $m[1] - 1]);
        }
        if ($pick !== null) {
            Cache::forget('helpline:businesses:'.$from);
            Cache::put('helpline:business:'.$from, $pick->tenantId(), now()->addDays(90));
            $this->whatsapp->sendText($from, $say('Now answering for :business. Reply BUSINESS to switch again.', ['business' => $pick->displayName()]));

            return true;
        }
        if (! in_array(mb_strtolower(trim($text, " \t\n\r\0\x0B.!?")), self::BUSINESS, true)) {
            return false;
        }
        $names = array_map(fn ($t) => $t->displayName(), $theirs);
        $intro = $say('Which business should I answer for?');
        if (count($theirs) <= 3 && max([0, ...array_map('mb_strlen', $names)]) <= self::BUTTON_CHARS
            && $this->whatsapp->sendButtons($from, $intro, array_combine(array_map(fn ($t) => 'biz:'.$t->tenantId(), $theirs), $names))) {
            return true;
        }
        Cache::put('helpline:businesses:'.$from, array_map(fn ($t) => $t->tenantId(), array_slice($theirs, 0, 9)), now()->addMinutes(30));
        $this->whatsapp->sendText($from, $intro."\n".implode("\n", array_map(fn (string $n, int $i) => ($i + 1).') '.$n, array_slice($names, 0, 9), array_keys(array_slice($names, 0, 9))))
            ."\n".$say('Reply with the number.'));

        return true;
    }

    /**
     * 88: answers to tap — buttons when there are up to three short ones, otherwise numbers to reply with.
     *
     * @param  list<string>  $choices
     * @param  callable(string, array<string, string>=): string  $say
     */
    private function offerChoices(string $from, string $question, array $choices, callable $say): void
    {
        Cache::put('helpline:choices:'.$from, $choices, now()->addMinutes(30));
        if (count($choices) <= 3 && max([0, ...array_map('mb_strlen', $choices)]) <= self::BUTTON_CHARS
            && $this->whatsapp->sendButtons($from, $question, array_combine(array_map(fn (int $i) => 'ask:'.$i, array_keys($choices)), $choices))) {
            return;
        }
        $this->whatsapp->sendText($from, $question."\n\n".implode("\n", array_map(fn (string $c, int $i) => ($i + 1).') '.$c, $choices, array_keys($choices)))
            ."\n".$say('Reply with the number, or say something else.'));
    }

    /** 88: the answer a tap (or its number) stands for, if WURK asked a question. */
    private function chosen(string $from, string $text, ?string $buttonId): ?string
    {
        $choices = Cache::get('helpline:choices:'.$from);
        if (! is_array($choices)) {
            return null;
        }
        $n = preg_match('/^ask:(\d)$/', (string) $buttonId, $m) === 1 ? (int) $m[1] : (preg_match('/^\s*([1-5])\s*$/', $text, $m) === 1 ? (int) $m[1] - 1 : null);
        if ($n === null || ! isset($choices[$n])) {
            return null;
        }
        Cache::forget('helpline:choices:'.$from);

        return (string) $choices[$n];
    }

    /**
     * 88: a photo. With "slip" (or "receipt", "spent"…) in its caption it's read as a till slip; with other words it goes
     * to the website's photos, the words saying what it shows; with none, WURK asks which. A slip is read back as an
     * expense to confirm; a website photo is described and waits for where to use it.
     *
     * @param  callable(string, array<string, string>=): string  $say
     */
    private function photo(string $identityId, string $from, string $caption, ?string $mediaId, string $mime, ?string $buttonId, string $lang, callable $say): void
    {
        if (! $this->ask->canInstruct($identityId)) {
            $this->whatsapp->sendText($from, $say('Photos work for people who give WURK instructions. Add it in the app instead.'));

            return;
        }
        $kind = preg_match('/^photo:(slip|site)$/', (string) $buttonId, $b) === 1 ? $b[1] : null;
        if ($mediaId !== null) {
            Cache::put('helpline:photo:'.$from, ['id' => $mediaId, 'mime' => $mime, 'caption' => $caption], now()->addMinutes(30));
            $kind = trim($caption) === '' ? null : (preg_match(self::SLIP_WORDS, $caption) === 1 ? 'slip' : 'site');
        }
        $photo = Cache::get('helpline:photo:'.$from);
        if (! is_array($photo)) {
            $this->whatsapp->sendText($from, $say('Send the photo again, please.'));

            return;
        }
        if ($kind === null) {
            if (! $this->whatsapp->sendButtons($from, $say('What is this photo for?'), ['photo:slip' => $say('🧾 An expense'), 'photo:site' => $say('📷 My website')])) {
                $this->whatsapp->sendText($from, $say('Send it again with “slip” to add an expense, or with a few words about it for your website.'));
            }

            return;
        }
        Cache::forget('helpline:photo:'.$from);
        $file = $this->whatsapp->media((string) $photo['id']);
        if ($file === null) {
            $this->whatsapp->sendText($from, $say('Sorry, I couldn’t open that photo. Please send it again.'));

            return;
        }
        $mime = $file['mime'] !== '' ? $file['mime'] : (string) $photo['mime'];
        try {
            if ($kind === 'slip') {
                $read = app(ExpenseSlips::class)->read($file['contents'], $mime, $identityId);
                if ($read['amount'] === '') {
                    $this->whatsapp->sendText($from, $say('I couldn’t read the total on that slip. Tell me the amount, e.g. “I spent R350 on stock”.'));

                    return;
                }
                $what = implode(', ', array_filter([$read['note'], $read['category'], $read['spent_on']]));
                $this->instruct($identityId, $from, 'Add this expense from my till slip: R'.$read['amount'].($read['vat'] !== '' ? ', VAT R'.$read['vat'] : '')." ({$what}; slip {$read['id']})",
                    $lang, $say);

                return;
            }
            $added = app(SitePhotoUploads::class)->add($file['contents'], $mime, $identityId, trim((string) $photo['caption']));
        } catch (AssistantRefused $e) {
            $this->whatsapp->sendText($from, $e->getMessage());

            return;
        }
        $about = $added['alt'] !== '' ? ' ('.$added['alt'].')' : '';
        Cache::put('helpline:photo-added:'.$from, 'I just added a photo'.$about.'.', now()->addMinutes(30));
        $this->whatsapp->sendText($from, $say('Added to your website photos:alt. Where should it go? E.g. “Use it on my home page”.', ['alt' => $about]));
        $this->audit->record('support.help_line_photo', 'help_line', $this->context->id(), ['by' => $identityId]);
    }

    /** @param callable(string, array<string, string>=): string $say */
    private function quote(string $from, string $question, float $credits, callable $say): string
    {
        Cache::put('helpline:quote:'.$from, $question, now()->addMinutes(self::QUOTE_MINUTES));

        return $say('You’ve used this month’s free questions. This one uses :credits credit. Reply YES to ask it.', ['credits' => rtrim(rtrim(number_format($credits, 3, '.', ''), '0'), '.')]);
    }

    /** @param callable(string, array<string, string>=): string $say */
    private function handOver(string $identityId, string $from, callable $say): void
    {
        $lines = array_map(fn (array $e) => "Q: {$e['question']}\nA: ".($e['answer'] ?? '—'), $this->ask->helpLineConversation($identityId));
        $body = "Asked for a person on the WhatsApp help line (+{$from}).\n\n".($lines === [] ? '(No questions before this.)' : implode("\n\n", $lines));
        $ticket = $this->tickets->open($this->context->id(), $identityId, 'WhatsApp help line', $body, ['page' => Tickets::HELP_LINE], []);
        $this->whatsapp->sendText($from, $say('Thanks — someone from WURK support will reply here on WhatsApp, usually within a working day. Your reference is :ref.',
            ['ref' => $ticket->reference()]));
    }

    private function listen(string $mediaId, string $mime): ?string
    {
        $file = $this->whatsapp->media($mediaId);
        if ($file === null || strlen($file['contents']) > self::VOICE_MAX_BYTES) {
            return null;
        }
        try {
            $heard = $this->ai->transcribe($file['contents'], $file['mime'] !== '' ? $file['mime'] : $mime, null, $this->context->id());
        } catch (AiUnavailable) {
            return null;
        }

        return $heard->unclear() || trim($heard->text) === '' ? null : mb_substr(trim($heard->text), 0, 500);
    }
}
