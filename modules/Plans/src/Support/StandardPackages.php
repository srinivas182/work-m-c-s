<?php

declare(strict_types=1);

namespace Wurk\Plans\Support;

use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Models\Package;

/**
 * WURK's standard line-up (Sprint 28.2, approved 1 Dec 2026): Start, Grow and Pro. Prices are stored before VAT;
 * with 15% VAT they come to R299, R699 and R1,499 a month (yearly: ten months). Unlimited staff (0) and the
 * business's own domain in every package.
 *
 * Used by Admin → Packages ("Add the standard packages", when nothing is on sale, so sign-up never dead-ends) and by
 * the packages:seed-placeholders command on development and test servers. Staff change prices in Admin → Packages.
 */
final class StandardPackages
{
    public function __construct(private readonly PackageCatalog $catalog) {}

    /** @return list<array<string, mixed>> */
    public static function definitions(): array
    {
        $base = ['type' => 'self_managed', 'visibility' => 'public', 'multi_branch' => false, 'max_branches' => 1, 'referral_max_levels' => 7,
            'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'trial_days' => 14, 'staff_limit' => 0, 'custom_domain' => true];
        // Sprint 67, the agreed table: Start is complete for one business; Grow sells more and markets; Pro runs a team and branches.
        $everyone = ['website', 'bookings', 'chatbot', 'missed-calls', 'ai-assistant', 'crm', 'money', 'reviews', 'customer-portal', 'reports', 'referrals', 'jobs']; // jobs: 103
        $grow = [...$everyone, 'shop', 'shipping', 'loyalty', 'memberships', 'marketing', 'social', 'phone-bookings', 'whatsapp-commands', 'owner-summary', 'ai-posts', 'partner-businesses', 'influencer-directory'];

        return array_values(array_map(fn (array $p) => [...$base, ...$p], [
            ['key' => 'start', 'name' => 'Start', 'description' => 'Your website and domain, online bookings, WURK AI, customers and leads, invoices, reviews and referrals.', 'display_order' => 10,
                'monthly_price_cents' => 26000, 'yearly_price_cents' => 260000, 'storage_mb' => 2048, 'monthly_credits' => 50, 'modules' => $everyone, 'referral_max_levels' => 1],
            ['key' => 'grow', 'name' => 'Grow', 'description' => 'Everything in Start, plus an online shop, loyalty, memberships, campaigns and social media.', 'display_order' => 20,
                'monthly_price_cents' => 60783, 'yearly_price_cents' => 607826, 'storage_mb' => 10240, 'monthly_credits' => 200, 'modules' => $grow, 'referral_max_levels' => 3],
            ['key' => 'pro', 'name' => 'Pro', 'description' => 'Everything in Grow, for up to 5 branches, with staff shifts and payslips, patient records and the most AI credits.', 'display_order' => 30,
                'monthly_price_cents' => 130348, 'yearly_price_cents' => 1303478, 'storage_mb' => 51200, 'monthly_credits' => 600,
                'modules' => [...$grow, 'multi-branch', 'shifts', 'patient-records'], 'multi_branch' => true, 'max_branches' => 5, 'referral_max_levels' => 7],
        ]));
    }

    /** True when no package can be bought: sign-up has nothing to offer. */
    public static function noneOnSale(): bool
    {
        return ! Package::query()->where('status', 'active')->where('visibility', 'public')->whereNotNull('current_version_id')->exists();
    }

    /**
     * Creates the three packages, or brings existing ones with the same keys up to date (a new version: existing
     * subscribers keep the version they bought). An archived package with the same key is put back on sale.
     */
    public function install(?string $actorId): void
    {
        foreach (self::definitions() as $package) {
            $existing = Package::query()->where('key', $package['key'])->first();
            if ($existing === null) {
                $this->catalog->create($package, $actorId);

                continue;
            }
            $updated = $this->catalog->update($existing, $package, $actorId);
            if ($updated->status !== 'active') {
                $this->catalog->archive($updated, false);
            }
        }
    }
}
