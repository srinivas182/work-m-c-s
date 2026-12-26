<?php

declare(strict_types=1);

namespace Wurk\Website\Support;

/**
 * Sprint 130 (anti-phishing): what stops a page going live.
 *
 * - A form question that asks visitors for a password, PIN, one-time code, card details or an ID number. No
 *   business on WURK needs these from a website form, and fraudsters build forms that ask for them.
 * - A look-alike page: one that names a bank or a well-known company and asks visitors to sign in, verify or
 *   confirm their account — the shape of a phishing page. A business whose own name contains that brand is left alone.
 *
 * Checked on every publish, whoever or whatever publishes; the same rules are shown to owners in the editor before
 * they publish, so a real business is never surprised.
 */
final class PageSafety
{
    /** Asked for in a form question: never needed by a business's website. */
    public const SENSITIVE = '/\b(pass ?words?|pass ?codes?|pin( number| code)?(?! location)|one[- ]time (pin|password|code)|otps?|verification codes?|security codes?|cvv|cvc|cvv2|card numbers?|credit card|debit card|card details|id numbers?|identity numbers?|passport numbers?|online banking|banking (login|password|details)|internet banking|seed phrase|recovery phrase|private key|login details|sign[- ]in details)\b/iu';

    /** Brands fraudsters copy most in South Africa and worldwide. */
    public const BRANDS = ['fnb', 'first national bank', 'absa', 'standard bank', 'nedbank', 'capitec', 'discovery bank', 'tymebank', 'tyme bank',
        'african bank', 'investec', 'old mutual', 'sars', 'sassa', 'paypal', 'apple id', 'icloud', 'microsoft', 'office 365', 'gmail',
        'google account', 'netflix', 'facebook', 'instagram', 'whatsapp', 'vodacom', 'mtn', 'telkom', 'cell c', 'dhl', 'fedex', 'postnet',
        'takealot', 'mastercard', 'wurk'];

    /** What a phishing page asks a visitor to do. */
    public const LURE = '/\b(verify|confirm|validate|update|unlock|restore|reactivate)\s+(your\s+)?(account|identity|details|banking|card|profile|login|password)|\b(log ?in|sign ?in)\s+(to|into)\s+(your\s+)?(account|banking|profile)|\byour\s+account\s+(has been|will be|is)\s+(suspended|locked|limited|blocked|disabled|closed)|\benter\s+your\s+(password|pin|otp|card)/iu';

    /**
     * Why this page can't go live, or null when it can.
     *
     * @param  array<mixed>  $document  the page as stored: {blocks: [{type, props}]}
     * @return array{reason: 'sensitive'|'lookalike', message: string, detail: string}|null
     */
    public function check(array $document, string $businessName): ?array
    {
        $blocks = array_values(array_filter((array) ($document['blocks'] ?? []), 'is_array'));
        foreach ($blocks as $block) {
            foreach (self::questions((array) ($block['props'] ?? [])) as $question) {
                if (preg_match(self::SENSITIVE, $question, $m) === 1) {
                    return ['reason' => 'sensitive', 'detail' => $question,
                        'message' => __('A form on this page asks for “:what”. Websites on WURK can’t ask visitors for passwords, PINs, one-time codes, card details or ID numbers, because fraudsters use forms like this to steal them. Change or remove that question, then publish again.', ['what' => mb_strtolower($m[0])])];
                }
            }
        }

        $text = mb_strtolower(implode(' ', self::strings($blocks)));
        if (preg_match(self::LURE, $text, $lure) !== 1) {
            return null;
        }
        $own = mb_strtolower($businessName);
        foreach (self::BRANDS as $brand) {
            if (preg_match('/\b'.preg_quote($brand, '/').'\b/u', $text) === 1 && ! str_contains($own, $brand)) {
                return ['reason' => 'lookalike', 'detail' => $brand.' · '.$lure[0],
                    'message' => __('This page names :brand and asks visitors to “:lure”. That is how fake bank and login pages look, so it can’t go live. If this is a mistake, change the wording or contact WURK support.', ['brand' => in_array($brand, ['fnb', 'absa', 'sars', 'sassa', 'mtn', 'dhl', 'wurk'], true) ? strtoupper($brand) : ucwords($brand), 'lure' => $lure[0]])];
            }
        }

        return null;
    }

    /**
     * The form questions in a block: its own questions and the last-question label.
     *
     * @param  array<mixed>  $props
     * @return list<string>
     */
    private static function questions(array $props): array
    {
        $out = [];
        foreach ((array) ($props['questions'] ?? []) as $q) {
            if (is_array($q) && is_string($q['label'] ?? null)) {
                $out[] = $q['label'];
            }
        }
        if (is_string($props['detailsLabel'] ?? null)) {
            $out[] = $props['detailsLabel'];
        }

        return $out;
    }

    /**
     * Every piece of text in the blocks.
     *
     * @param  array<mixed>  $value
     * @return list<string>
     */
    private static function strings(array $value): array
    {
        $out = [];
        array_walk_recursive($value, function (mixed $v, int|string $k) use (&$out): void {
            if (is_string($v) && $v !== '' && ! in_array($k, ['type', 'src', 'image', 'href', 'id'], true)) {
                $out[] = strip_tags($v);
            }
        });

        return $out;
    }
}
