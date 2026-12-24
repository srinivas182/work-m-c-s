<?php

declare(strict_types=1);

namespace Wurk\Platform;

use Illuminate\Contracts\Translation\Loader;
use Illuminate\Database\Connection;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ValidateSignature;
use Wurk\Platform\Console\ListModulesCommand;
use Wurk\Platform\Console\MakeModuleCommand;
use Wurk\Platform\Contracts\AssistantTools;
use Wurk\Platform\Contracts\AudienceFilters;
use Wurk\Platform\Contracts\AudienceSegments;
use Wurk\Platform\Contracts\BusinessFacts;
use Wurk\Platform\Contracts\BusinessReports;
use Wurk\Platform\Contracts\BusinessSetup;
use Wurk\Platform\Contracts\DashboardTiles;
use Wurk\Platform\Contracts\DashboardTrends;
use Wurk\Platform\Contracts\DataExports;
use Wurk\Platform\Contracts\FinishedVisits;
use Wurk\Platform\Contracts\GetStarted;
use Wurk\Platform\Contracts\GlobalSearch;
use Wurk\Platform\Contracts\HealthSignals;
use Wurk\Platform\Contracts\HqBreakdowns;
use Wurk\Platform\Contracts\HqBusinessFacts;
use Wurk\Platform\Contracts\HqTrends;
use Wurk\Platform\Contracts\LoyaltyCards;
use Wurk\Platform\Contracts\MenuCounts;
use Wurk\Platform\Contracts\MoneyFinders;
use Wurk\Platform\Contracts\MoneyOwed;
use Wurk\Platform\Contracts\NeedsYouNow;
use Wurk\Platform\Contracts\NextOpening;
use Wurk\Platform\Contracts\OwnerDigest;
use Wurk\Platform\Contracts\PlatformCredit;
use Wurk\Platform\Contracts\PlatformMetrics;
use Wurk\Platform\Contracts\PublicBrand;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Platform\Contracts\QuickWins;
use Wurk\Platform\Contracts\ReadySteps;
use Wurk\Platform\Contracts\RecentlyDeleted;
use Wurk\Platform\Contracts\ReceptionistTools;
use Wurk\Platform\Contracts\RetentionTools;
use Wurk\Platform\Contracts\SalesTools;
use Wurk\Platform\Contracts\SearchPings;
use Wurk\Platform\Contracts\SitePhotos;
use Wurk\Platform\Contracts\SupportSessions;
use Wurk\Platform\Contracts\TeamHours;
use Wurk\Platform\Contracts\TeamTakings;
use Wurk\Platform\Contracts\TodayList;
use Wurk\Platform\Contracts\WurkResults;
use Wurk\Platform\Database\AppTimezoneSQLiteConnection;
use Wurk\Platform\Database\DatesPast2038Connection;
use Wurk\Platform\I18n\StoreAwareLoader;
use Wurk\Platform\Modules\ModuleRegistry;
use Wurk\Platform\Modules\ModuleServiceProvider;
use Wurk\Platform\Navigation\NavigationBuilder;
use Wurk\Platform\Navigation\RegisteredMenuCounts;
use Wurk\Platform\Support\AssistantRegistry;
use Wurk\Platform\Support\AudienceFiltersRegistry;
use Wurk\Platform\Support\AudienceRegistry;
use Wurk\Platform\Support\BreakdownRegistry;
use Wurk\Platform\Support\BusinessSetupRegistry;
use Wurk\Platform\Support\ConfiguredPlatformCredit;
use Wurk\Platform\Support\DeletedRegistry;
use Wurk\Platform\Support\ExportRegistry;
use Wurk\Platform\Support\FactRegistry;
use Wurk\Platform\Support\FinishedVisitsRegistry;
use Wurk\Platform\Support\GetStartedRegistry;
use Wurk\Platform\Support\GlobalSearchRegistry;
use Wurk\Platform\Support\HealthRegistry;
use Wurk\Platform\Support\HqTrendRegistry;
use Wurk\Platform\Support\MetricsRegistry;
use Wurk\Platform\Support\MoneyFindersRegistry;
use Wurk\Platform\Support\MoneyOwedRegistry;
use Wurk\Platform\Support\NeedsYouRegistry;
use Wurk\Platform\Support\NoBusinessFacts;
use Wurk\Platform\Support\NoLoyaltyCards;
use Wurk\Platform\Support\NoNextOpening;
use Wurk\Platform\Support\NoPublicBrand;
use Wurk\Platform\Support\NoPushNotifications;
use Wurk\Platform\Support\NoSearchPings;
use Wurk\Platform\Support\NoSitePhotos;
use Wurk\Platform\Support\NoSupportSessions;
use Wurk\Platform\Support\OwnerDigestRegistry;
use Wurk\Platform\Support\QuickWinsRegistry;
use Wurk\Platform\Support\ReadyStepsRegistry;
use Wurk\Platform\Support\ReceptionistRegistry;
use Wurk\Platform\Support\ReportRegistry;
use Wurk\Platform\Support\RetentionToolsRegistry;
use Wurk\Platform\Support\SalesRegistry;
use Wurk\Platform\Support\TeamHoursRegistry;
use Wurk\Platform\Support\TeamTakingsRegistry;
use Wurk\Platform\Support\TileRegistry;
use Wurk\Platform\Support\TodayRegistry;
use Wurk\Platform\Support\TrendRegistry;
use Wurk\Platform\Support\WurkResultsRegistry;

