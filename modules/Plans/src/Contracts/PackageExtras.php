<?php

declare(strict_types=1);

namespace Wurk\Plans\Contracts;

/**
 * The extras around the packages that WURK's staff set in Admin (Sprint 30b): pausing, add-ons, the yearly bonus and
 * how long a closed business's data is kept. Prices are in cents excl. VAT, like package prices.
 */
interface PackageExtras
{
    /** R99 a month incl. VAT. */
    public const PAUSE_CENTS = 8609;

    /** Add-on prices a month, excl. VAT (incl. VAT: shop R139, loyalty R69, marketing R99, referrals R69, branches R199, shifts R99). */
    public const ADDONS = ['shop' => 12087, 'loyalty' => 6000, 'marketing' => 8609, 'referrals' => 6000, 'multi-branch' => 17304, 'shifts' => 8609];

    /** While paused: the website, its chatbot and the customers it brings in. */
    public const PAUSED_MODULES = ['website', 'chatbot', 'crm', 'missed-calls'];

    public const MAX_PAUSE_MONTHS = 3;

    /**
     * @return array{pause: array{on: bool, monthly_cents: int}, addons: array<string, int>, yearly_bonus_site: bool, yearly_bonus_credits: int, closed: array{keep_days: int, delete: bool}}
     */
    public function all(): array;

    /** @param array{pause: array{on: bool, monthly_cents: int}, addons: array<string, int>, yearly_bonus_site: bool, yearly_bonus_credits: int, closed: array{keep_days: int, delete: bool}} $extras */
    public function save(array $extras, ?string $by): void;

    /** The add-on's monthly price (excl. VAT), or null when it isn't sold. */
    public function addonPrice(string $module): ?int;

    /** The price excl. VAT that comes to exactly $inclCents with VAT added the way invoices add it, or null when none does. */
    public function exclFor(int $inclCents, int $vatBp = 1500): ?int;
}
