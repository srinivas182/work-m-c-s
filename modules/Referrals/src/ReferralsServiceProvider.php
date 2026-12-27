<?php

declare(strict_types=1);

namespace Wurk\Referrals;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Wurk\Crm\Contracts\ContactRemembered;
use Wurk\Crm\Contracts\PurchaseMade;
use Wurk\Crm\Contracts\PurchaseRefunded;
use Wurk\Messaging\Contracts\MessageTemplates;
use Wurk\Payments\Contracts\StoreCredit;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\AudienceSegments;
use Wurk\Platform\Contracts\BusinessReports;
use Wurk\Platform\Contracts\DashboardTiles;
use Wurk\Platform\Contracts\MenuCounts;
use Wurk\Platform\Contracts\RetentionTools;
use Wurk\Platform\Modules\ModuleServiceProvider;
use Wurk\Platform\Money\Money;
use Wurk\Platform\Support\ReportPeriod;
use Wurk\Referrals\Console\ExpireWalletsCommand;
use Wurk\Referrals\Contracts\CustomerRewards;
use Wurk\Referrals\Contracts\PartnerEnrolment;
use Wurk\Referrals\Contracts\ReferralRules;
use Wurk\Referrals\Http\Controllers\PayoutsController;
use Wurk\Referrals\Http\Controllers\ReportsController;
use Wurk\Referrals\Models\ReferralPayout;
use Wurk\Referrals\Support\Attribution;
use Wurk\Referrals\Support\Commissions;
use Wurk\Referrals\Support\Partners;
use Wurk\Referrals\Support\PortalRewards;
use Wurk\Referrals\Support\Programme;
use Wurk\Referrals\Support\ReferralReports;
use Wurk\Referrals\Support\Wallets;
use Wurk\Tenancy\Contracts\TenantContext;

