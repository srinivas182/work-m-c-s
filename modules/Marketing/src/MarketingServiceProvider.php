<?php

declare(strict_types=1);

namespace Wurk\Marketing;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Wurk\Marketing\Console\ApproveOverdueCollaborationsCommand;
use Wurk\Marketing\Console\DirectorySamplesCommand;
use Wurk\Marketing\Console\InfluencerRenewalsCommand;
use Wurk\Marketing\Console\InfluencerSamplesCommand;
use Wurk\Marketing\Console\RefreshDirectoryCommand;
use Wurk\Marketing\Console\WriteGuidesCommand;
use Wurk\Marketing\Contracts\NearbyPrices;
use Wurk\Marketing\Models\Collaboration;
use Wurk\Marketing\Models\Influencer;
use Wurk\Marketing\Models\Listing;
use Wurk\Marketing\Sales\ContactWurkTool;
use Wurk\Marketing\Support\CreatorCollaborations;
use Wurk\Marketing\Support\Directories;
use Wurk\Marketing\Support\HeadlineTest;
use Wurk\Marketing\Support\IndexNowPings;
use Wurk\Marketing\Support\InfluencerBilling;
use Wurk\Marketing\Support\ListingPrices;
use Wurk\Marketing\Support\ShopLocalResults;
use Wurk\Marketing\Support\SiteSettings;
use Wurk\Payments\Contracts\PlatformPaymentReceived;
use Wurk\Platform\Contracts\BusinessReports;
use Wurk\Platform\Contracts\PlatformCredit;
use Wurk\Platform\Contracts\SalesTools;
use Wurk\Platform\Contracts\SearchPings;
use Wurk\Platform\Contracts\TodayList;
use Wurk\Platform\Modules\ModuleServiceProvider;
use Wurk\Platform\Support\ReportPeriod;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Events\TenantProvisioned;

