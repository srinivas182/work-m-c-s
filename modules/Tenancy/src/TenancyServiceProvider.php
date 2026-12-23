<?php

declare(strict_types=1);

namespace Wurk\Tenancy;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Log\Context\Repository as LogContext;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Routing\Router;
use Illuminate\Routing\RouteRegistrar;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Laravel\Octane\Events\RequestReceived;
use Laravel\Octane\Events\RequestTerminated;
use Wurk\Platform\Contracts\GlobalSearch;
use Wurk\Platform\Contracts\HqTrends;
use Wurk\Platform\Modules\ModuleServiceProvider;
use Wurk\Tenancy\Actions\TenantProvisioning;
use Wurk\Tenancy\Console\CheckCustomDomainsCommand;
use Wurk\Tenancy\Console\ClearMovedCommand;
use Wurk\Tenancy\Console\CreateTenantCommand;
use Wurk\Tenancy\Console\MigrateShardsCommand;
use Wurk\Tenancy\Console\MoveTenantCommand;
use Wurk\Tenancy\Console\RegisterShardCommand;
use Wurk\Tenancy\Console\RepointShardCommand;
use Wurk\Tenancy\Console\RestoreTenantCommand;
use Wurk\Tenancy\Console\RunForTenantsCommand;
use Wurk\Tenancy\Context\TenantContextManager;
use Wurk\Tenancy\Contracts\BranchDirectory;
use Wurk\Tenancy\Contracts\CustomDomains;
use Wurk\Tenancy\Contracts\CustomHostnames;
use Wurk\Tenancy\Contracts\ShardStatus;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;
use Wurk\Tenancy\Contracts\TenantProvisioner;
use Wurk\Tenancy\Domains\CloudflareHostnames;
use Wurk\Tenancy\Domains\CustomDomainManager;
use Wurk\Tenancy\Http\Middleware\InitializeTenancyByDomain;
use Wurk\Tenancy\Http\Middleware\InitializeTenancyByPath;
use Wurk\Tenancy\Http\Middleware\KeepCustomHost;
use Wurk\Tenancy\Http\Middleware\ServeCustomDomains;
use Wurk\Tenancy\Listeners\ForgetTenantContext;
use Wurk\Tenancy\Models\Branch;
use Wurk\Tenancy\Models\Tenant;
use Wurk\Tenancy\Policies\BranchPolicy;
use Wurk\Tenancy\Policies\TenantPolicy;
use Wurk\Tenancy\Resolution\EloquentTenantDirectory;
use Wurk\Tenancy\Support\Branches;
use Wurk\Tenancy\Support\HandleRules;
use Wurk\Tenancy\Support\ShardStatusReport;

