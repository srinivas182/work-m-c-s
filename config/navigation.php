<?php

declare(strict_types=1);

/*
 * Sprint 67: the two back offices' menus, grouped the way people look for things (agreed with WURK on 3 Dec 2026).
 * Each module still declares its own items (label, icon, permission, package); this file only decides the group each
 * item sits in and its place. Groups appear in this order; an item not listed keeps the group its module gave it, after
 * these. In each group, items keep the order written here.
 */
return [
    // Sprint 116.3: a group that only takes its items when the business has this module (else they keep their next
    // group): coupons sit in Shop for a business that sells, and in Sell for one that doesn't.
    'only_with' => ['Shop' => 'shop'],

    'groups' => [
        // The business's back office.
        // Sprint 99 (agreed 8 Dec 2026): Dashboard first, then Today, Website and Bookings.
        'Dashboard' => ['tenant.home'],
        'Today' => ['tenant.today', 'tenant.shifts.mine'],
        'Website' => ['tenant.website.pages', 'tenant.website.posts', 'tenant.website.menus', 'tenant.website.media', 'tenant.website.branding', 'tenant.website.chat', 'tenant.website.ai', 'tenant.website.setup', 'tenant.website.domain'],
        'Jobs' => ['tenant.jobs', 'tenant.jobs.settings'], // 103
        'Bookings' => ['tenant.bookings.calendar', 'tenant.bookings.classes', 'tenant.bookings.tables', 'tenant.records', 'tenant.bookings.settings', 'tenant.reach.settings'],
        'Shop' => ['tenant.shop.orders', 'tenant.shop.products', 'tenant.shop.stock', 'tenant.shop.carts', 'tenant.shop.numbers', 'tenant.coupons', 'tenant.shipping', 'tenant.shop.settings'], // 116.3: coupons with the shop
        'Sell' => ['tenant.sales', 'tenant.regulars', 'tenant.coupons', 'tenant.counter.settings'],
        'Customers' => ['tenant.retention', 'tenant.contacts', 'tenant.leads', 'tenant.website.chats', 'tenant.website.enquiries', 'tenant.calls', 'tenant.reviews', 'tenant.loyalty', 'tenant.customer-accounts', 'tenant.data-requests'],
        'Partners' => ['agent.home', 'tenant.referrals', 'tenant.referral-reports', 'tenant.payouts', 'tenant.referrals.settings'],
        'Marketing' => ['tenant.campaigns', 'tenant.influencers', 'tenant.social', 'tenant.google', 'tenant.listing', 'tenant.website.share'],
        'Money' => ['tenant.money.owed', 'tenant.money.cash-up', 'tenant.money.expenses', 'tenant.money.paperwork', 'tenant.vat', 'tenant.funding', 'tenant.payments.settings'],
        'Team' => ['tenant.team', 'tenant.branches', 'tenant.shifts.roster', 'tenant.shifts.earnings', 'tenant.shifts.payslips', 'tenant.security'],
        'Reports' => ['tenant.reports', 'tenant.coach', 'tenant.prices'],
        'Messages' => ['tenant.messages', 'tenant.whatsapp', 'tenant.push.settings'],
        'Account' => ['tenant.credits', 'tenant.billing', 'tenant.menu', 'tenant.verified', 'tenant.features', 'tenant.support', 'tenant.ideas', 'tenant.support.access', 'tenant.data', 'tenant.data.deleted', 'tenant.audit'],

        // WURK HQ.
        'Overview' => ['admin.home', 'admin.metrics', 'admin.health', 'admin.shops', 'admin.launch-times'],
        'Businesses' => ['admin.businesses.index', 'admin.domains', 'admin.verification', 'admin.trust', 'admin.support', 'admin.support.settings'],
        'Products' => ['admin.modules', 'admin.packages.index', 'admin.templates', 'admin.ideas', 'admin.features'],
        'Directories' => ['admin.directory', 'admin.influencers'],
        'Revenue' => ['admin.billing.eft', 'admin.billing.settings', 'admin.billing.bonuses', 'admin.credits.packs', 'admin.credits.rates', 'admin.payment-methods', 'admin.profitability', 'admin.reconciliation', 'admin.billing.failed'],
        'Agents & partners' => ['admin.agents.index', 'admin.agents.commission', 'admin.agents.posts', 'admin.agents.payouts', 'admin.funding'],
        'Marketing site' => ['admin.site', 'admin.guides', 'admin.help', 'admin.languages'],
        'Messaging & AI' => ['admin.providers', 'admin.call-numbers', 'admin.ai'],
        'System' => ['admin.watchtower', 'admin.system', 'admin.audit', 'admin.security', 'admin.staff.index', 'admin.roles.index', 'admin.countries', 'platform.design'],
    ],
];
