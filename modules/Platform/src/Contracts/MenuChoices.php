<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

/**
 * Sprint 115.2: "Your menu" — the menu items a business chose to leave out. Hiding only takes an item out of the menu
 * (for the whole team): nothing is switched off, its page still opens, and Plan & usage still lists it.
 */
interface MenuChoices
{
    /** Always in the menu: where you start, where you choose, and where you pay and get help. */
    public const LOCKED = ['tenant.home', 'tenant.today', 'tenant.menu', 'tenant.billing', 'tenant.credits', 'tenant.support', 'tenant.team'];

    /** "Just the basics": what most small businesses don't need at the start. */
    public const ADVANCED = [
        'tenant.referrals', 'tenant.referral-reports', 'tenant.payouts', 'tenant.referrals.settings', 'tenant.influencers',
        'tenant.funding', 'tenant.prices', 'tenant.vat', 'tenant.shifts.earnings', 'tenant.shifts.payslips', 'tenant.branches',
        'tenant.customer-accounts', 'tenant.data-requests', 'tenant.verified', 'tenant.features', 'tenant.ideas',
        'tenant.support.access', 'tenant.data', 'tenant.data.deleted', 'tenant.audit', 'tenant.listing', 'tenant.website.domain',
    ];

    /** @return list<string> the routes the current business left out of its menu */
    public function hidden(): array;

    /** Put an item in, or take it out of, the menu. False for an item that always stays. */
    public function set(string $route, bool $shown, ?string $by): bool;
}