final class TenancyServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        // Every {handle} route (business sites, shop, bookings, referral links, the portal) refuses reserved handles —
        // e.g. my.{root} is My WURK, never a business's site. Global patterns apply when routes are created, so here.
        $this->app->make(Router::class)->pattern('handle', HandleRules::routePattern());
        $this->app->bind(BranchDirectory::class, Branches::class);
        $this->app->singleton(TenantProvisioner::class, TenantProvisioning::class);
        $this->app->singleton(TenantContext::class, TenantContextManager::class);
        $this->app->singleton(TenantDirectory::class, EloquentTenantDirectory::class);
        $this->app->bind(ShardStatus::class, ShardStatusReport::class);
        $this->app->bind(CustomHostnames::class, CloudflareHostnames::class); // Sprint 17.3
        $this->app->bind(CustomDomains::class, CustomDomainManager::class);
    }

    /**
     * @return list<string|array<string, string>>
     */
    public function permissions(): array
    {
        return [
            ['key' => 'tenants.view', 'label' => 'See businesses', 'scope' => 'platform'],
            ['key' => 'tenants.manage', 'label' => 'Create, suspend and change businesses', 'scope' => 'platform'],
            ['key' => 'shards.manage', 'label' => 'Manage tenant databases', 'scope' => 'platform'],
            ['key' => 'branches.view', 'label' => 'See branches'],
            ['key' => 'branches.manage', 'label' => 'Add and change branches'],
        ];
    }

    /**
     * @return list<array{label: string, route: string, icon?: string, section?: string, permission?: string, order?: int}>
     */
    public function menu(): array
    {
        return [
            ['label' => 'Businesses', 'route' => 'admin.businesses.index', 'icon' => 'building', 'section' => 'Platform', 'permission' => 'tenants.view', 'order' => 20],
            ['label' => 'Domains', 'route' => 'admin.domains', 'icon' => 'globe', 'section' => 'Platform', 'permission' => 'tenants.view', 'order' => 21],
        ];
    }

    protected function bootModule(): void
    {
        // 125.4: sign-ups day by day on HQ's dashboard (real businesses, not agents' demos).
        $this->callAfterResolving(HqTrends::class, fn (HqTrends $t) => $t->register('tenancy.signups', 20, 'New businesses', 'count',
            fn (): bool => true,
            fn (CarbonImmutable $from, CarbonImmutable $to): int => Tenant::query()->where('created_at', '>=', $from)->where('created_at', '<', $to)
                ->where(fn ($q) => $q->whereNull('is_demo')->orWhere('is_demo', false))->count()));
        // Sprint 99: businesses in WURK HQ's top bar search — by name or web address.
        app(GlobalSearch::class)->register('hq', 'Businesses', 20, fn (string $q): array => Tenant::query()
            ->where(fn ($w) => $w->where('name', 'like', '%'.$q.'%')->orWhere('handle', 'like', '%'.mb_strtolower($q).'%'))
            ->orderBy('name')->limit(6)->get()
            ->map(fn (Tenant $t) => ['title' => (string) $t->name, 'detail' => $t->handle.' · '.$t->status, 'href' => route('admin.businesses.show', ['tenant' => $t->id], false)])->all());
        Gate::policy(Tenant::class, TenantPolicy::class);
        Gate::policy(Branch::class, BranchPolicy::class);

        $this->registerRouteMacros();
        // 17.3: owners' own domains are served as their WURK address — before the router picks a route.
        $this->app->make(Kernel::class)->prependMiddleware(ServeCustomDomains::class);
        $this->app->make(Kernel::class)->prependMiddlewareToGroup('web', KeepCustomHost::class); // 73: and the visitor stays on it
        $this->resetContextBetweenUnitsOfWork();
        $this->restoreContextInQueuedJobs();

        if ($this->app->runningInConsole()) {
            $this->commands([
                RegisterShardCommand::class,
                RepointShardCommand::class,
                MigrateShardsCommand::class,
                CreateTenantCommand::class,
                RunForTenantsCommand::class,
                MoveTenantCommand::class,
                RestoreTenantCommand::class,
                ClearMovedCommand::class,
                CheckCustomDomainsCommand::class,
            ]);
        }
        $this->callAfterResolving(Schedule::class, function (Schedule $s): void {
            $s->command('tenants:clear-moved')->dailyAt('04:13')->onOneServer(); // 18.4a
            $s->command('domains:check')->everyFiveMinutes()->onOneServer()->withoutOverlapping(); // 17.3: pending domains
            $s->command('domains:check --all')->dailyAt('03:25')->onOneServer()->withoutOverlapping(); // and lapsed ones
        });
    }

    /**
     * Route::tenant(fn () => …)       app.{root}/{tenant}/…  (business back office; signed-in
     *                                   users only, checked before the business is looked up so
     *                                   unauthenticated visitors cannot probe which handles exist)
     * Route::tenantSite(fn () => …)   {handle}.{root} or custom domain (public site)
     */
    private function registerRouteMacros(): void
    {
        $this->app->make(Router::class)->middlewareGroup('tenant.back-office', []);

        Route::macro('tenant', function (Closure $routes, bool $requiresAuth = true): RouteRegistrar {
            $registrar = Route::domain((string) config('wurk.domains.app'))
                ->prefix('{tenant}')
                ->where(['tenant' => HandleRules::routePattern()])
                // "tenant.back-office" is an extension point: other modules push middleware
                // into it (e.g. Security's "this business requires MFA").
                ->middleware($requiresAuth ? ['web', 'auth', InitializeTenancyByPath::class, 'tenant.back-office'] : ['web', InitializeTenancyByPath::class]);
            $registrar->group($routes);

            return $registrar;
        });

        Route::macro('tenantSite', function (Closure $routes): RouteRegistrar {
            $registrar = Route::middleware(['web', InitializeTenancyByDomain::class]);
            $registrar->group($routes);

            return $registrar;
        });
    }

    private function resetContextBetweenUnitsOfWork(): void
    {
        $events = [JobProcessed::class, JobExceptionOccurred::class];

        if (class_exists(RequestReceived::class)) {
            $events[] = RequestReceived::class;
            $events[] = RequestTerminated::class;
        }

        Event::listen($events, ForgetTenantContext::class);
    }

    /**
     * The tenant id travels inside Laravel's job context; when a worker picks the
     * job up, enter that tenant before the job runs.
     */
    private function restoreContextInQueuedJobs(): void
    {
        Context::hydrated(function (LogContext $context): void {
            $tenantId = $context->get(TenantContextManager::CONTEXT_KEY);

            if (! is_string($tenantId)) {
                return;
            }

            $tenant = Tenant::query()->find($tenantId);

            if ($tenant !== null) {
                $this->app->make(TenantContext::class)->enter($tenant);
            }
        });
    }
}
