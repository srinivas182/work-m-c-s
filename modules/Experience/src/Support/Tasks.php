<?php

declare(strict_types=1);

namespace Wurk\Experience\Support;

use Illuminate\Support\Facades\Route;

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

    /**
     * 128.3: after doing a task for the first time, the natural next step — task key => [what to do, where].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const NEXT = [
        'sale' => ['Send an invoice to anyone who still owes you', 'tenant.money.owed'],
        'booking' => ['Share your booking link, so customers book themselves', 'tenant.website.share'],
        'invoice' => ['Let customers pay by card or instant EFT', 'tenant.payments.settings'],
        'product' => ['Share your shop with your customers', 'tenant.website.share'],
        'publish' => ['Share your website on WhatsApp and socials', 'tenant.website.share'],
        'lead' => ['Give it a follow-up date, so it doesn’t go cold', 'tenant.leads'],
        'campaign' => ['See who opened it and who came back', 'tenant.campaigns'],
        'cashup' => ['Add today’s expenses, to see what you really made', 'tenant.money.expenses'],
        'invite' => ['Check what each role can see and do', 'tenant.team'],
        'expense' => ['See this month’s profit', 'tenant.money.expenses'],
        'class' => ['Share your class timetable', 'tenant.website.share'],
        'job' => ['Send the customer a quote from the job', 'tenant.jobs'],
    ];

    /** @return array{label: string, href: string}|null the next step after a first, where this page exists */
    public static function next(string $key): ?array
    {
        $n = self::NEXT[$key] ?? null;

        return $n === null || ! Route::has($n[1]) ? null : ['label' => __($n[0]), 'href' => route($n[1], [], false)];
    }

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