/**
 * Registered in bootstrap/providers.php. Boots the Platform module itself and then
 * registers every other installed module in dependency order.
 */
final class PlatformServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        // Year 2038 (18.4b): MySQL timestamp columns are created as DATETIME.
        Connection::resolverFor('mysql', fn ($pdo, string $database, string $prefix, array $config) => new DatesPast2038Connection($pdo, $database, $prefix, $config));
        // Dates bound to queries are moved to the app's zone first, as stored (fix, 18 Nov 2026).
        Connection::resolverFor('sqlite', fn ($pdo, string $database, string $prefix, array $config) => new AppTimezoneSQLiteConnection($pdo, $database, $prefix, $config));
        $this->app->singleton(DashboardTiles::class, TileRegistry::class);
        $this->app->singleton(DashboardTrends::class, TrendRegistry::class); // 125.2
        $this->app->singleton(HqTrends::class, HqTrendRegistry::class); // 125.4: HQ's own trends, a separate registry
        $this->app->singleton(HqBreakdowns::class, BreakdownRegistry::class);
        $this->app->singleton(HqBusinessFacts::class, FactRegistry::class); // 125.4
        $this->app->singleton(TodayList::class, TodayRegistry::class); // 26.2: the team's Today
        $this->app->singleton(WurkResults::class, WurkResultsRegistry::class); // 85: what WURK brought the business
        $this->app->singleton(QuickWins::class, QuickWinsRegistry::class); // 85: the first week's quick wins
        $this->app->singleton(GetStarted::class, GetStartedRegistry::class); // 128.3: each module's "Get started"
        $this->app->singleton(ReadySteps::class, ReadyStepsRegistry::class); // 115.1: "Get your business ready"
        $this->app->singleton(MenuCounts::class, RegisteredMenuCounts::class); // 122.5
        $this->app->singleton(GlobalSearch::class, GlobalSearchRegistry::class); // 99: the top bar's search
        $this->app->singleton(MoneyFinders::class, MoneyFindersRegistry::class); // 87: money waiting to be found
        $this->app->singleton(NeedsYouNow::class, NeedsYouRegistry::class); // 26.3: Home's "Needs you now"
        $this->app->singleton(TeamHours::class, TeamHoursRegistry::class); // 26.4: the roster
        $this->app->singleton(TeamTakings::class, TeamTakingsRegistry::class); // 26.4: commission
        $this->app->singleton(BusinessReports::class, ReportRegistry::class);
        $this->app->singleton(PlatformMetrics::class, MetricsRegistry::class);
        $this->app->singleton(AudienceSegments::class, AudienceRegistry::class);
        $this->app->singleton(AudienceFilters::class, AudienceFiltersRegistry::class); // 119.1
        $this->app->singleton(RetentionTools::class, RetentionToolsRegistry::class); // 121.1
        $this->app->singleton(AssistantTools::class, AssistantRegistry::class);
        $this->app->singleton(ReceptionistTools::class, ReceptionistRegistry::class); // 19.2
        $this->app->singleton(OwnerDigest::class, OwnerDigestRegistry::class); // 21.6
        $this->app->singleton(BusinessSetup::class, BusinessSetupRegistry::class); // 23.1
        $this->app->singleton(MoneyOwed::class, MoneyOwedRegistry::class); // 23.5
        $this->app->singleton(FinishedVisits::class, FinishedVisitsRegistry::class); // 25.3: who to ask for a review
        $this->app->extend('translation.loader', fn (Loader $loader) => new StoreAwareLoader($loader)); // reviewed translations over the files (24.2)
        $this->app->singleton(SalesTools::class, SalesRegistry::class); // 19.5
        $this->app->singleton(HealthSignals::class, HealthRegistry::class);
        $this->app->singleton(DataExports::class, ExportRegistry::class);
        $this->app->singleton(RecentlyDeleted::class, DeletedRegistry::class);
        $this->app->bind(SupportSessions::class, NoSupportSessions::class); // the Support module answers for real
        $this->app->bind(PlatformCredit::class, ConfiguredPlatformCredit::class); // 28.3: the Marketing module's admin setting takes over
        $this->app->bind(NextOpening::class, NoNextOpening::class); // 35: Bookings tells the directory
        $this->app->bind(SitePhotos::class, NoSitePhotos::class); // 33: the Website module's media
        $this->app->bind(BusinessFacts::class, NoBusinessFacts::class); // 31: the Website module tells what's published
        $this->app->bind(PublicBrand::class, NoPublicBrand::class); // 125.6: the Website module tells the business's look
        $this->app->bind(SearchPings::class, NoSearchPings::class); // 28.4: the Marketing module sends IndexNow pings
        $this->app->bind(PushNotifications::class, NoPushNotifications::class); // the Push module sends for real (26.2)
        $this->app->bind(LoyaltyCards::class, NoLoyaltyCards::class); // the Loyalty module for real (26.5)

        $this->app->singleton(
            ModuleRegistry::class,
            fn (): ModuleRegistry => new ModuleRegistry($this->app->basePath('modules')),
        );

        $registry = $this->app->make(ModuleRegistry::class);

        foreach ($registry->all() as $manifest) {
            if ($manifest->key === 'platform') {
                continue;
            }

            if (! class_exists($manifest->providerClass())) {
                throw new \RuntimeException("Module [{$manifest->name}] has no autoloadable provider {$manifest->providerClass()}. Run `composer dump-autoload`.");
            }

            $this->app->register($manifest->providerClass());
        }
    }

    /**
     * @return list<array{label: string, route: string, icon?: string, section?: string, permission?: string, order?: int}>
     */
    public function menu(): array
    {
        return [
            ['label' => 'Design system', 'route' => 'platform.design', 'icon' => 'palette', 'section' => 'Platform', 'order' => 900],
        ];
    }

    protected function bootModule(): void
    {
        // Sprint 99: the top bar's search finds the back office's own screens ("leads" → Leads), on both back offices.
        foreach (['business', 'hq'] as $surface) {
            app(GlobalSearch::class)->register($surface, 'Screens', 10, function (string $q, Request $request): array {
                $needle = mb_strtolower($q);

                return array_values(array_map(fn (array $i) => ['title' => (string) $i['label'], 'detail' => (string) $i['section'], 'href' => (string) $i['href']],
                    array_filter(app(NavigationBuilder::class)->build($request),
                        fn (array $i) => str_contains(mb_strtolower((string) $i['label']), $needle) || str_contains(mb_strtolower((string) $i['section']), $needle))));
            });
        }
        $this->loadViewsFrom($this->modulePath('resources/views'), 'platform');
        // A signed link stays valid when the customer picks their language (24.3) or it's tagged by where it was shared (23.3).
        ValidateSignature::except(['lang', 'utm_source']);
        if ($this->app->runningInConsole()) {
            $this->commands([
                ListModulesCommand::class,
                MakeModuleCommand::class,
            ]);
        }
    }
}
