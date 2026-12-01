<?php

declare(strict_types=1);

namespace Wurk\Marketing;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Wurk\Marketing\Console\RefreshDirectoryCommand;
use Wurk\Marketing\Console\WriteGuidesCommand;
use Wurk\Marketing\Contracts\NearbyPrices;
use Wurk\Marketing\Sales\ContactWurkTool;
use Wurk\Marketing\Support\HeadlineTest;
use Wurk\Marketing\Support\IndexNowPings;
use Wurk\Marketing\Support\ListingPrices;
use Wurk\Marketing\Support\SiteSettings;
use Wurk\Platform\Contracts\PlatformCredit;
use Wurk\Platform\Contracts\SalesTools;
use Wurk\Platform\Contracts\SearchPings;
use Wurk\Platform\Modules\ModuleServiceProvider;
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
        return [['key' => 'site.manage', 'label' => 'Manage WURK’s marketing site: the developer credit, founding offer, WhatsApp number, search engines and guides', 'scope' => 'platform']];
    }

    /** @return list<array{label: string, route: string, icon?: string, section?: string, permission?: string, order?: int}> */
    public function menu(): array
    {
        return [
            ['label' => 'Marketing site', 'route' => 'admin.site', 'icon' => 'globe', 'section' => 'Platform', 'permission' => 'site.manage', 'order' => 58],
            ['label' => 'Directory listing', 'route' => 'tenant.listing', 'icon' => 'map-pin', 'section' => 'Website', 'permission' => 'website.edit', 'entitlement' => 'website', 'order' => 106], // 34
            ['label' => 'Guides', 'route' => 'admin.guides', 'icon' => 'book-open', 'section' => 'Platform', 'permission' => 'site.manage', 'order' => 59], // 32
        ];
    }

    protected function bootModule(): void
    {
        $this->loadViewsFrom($this->modulePath('resources/views'), 'marketing');
        // 32: the day's guide drafts, early in the morning (South African time).
        $this->callAfterResolving(Schedule::class, function (Schedule $s): void {
            $s->command('marketing:write-guides')->dailyAt('05:10')->timezone('Africa/Johannesburg')->onOneServer()->withoutOverlapping();
            $s->command('marketing:directory-refresh')->dailyAt('02:40')->timezone('Africa/Johannesburg')->onOneServer()->withoutOverlapping(); // 34
        });
        if ($this->app->runningInConsole()) {
            $this->commands([WriteGuidesCommand::class, RefreshDirectoryCommand::class]);
        }
        // WURK's sales assistant (19.5) hands over to WURK through the contact form.
        $this->callAfterResolving(SalesTools::class, fn (SalesTools $t) => $t->register(ContactWurkTool::class));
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
