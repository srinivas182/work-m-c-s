<?php

declare(strict_types=1);

namespace Wurk\Plans\Contracts;

/** Packages on sale, and starting a business on one. */
interface Catalog
{
    /**
     * Public packages on sale, in display order (prices in cents, excl. VAT).
     *
     * @return list<array{id: string, key: string, name: string, description: string, type: string, monthly_cents: int, yearly_cents: int, trial_days: int, staff_limit: int, multi_branch: bool, max_branches: int, custom_domain: bool, monthly_credits: int, storage_mb: int, referral_max_levels: int, modules: list<string>}>
     */
    public function onSale(): array;

    /**
     * Puts a business on a package's current terms. A trial starts only when
     * $allowTrial is true and the package offers one; otherwise the
     * subscription waits for its first payment.
     *
     * @return array{status: string, trial_ends_at: string|null}
     */
    public function subscribe(string $tenantId, string $packageId, string $period, bool $allowTrial): array;

    /**
     * A business's subscription (package type: self_managed | managed) with the price of one billing period (cents, excl. VAT).
     * `charge_cents` is what the next payment takes (excl. VAT): the package plus its add-ons, or the pause price for a
     * month that's paused (`charge_kind` package | pause, Sprint 30b).
     *
     * @return array{package_id: string, package: string, package_key: string, package_type: string, version: int, status: string, period: string, period_cents: int, monthly_credits: int, prepaid: bool, monthly_cents: int, trial_ends_at: string|null, current_period_start: string|null, current_period_end: string|null, past_due_since: string|null, pending: array{package: string, period: string}|null, cancel_at: string|null, paused_from: string|null, paused_until: string|null, paused: bool, addons: list<array{module: string, monthly_cents: int, ends_at: string|null}>, package_modules: list<string>, charge_cents: int, charge_kind: string}|null
     */
    public function subscriptionOf(string $tenantId): ?array;

    /** A payment covered a period: the subscription becomes active until $periodEnd. */
    public function markPaid(string $tenantId, \DateTimeInterface $periodStart, \DateTimeInterface $periodEnd): void;

    /** A payment failed: active → past due, starting dunning day 0 (kept if already past due). */
    public function markPastDue(string $tenantId): void;

    /** Dunning reached suspension: past due → suspended (the business stays reachable for Billing). */
    public function suspendForNonPayment(string $tenantId): void;

    /** @return array<string, array{status: string, since: string}> tenant id => dunning state */
    public function inDunning(): array;

    /**
     * Price of one period of a package on sale.
     *
     * @return array{package_id: string, key: string, name: string, period_cents: int, monthly_credits: int}|null
     */
    public function priceOf(string $packageId, string $period): ?array;

    /** Switches package and/or period now; the paid period is unchanged unless $periodStart/$periodEnd are given. */
    public function changePackage(string $tenantId, string $packageId, string $period, ?\DateTimeInterface $periodStart = null, ?\DateTimeInterface $periodEnd = null): void;

    /** Downgrades and yearly → monthly apply at the next renewal (PRD §11.3). */
    public function scheduleChange(string $tenantId, ?string $packageId, ?string $period): void;

    /** Applies a scheduled change (at renewal). Returns true if one was applied. */
    public function applyScheduledChange(string $tenantId): bool;

    /** @return list<string> ids of active businesses whose paid period ends before $before */
    public function dueForRenewal(\DateTimeInterface $before): array;

    /**
     * Trials ending before $before that will carry on (not cancelled): the first payment is due (Sprint 30.2).
     *
     * @return list<string>
     */
    public function trialsEnding(\DateTimeInterface $before): array;

    /**
     * Trials ending before $before whose owner hasn't been reminded yet (Sprint 30.2).
     *
     * @return list<string>
     */
    public function trialsToRemind(\DateTimeInterface $before): array;

    public function markTrialReminded(string $tenantId): void;

    /** The owner closes the business at the end of the trial or the paid period (Sprint 30.4). Returns when. */
    public function cancel(string $tenantId, ?string $by): ?\DateTimeInterface;

    /**
     * Closes a business whose free trial ended without a payment (Sprint 66), from now: its data is kept for the
     * closed-business days from today. False when it isn't an unpaid, ended trial.
     */
    public function closeUnpaidTrial(string $tenantId): bool;

    /** The owner changed their mind before the date. */
    public function keep(string $tenantId, ?string $by): void;

    /**
     * Cancelled subscriptions whose date has passed become "cancelled" (closed). Returns how many.
     */
    public function closeCancelled(\DateTimeInterface $now): int;

    /**
     * Businesses on a pay-as-you-go package (Sprint 22.5), whatever their payment state.
     *
     * @return list<string>
     */
    public function prepaidSubscribers(): array;

    /**
     * Pauses a monthly package from the end of the paid period for 1–3 months at the pause price (Sprint 30b).
     *
     * @return array{from: \DateTimeInterface, until: \DateTimeInterface}
     *
     * @throws \DomainException when the business can't pause (trial, yearly, unpaid, closing, already paused)
     */
    public function pause(string $tenantId, int $months, ?string $by): array;

    /** Ends or calls off a pause. A pause that's started ends now and the package is charged again straight away. */
    public function resume(string $tenantId, ?string $by): void;

    /**
     * Adds a module to the business's package at today's add-on price (Sprint 30b). Charging for it is Billing's job.
     *
     * @throws \DomainException when the module isn't sold as an add-on or the package already has it
     */
    public function addAddon(string $tenantId, string $moduleKey, ?string $by): void;

    /** 122.7: HQ changed an add-on's price — every business with it pays the new price from its next payment. Returns how many. */
    public function repriceAddon(string $moduleKey, int $monthlyCents): int;

    /** Removes an add-on at the end of the period it's paid for (now during a trial). Returns when it goes. */
    public function removeAddon(string $tenantId, string $moduleKey, ?string $by): ?\DateTimeInterface;

    /**
     * Closed businesses (Sprint 30b: data kept for a while, then removed).
     *
     * @return list<array{tenant_id: string, closed_at: string, warned: bool}>
     */
    public function closedBusinesses(): array;

    public function markClosureWarned(string $tenantId): void;
}
