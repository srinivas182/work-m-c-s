<?php

declare(strict_types=1);

namespace Wurk\Plans\Console;

use Illuminate\Console\Command;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Models\Package;

/**
 * Development and testing only: three example packages so signup and pricing
 * have something to show until WURK sets the real line-up in the admin.
 */
final class SeedPlaceholderPackagesCommand extends Command
{
    protected $signature = 'packages:seed-placeholders {--replace : Retire the old example packages (Starter, Growth) and bring Pro up to date (test servers)}';

    protected $description = 'Create the three packages (Start, Grow, Pro) if none exist — not for production; WURK sets the real ones in the admin';

    public function handle(PackageCatalog $catalog): int
    {
        if (app()->environment('production')) {
            $this->components->error('Placeholder packages are for development and testing only.');

            return self::FAILURE;
        }
        $replace = (bool) $this->option('replace');
        if (! $replace && Package::query()->exists()) {
            $this->components->info('Packages already exist; nothing to do.');

            return self::SUCCESS;
        }

        // Sprint 28.2 (approved 1 Dec 2026). Prices are stored before VAT; with 15% VAT they come to R299, R699 and
        // R1,499 a month (yearly: ten months). Unlimited staff (0) and the business's own domain in every package.
        $base = ['type' => 'self_managed', 'visibility' => 'public', 'multi_branch' => false, 'max_branches' => 1, 'referral_max_levels' => 7,
            'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'trial_days' => 14, 'staff_limit' => 0, 'custom_domain' => true];
        $everyone = ['website', 'bookings', 'chatbot', 'ai-assistant', 'crm', 'money', 'reviews', 'customer-portal', 'reports'];
        $grow = [...$everyone, 'shop', 'loyalty', 'referrals', 'marketing'];
        foreach ([
            ['key' => 'start', 'name' => 'Start', 'description' => 'Your website, online bookings, customers, invoices, reviews and WURK AI.', 'display_order' => 10,
                'monthly_price_cents' => 26000, 'yearly_price_cents' => 260000, 'storage_mb' => 2048, 'monthly_credits' => 50, 'modules' => $everyone],
            ['key' => 'grow', 'name' => 'Grow', 'description' => 'Everything in Start, plus an online shop, loyalty cards, referrals and campaigns.', 'display_order' => 20,
                'monthly_price_cents' => 60783, 'yearly_price_cents' => 607826, 'storage_mb' => 10240, 'monthly_credits' => 200, 'modules' => $grow],
            ['key' => 'pro', 'name' => 'Pro', 'description' => 'Everything in Grow, for up to 5 branches, with staff shifts and the most AI credits.', 'display_order' => 30,
                'monthly_price_cents' => 130348, 'yearly_price_cents' => 1303478, 'storage_mb' => 51200, 'monthly_credits' => 600,
                'modules' => [...$grow, 'multi-branch', 'shifts'], 'multi_branch' => true, 'max_branches' => 5],
        ] as $package) {
            $existing = Package::query()->where('key', $package['key'])->first();
            // Existing subscribers keep the version they bought (grandfathered); new sign-ups get the new terms.
            $existing === null ? $catalog->create([...$base, ...$package], null) : $catalog->update($existing, [...$base, ...$package], null);
        }
        if ($replace) {
            foreach (Package::query()->whereIn('key', ['starter', 'growth'])->where('status', 'active')->get() as $old) {
                $catalog->archive($old, true);
            }
        }

        $this->components->info('Created Start (R299), Grow (R699) and Pro (R1,499) a month including VAT — change them in Admin → Packages.');

        return self::SUCCESS;
    }
}