final class MarketingServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SiteSettings::class);
        $this->app->bind(PlatformCredit::class, SiteSettings::class); // 28.3: Admin → Marketing site
        $this->app->bind(SearchPings::class, IndexNowPings::class); // 28.4
        $this->app->bind(NearbyPrices::class, ListingPrices::class); // 39
    }

    /** @return list<array{key: string, label: string, scope?: string}> */
    public function permissions(): array
    {
        return [['key' => 'site.manage', 'label' => 'Manage WURK’s marketing site: the developer credit, founding offer, WhatsApp number, search engines and guides', 'scope' => 'platform'],
            ['key' => 'creators.pay', 'label' => 'Pay creators for collaborations, settle problems and set WURK’s fee (Sprint 78: money, so its own permission)', 'scope' => 'platform']];
    }

    /** @return list<array{label: string, route: string, icon?: string, section?: string, permission?: string, order?: int}> */
    public function menu(): array
    {
        return [
            ['label' => 'Marketing site', 'route' => 'admin.site', 'icon' => 'globe', 'section' => 'Platform', 'permission' => 'site.manage', 'order' => 58],
            ['label' => 'Business directory', 'route' => 'admin.directory', 'icon' => 'map-pin', 'section' => 'Platform', 'permission' => 'site.manage', 'order' => 59],
            ['label' => 'Shop Local profile', 'route' => 'tenant.listing', 'icon' => 'map-pin', 'section' => 'Website', 'permission' => 'website.edit', 'entitlement' => 'website', 'order' => 106], // 34
            ['label' => 'Influencers', 'route' => 'admin.influencers', 'icon' => 'users', 'section' => 'Platform', 'permission' => 'site.manage', 'order' => 59], // 69
            // 69: only while HQ has the influencer directory open.
            ...(app(Directories::class)->influencersOn() ? [['label' => 'Influencers', 'route' => 'tenant.influencers', 'icon' => 'users', 'section' => 'Marketing', 'permission' => 'referrals.manage', 'entitlement' => 'influencer-directory', 'order' => 335]] : []),
            ['label' => 'Guides', 'route' => 'admin.guides', 'icon' => 'book-open', 'section' => 'Platform', 'permission' => 'site.manage', 'order' => 59], // 32
        ];
    }

    protected function bootModule(): void
    {
        $this->loadViewsFrom($this->modulePath('resources/views'), 'marketing');
        // 69: an influencer's plan payment confirmed by the provider (even if they never came back from checkout).
        Event::listen(PlatformPaymentReceived::class, function (PlatformPaymentReceived $e): void {
            $billing = $this->app->make(InfluencerBilling::class);
            if ($billing->handles($e->reference)) {
                $billing->confirm($e->reference);
            }
            $collabs = $this->app->make(CreatorCollaborations::class); // 77: a business paid for a creator collaboration
            if ($collabs->handles($e->reference)) {
                $collabs->confirm($e->reference);
            }
        });
        // 32: the day's guide drafts, early in the morning (South African time).
        $this->callAfterResolving(Schedule::class, function (Schedule $s): void {
            $s->command('marketing:write-guides')->dailyAt('05:10')->timezone('Africa/Johannesburg')->onOneServer()->withoutOverlapping();
            $s->command('influencers:renewals')->dailyAt('08:20')->timezone('Africa/Johannesburg')->onOneServer()->withoutOverlapping(); // 69
            $s->command('creators:approve-overdue')->dailyAt('07:40')->timezone('Africa/Johannesburg')->onOneServer()->withoutOverlapping(); // 77
            $s->command('marketing:directory-refresh')->dailyAt('02:40')->timezone('Africa/Johannesburg')->onOneServer()->withoutOverlapping(); // 34
        });
        if ($this->app->runningInConsole()) {
            $this->commands([WriteGuidesCommand::class, RefreshDirectoryCommand::class, DirectorySamplesCommand::class, InfluencerSamplesCommand::class, InfluencerRenewalsCommand::class, ApproveOverdueCollaborationsCommand::class]);
        }
        // WURK's sales assistant (19.5) hands over to WURK through the contact form.
        $this->callAfterResolving(SalesTools::class, fn (SalesTools $t) => $t->register(ContactWurkTool::class));
        // 76: Reports → Shop Local, and in the owner's weekly or monthly summary: what Shop Local brought them.
        $this->callAfterResolving(BusinessReports::class, fn (BusinessReports $r) => $r->register('shop-local', 520,
            fn (ReportPeriod $p) => $p->forOwners || Gate::allows('reports.view') ? app(ShopLocalResults::class)->section($p) : null));
        // Today (Sprint 67): the owner's free directory listing — live, or what it still needs.
        // 77: a paid collaboration waiting for the business: pay to start it, or look at the posts and approve them.
        $this->callAfterResolving(TodayList::class, fn (TodayList $t) => $t->register('collaborations', 310, function (string $identityId): ?array {
            if (! Gate::allows('referrals.manage')) {
                return null;
            }
            $waiting = Collaboration::query()->where('tenant_id', app(TenantContext::class)->id())->whereIn('status', ['accepted', 'countered', 'delivered'])->latest()->limit(5)->get();
            if ($waiting->isEmpty()) {
                return null;
            }
            $names = Influencer::query()->whereIn('id', $waiting->pluck('influencer_id'))->pluck('name', 'id');

            return ['title' => __('Creator collaborations'), 'link' => ['label' => __('Open'), 'url' => route('tenant.influencers')],
                'items' => $waiting->map(fn (Collaboration $c) => ['id' => $c->id, 'title' => match ($c->status) {
                    'delivered' => __(':name delivered “:title” — approve it', ['name' => $names[$c->influencer_id] ?? '', 'title' => $c->title]),
                    'countered' => __(':name suggested another price for “:title”', ['name' => $names[$c->influencer_id] ?? '', 'title' => $c->title]),
                    default => __(':name accepted “:title” — pay to start', ['name' => $names[$c->influencer_id] ?? '', 'title' => $c->title]),
                }, 'detail' => $c->status === 'delivered' ? __('It’s approved for you on :date if you don’t answer.', ['date' => $c->delivered_at?->copy()->addDays(CreatorCollaborations::APPROVE_WITHIN_DAYS)->format('j F')]) : null,
                    'time' => null, 'badge' => null, 'url' => route('tenant.influencers').'#collaborations', 'actions' => []])->values()->all()];
        }));
        $this->callAfterResolving(TodayList::class, fn (TodayList $t) => $t->register('directory', 900, function (string $identityId): ?array {
            if (! app(Directories::class)->businessesOn() || ! Gate::allows('website.edit')) {
                return null;
            }
            $l = Listing::query()->find(app(TenantContext::class)->id());
            if ($l === null || ! $l->listed) {
                return null; // switched off by the owner: not nagged about it
            }
            $root = (string) config('wurk.domains.root');

            return ['title' => __('Your directory listing'), 'link' => ['label' => __('Manage'), 'url' => route('tenant.listing')],
                'items' => [['id' => 'listing', 'title' => $l->visible ? __('Live: :site/b/:handle', ['site' => $root, 'handle' => $l->handle]) : __('Not showing yet'),
                    'detail' => $l->visible ? __('People searching on :site/find can find you, call you and book — free.', ['site' => $root])
                        : __('It shows once your website is published.'),
                    'time' => null, 'badge' => $l->visible ? __('Free') : null, 'url' => $l->visible ? 'https://'.$root.'/b/'.$l->handle : route('tenant.listing'), 'actions' => []]]];
        }));
        // 28.1: a business signed up by someone who saw one of the home page's headlines counts for that headline.
        Event::listen(TenantProvisioned::class, function (): void {
            $request = request();
            if ($request->routeIs('signup.*')) {
                $variant = $request->cookie(HeadlineTest::COOKIE);
                if (is_string($variant)) {
                    app(HeadlineTest::class)->signedUp($variant);
                }
            }
        });
    }
}