final class ReferralsServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        parent::register();
        $this->app->bind(ReferralRules::class, Programme::class);
        $this->app->bind(StoreCredit::class, Wallets::class); // the wallet is the business's store credit
        $this->app->bind(CustomerRewards::class, PortalRewards::class);
        $this->app->bind(PartnerEnrolment::class, Partners::class); // 69: influencers who accept a business's request
        $this->callAfterResolving(MessageTemplates::class, function (MessageTemplates $t): void { // Settings → Messages to customers
            $t->define('referrals.payout_paid', PayoutsController::PAID);
            $t->define('referrals.payout_declined', PayoutsController::DECLINED);
        });
    }

    public function boot(): void
    {
        parent::boot();
        // 131: Share and Earn payouts waiting for the owner.
        $this->callAfterResolving(MenuCounts::class, fn (MenuCounts $c) => $c->register('tenant.payouts', fn (): int => ReferralPayout::query()->where('status', 'requested')->count()));
        $this->loadViewsFrom($this->modulePath('resources/views'), 'referrals'); // 68: "Earn with us"
        // Sprint 121.1: on "Bring customers back".
        $this->callAfterResolving(RetentionTools::class, fn (RetentionTools $r) => $r->register('referrals', 40, [
            'title' => __('Referrals'), 'why' => __('Customers who bring a friend earn a reward — word of mouth, rewarded.'),
            'url' => fn (): ?string => Route::has('tenant.referrals.settings') ? route('tenant.referrals.settings') : null,
            'on' => fn (): bool => app(Programme::class)->rules()['enabled'],
            'applies' => fn (): bool => app(Entitlements::class)->entitled(app(TenantContext::class)->id(), 'referrals'), 'suggest' => fn (?string $industry): bool => false]));
        // Reports → Referrals (Sprint 15.6): the programme's key figures, linking to the full referral reports (13.9a).
        $this->callAfterResolving(BusinessReports::class, function (BusinessReports $r): void {
            $r->register('referrals', 450, function (ReportPeriod $p): ?array {
                $ctx = app(TenantContext::class);
                if (! ($p->forOwners || Gate::allows('reports.view')) || ! app(Entitlements::class)->entitled($ctx->id(), 'referrals')) {
                    return null;
                }
                $reports = app(ReferralReports::class);
                [$now, $before] = [$reports->cost($p->from, $p->to), $reports->cost($p->previousFrom(), $p->previousTo())];
                $owed = $reports->liability();

                return [
                    'title' => 'Referrals',
                    'metrics' => [
                        ['label' => 'Sales from referred customers', 'value' => $now['sales_cents'], 'previous' => $before['sales_cents'], 'format' => 'money'],
                        ['label' => 'Rewards cost', 'value' => $now['cashback_cents'] + $now['referral_cents'], 'previous' => $before['cashback_cents'] + $before['referral_cents'], 'format' => 'money'],
                        ['label' => 'Owed in wallets', 'value' => $owed['wallets_cents'] + $owed['pending_cents'], 'previous' => 0, 'format' => 'money', 'snapshot' => true],
                    ],
                    'chart' => null, 'rows' => null, 'extra' => null, 'highlights' => [],
                    'note' => 'Business-wide (the referral programme isn’t per branch).',
                    'link' => ['label' => 'Full referral reports', 'href' => '/'.$ctx->current()->handle().'/referral-reports'],
                ];
            });
        });
        // Campaigns → "Your top referrers" (Sprint 15.3b): the 50 members who referred the most, while the programme is on.
        $this->callAfterResolving(AudienceSegments::class, function (AudienceSegments $a): void {
            $a->register('referrers', 'Your top referrers', function (): ?array {
                $ctx = app(TenantContext::class);
                if (! $ctx->has() || ! app(Entitlements::class)->entitled($ctx->id(), 'referrals')) {
                    return null;
                }
                $db = DB::connection($ctx->connectionName());
                $top = $db->table('referral_members')->where('tenant_id', $ctx->id())->whereNotNull('referrer_id')
                    ->selectRaw('referrer_id, count(*) as referred')->groupBy('referrer_id')->orderByDesc('referred')->limit(50)->pluck('referrer_id');

                return array_values(array_map('strval', $db->table('referral_members')->where('tenant_id', $ctx->id())->whereIn('id', $top)->pluck('contact_id')->all()));
            });
        });
        // Business home tiles (Sprint 13.9a): only for people who manage referrals, at businesses whose package has them.
        $this->callAfterResolving(DashboardTiles::class, function (DashboardTiles $tiles): void {
            $allowed = fn (): bool => app(TenantContext::class)->has() && Gate::allows('referrals.manage')
                && app(Entitlements::class)->entitled(app(TenantContext::class)->id(), 'referrals');
            $rand = fn (int $c): string => Money::format((int) $c);
            $href = fn (): string => route('tenant.referral-reports', ['tenant' => app(TenantContext::class)->current()->handle()]);
            $tiles->register('referrals.sales', 300, fn () => $allowed() ? ['label' => 'Referral sales (this month)', 'href' => $href(),
                'value' => $rand(app(ReferralReports::class)->cost(...ReportsController::range('month', app(TenantContext::class)->current()->timezone()))['sales_cents'])] : null);
            $tiles->register('referrals.liability', 301, function () use ($allowed, $rand, $href) {
                if (! $allowed()) {
                    return null;
                }
                $l = app(ReferralReports::class)->liability();

                return ['label' => 'Wallet liability', 'value' => $rand($l['wallets_cents']), 'hint' => $rand($l['pending_cents']).' on its way', 'href' => $href()];
            });
        });
        if ($this->app->runningInConsole()) {
            $this->commands([ExpireWalletsCommand::class]);
        }
        $this->callAfterResolving(Schedule::class, fn (Schedule $s) => $s->command('referrals:expire-wallets')->dailyAt('02:30')->onOneServer()->withoutOverlapping());
        // A customer remembered (booking, order, form, chat, sale): record who referred them, from the referral cookie.
        Event::listen(ContactRemembered::class, fn (ContactRemembered $e) => app(Attribution::class)->attach($e->contactId, app(Attribution::class)->codeFromRequest()));
        // A purchase confirmed (order, deposit, sale): rewards for the buyer and their referrers; a refund reverses them.
        Event::listen(PurchaseMade::class, fn (PurchaseMade $e) => app(Commissions::class)->purchase($e->sourceType, $e->sourceId, $e->paidCents, $e->commissionableCents, $e->branchId, $e->finalAt));
        Event::listen(PurchaseRefunded::class, fn (PurchaseRefunded $e) => app(Commissions::class)->refund($e->sourceType, $e->sourceId, $e->refundedCents));
    }

    public function menu(): array
    {
        return [
            ['label' => 'Partners', 'route' => 'tenant.referrals', 'icon' => 'gift', 'section' => 'Customers', 'permission' => 'referrals.manage', 'entitlement' => 'referrals', 'order' => 330],
            ['label' => 'Partner payouts', 'route' => 'tenant.payouts', 'icon' => 'gift', 'section' => 'Customers', 'permission' => 'referrals.manage', 'entitlement' => 'referrals', 'order' => 331],
            ['label' => 'Partner reports', 'route' => 'tenant.referral-reports', 'icon' => 'gift', 'section' => 'Customers', 'permission' => 'referrals.manage', 'entitlement' => 'referrals', 'order' => 332],
            ['label' => 'Partner rules', 'route' => 'tenant.referrals.settings', 'icon' => 'gift', 'section' => 'Settings', 'permission' => 'referrals.manage', 'entitlement' => 'referrals', 'order' => 838],
        ];
    }

    public function permissions(): array
    {
        return [['key' => 'referrals.manage', 'label' => 'Set the referral programme’s rules']];
    }
}
