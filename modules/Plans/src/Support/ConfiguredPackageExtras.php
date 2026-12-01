<?php

declare(strict_types=1);

namespace Wurk\Plans\Support;

use Wurk\Plans\Contracts\PackageExtras;
use Wurk\Security\Contracts\PlatformSettings;

/**
 * The extras around the packages that WURK's staff set in Admin (Sprint 30b). Prices are in cents excl. VAT, like
 * package prices.
 *
 * - pause: an owner on a monthly package pauses for 1–3 months at a small monthly price; the website stays up.
 * - addons: one module added to a package that doesn't include it, per month.
 * - yearly_bonus_site: with every yearly payment, a free .co.za domain for that year and a website built by WURK.
 * - yearly_bonus_credits: AI credits given with every yearly payment (0 = none).
 * - closed: how long a closed business's data is kept, and whether it's removed automatically after that.
 */
final readonly class ConfiguredPackageExtras implements PackageExtras
{
    public function __construct(private PlatformSettings $settings) {}

    /**
     * @return array{pause: array{on: bool, monthly_cents: int}, addons: array<string, int>, yearly_bonus_site: bool, yearly_bonus_credits: int, closed: array{keep_days: int, delete: bool}}
     */
    public function all(): array
    {
        try {
            $s = (array) $this->settings->get('package_extras', []);
        } catch (\Throwable) {
            $s = []; // no database yet (first install): the defaults
        }
        $pause = (array) ($s['pause'] ?? []);
        $closed = (array) ($s['closed'] ?? []);
        $addons = [];
        foreach ((array) ($s['addons'] ?? PackageExtras::ADDONS) as $module => $cents) {
            if (is_string($module) && is_numeric($cents) && (int) $cents > 0) {
                $addons[$module] = (int) $cents;
            }
        }

        return [
            'pause' => ['on' => (bool) ($pause['on'] ?? true), 'monthly_cents' => max(0, (int) ($pause['monthly_cents'] ?? PackageExtras::PAUSE_CENTS))],
            'addons' => $addons,
            'yearly_bonus_site' => (bool) ($s['yearly_bonus_site'] ?? true),
            'yearly_bonus_credits' => max(0, (int) ($s['yearly_bonus_credits'] ?? 0)),
            'closed' => ['keep_days' => max(30, (int) ($closed['keep_days'] ?? 30)), 'delete' => (bool) ($closed['delete'] ?? true)],
        ];
    }

    /** @param array{pause: array{on: bool, monthly_cents: int}, addons: array<string, int>, yearly_bonus_site: bool, yearly_bonus_credits: int, closed: array{keep_days: int, delete: bool}} $extras */
    public function save(array $extras, ?string $by): void
    {
        $this->settings->set('package_extras', $extras, $by);
    }

    /**
     * The price excl. VAT that comes to exactly $inclCents with VAT added the way invoices add it (rounded half up to
     * the cent), or null when no price does (R79 and R149 can't be reached at 15%; R78.99 or R149.01 would show).
     */
    public function exclFor(int $inclCents, int $vatBp = 1500): ?int
    {
        $guess = intdiv($inclCents * 10000, 10000 + $vatBp);
        for ($x = max(0, $guess - 3); $x <= $guess + 3; $x++) {
            if ($x + intdiv($x * $vatBp + 5000, 10000) === $inclCents) {
                return $x;
            }
        }

        return null;
    }

    public function addonPrice(string $module): ?int
    {
        return $this->all()['addons'][$module] ?? null;
    }
}
