<?php

declare(strict_types=1);

namespace Wurk\Billing\Support;

use Wurk\Billing\Contracts\WurkRefundWindow;
use Wurk\Security\Contracts\PlatformSettings;

/**
 * Invoice issuer details and the dunning schedule (PRD §11.1), editable by WURK
 * staff. The issuer defaults are placeholders: issued tax invoices are
 * immutable, so set the real legal details before invoicing real customers.
 */
final readonly class BillingSettings implements WurkRefundWindow
{
    public const DEFAULT_ISSUER = [
        'name' => 'WURK (Pty) Ltd',
        'address' => '1 Placeholder Street, Johannesburg, 2000, South Africa',
        'vat_number' => '4000000000',
        'registration' => '2026/000000/07',
    ];

    public const DEFAULT_REFUND_DAYS = 30;

    // prepaid_grace_days: how long a pay-as-you-go business keeps working with no credits before the usual dunning (22.5).
    public const DEFAULT_DUNNING = ['retry_days' => [3, 5, 7], 'restrict_from_day' => 8, 'suspend_on_day' => 15, 'prepaid_grace_days' => 3, 'eft_grace_days' => 3];
    // eft_grace_days (122.5): how long an unpaid business keeps working after saying it paid by bank transfer, while WURK checks.

    public function __construct(private PlatformSettings $settings) {}

    /** @return array{name: string, address: string, vat_number: string, registration: string} */
    public function issuer(): array
    {
        /** @var array{name: string, address: string, vat_number: string, registration: string} */
        return [...self::DEFAULT_ISSUER, ...array_filter((array) $this->settings->get('invoice_issuer', []), fn ($v) => is_string($v) && $v !== '')];
    }

    public function issuerIsPlaceholder(): bool
    {
        $issuer = $this->issuer();

        return $issuer['vat_number'] === self::DEFAULT_ISSUER['vat_number'] || $issuer['address'] === self::DEFAULT_ISSUER['address'];
    }

    /** @return array{retry_days: list<int>, restrict_from_day: int, suspend_on_day: int, prepaid_grace_days: int, eft_grace_days: int} */
    public function dunning(): array
    {
        /** @var array{retry_days: list<int>, restrict_from_day: int, suspend_on_day: int, prepaid_grace_days: int, eft_grace_days: int} */
        return [...self::DEFAULT_DUNNING, ...(array) $this->settings->get('dunning', [])];
    }

    /** @param  array<string, mixed>  $issuer */
    public function setIssuer(array $issuer, ?string $by): void
    {
        $this->settings->set('invoice_issuer', $issuer, $by);
    }

    /** @param  array{retry_days: list<int>, restrict_from_day: int, suspend_on_day: int, prepaid_grace_days: int, eft_grace_days: int}  $dunning */
    public function setDunning(array $dunning, ?string $by): void
    {
        $this->settings->set('dunning', $dunning, $by);
    }

    /**
     * Trials (Sprint 30): ask for a card when a trial starts (where card payments are set up), and let a trial use every
     * feature of the most complete package. The defaults come from config (wurk.trials).
     *
     * one_per_person (122.5): one free trial per verified email or mobile number; switched off on a test server so
     * testers can sign up again and again.
     *
     * @return array{card: bool, all_features: bool, one_per_person: bool}
     */
    public function trials(): array
    {
        $t = (array) $this->settings->get('trials', []);

        return ['card' => (bool) ($t['card'] ?? config('wurk.trials.card', true)), 'all_features' => (bool) ($t['all_features'] ?? config('wurk.trials.all_features', true)),
            'one_per_person' => (bool) ($t['one_per_person'] ?? true)];
    }

    /** @param array{card: bool, all_features: bool, one_per_person?: bool} $trials */
    public function setTrials(array $trials, ?string $by): void
    {
        $this->settings->set('trials', ['card' => $trials['card'], 'all_features' => $trials['all_features'], 'one_per_person' => $trials['one_per_person'] ?? $this->trials()['one_per_person']], $by);
    }

    public function refundDays(): int
    {
        return (int) $this->settings->get('refund_days', self::DEFAULT_REFUND_DAYS);
    }

    public function setRefundDays(int $days, ?string $by): void
    {
        $this->settings->set('refund_days', $days, $by);
    }
}
