<?php

declare(strict_types=1);

namespace Wurk\Experience\Support;

/**
 * The key jobs an owner or their team does (Sprint 127): the save that finishes each one, what to call it, the time it
 * should take at most for a 9 out of 10, and whether doing it the first time counts as "first value" — the moment a new
 * business gets something real out of WURK.
 */
final class Tasks
{
    /** @var array<string, array{key: string, label: string, target: int, first_value: bool}> route name => task */
    public const BY_ROUTE = [
        'tenant.sales.store' => ['key' => 'sale', 'label' => 'Record a sale', 'target' => 30, 'first_value' => true],
        'tenant.bookings.store' => ['key' => 'booking', 'label' => 'Add a booking', 'target' => 45, 'first_value' => true],
        'tenant.money.invoices.store' => ['key' => 'invoice', 'label' => 'Send an invoice', 'target' => 60, 'first_value' => true],
        'tenant.shop.products.store' => ['key' => 'product', 'label' => 'Add a product', 'target' => 90, 'first_value' => false],
        'tenant.website.publish' => ['key' => 'publish', 'label' => 'Publish a page', 'target' => 30, 'first_value' => true],
        'tenant.website.pages.publish-all' => ['key' => 'publish', 'label' => 'Publish a page', 'target' => 30, 'first_value' => true],
        'tenant.leads.store' => ['key' => 'lead', 'label' => 'Add a lead', 'target' => 45, 'first_value' => false],
        'tenant.campaigns.send' => ['key' => 'campaign', 'label' => 'Send a campaign', 'target' => 120, 'first_value' => false],
        'tenant.money.cash-up.store' => ['key' => 'cashup', 'label' => 'Cash up the till', 'target' => 60, 'first_value' => false],
        'tenant.team.invite' => ['key' => 'invite', 'label' => 'Add a team member', 'target' => 45, 'first_value' => false],
        'tenant.money.expenses.store' => ['key' => 'expense', 'label' => 'Add an expense', 'target' => 30, 'first_value' => false],
        'tenant.bookings.classes.store' => ['key' => 'class', 'label' => 'Schedule a class', 'target' => 60, 'first_value' => false],
        'tenant.jobs.store' => ['key' => 'job', 'label' => 'Create a job', 'target' => 60, 'first_value' => false],
    ];

    /** @return array{key: string, label: string, target: int, first_value: bool}|null */
    public static function forRoute(?string $route): ?array
    {
        return $route === null ? null : (self::BY_ROUTE[$route] ?? null);
    }

    /**
     * Every task once, by key.
     *
     * @return array<string, array{key: string, label: string, target: int, first_value: bool}>
     */
    public static function all(): array
    {
        $out = [];
        foreach (self::BY_ROUTE as $t) {
            $out[$t['key']] ??= $t;
        }

        return $out;
    }

    public static function label(string $key): string
    {
        return self::all()[$key]['label'] ?? $key;
    }

    /** The keyed hash that stands for a person, so nobody is asked twice — never their id or name. */
    public static function who(string $identityId): string
    {
        return substr(hash_hmac('sha256', 'ux|'.$identityId, (string) config('app.key')), 0, 32);
    }
}
