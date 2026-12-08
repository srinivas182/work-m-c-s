<?php

declare(strict_types=1);

namespace Wurk\Platform\Navigation;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Routing\UrlGenerator;
use Wurk\Platform\Modules\ModuleServiceProvider;

/**
 * Builds the back-office menu from every module's menu() declaration.
 *
 * Items whose route does not exist are skipped, so a module can declare an item
 * for a route that is only registered in some environments or packages.
 * Items with a permission are shown only to people who hold it (via the Gate).
 */
final readonly class NavigationBuilder
{
    public function __construct(
        private Application $app,
        private Router $router,
        private UrlGenerator $url,
        private Gate $gate,
    ) {}

    /**
     * @return list<array{label: string, href: string, icon: string, section: string, active: bool}>
     */
    public function build(Request $request): array
    {
        $items = [];
        $placed = self::placed();
        foreach ($this->app->getProviders(ModuleServiceProvider::class) as $provider) {
            if (! $provider instanceof ModuleServiceProvider) {
                continue;
            }

            foreach ($provider->menu() as $entry) {
                $route = $this->router->getRoutes()->getByName($entry['route']);
                if ($route === null) {
                    continue;
                }

                // Items belong to the back office they live on (admin vs business host).
                $domain = $route->getDomain();
                if ($domain !== null && strtolower($domain) !== strtolower($request->getHost())) {
                    continue;
                }

                if (isset($entry['permission']) && ! $this->gate->forUser($request->user())->allows($entry['permission'])) {
                    continue;
                }

                // Business modules appear only when the business's package includes them.
                if (isset($entry['entitlement']) && ! $this->gate->forUser($request->user())->allows('use-module', $entry['entitlement'])) {
                    continue;
                }

                // Sprint 103: an item the business has switched off (e.g. Jobs in a salon), decided by the module.
                if (isset($entry['shown']) && is_string($entry['shown']) && class_exists($entry['shown']) && ! (bool) app($entry['shown'])()) {
                    continue;
                }

                // A business's item on a page outside any business has no {tenant} to link to.
                if (array_diff($route->parameterNames(), array_keys(array_filter($this->url->getDefaultParameters(), fn ($v) => $v !== null && $v !== ''))) !== []) {
                    continue;
                }
                $href = $this->url->route($entry['route'], [], false);
                // Sprint 67: config/navigation.php decides the group and the place; otherwise the module's own choice.
                [$section, $order] = $placed[$entry['route']] ?? [$entry['section'] ?? 'Main', 100_000 + ($entry['order'] ?? 100)];
                $items[] = new NavigationItem(
                    label: __($entry['label']), // the person's language (24.1)
                    href: $href,
                    icon: $entry['icon'] ?? 'circle',
                    section: __($section),
                    order: $order,
                    active: $request->routeIs($entry['route'], $entry['route'].'.*'),
                );
            }
        }

        usort($items, fn (NavigationItem $a, NavigationItem $b) => [$a->order, $a->label] <=> [$b->order, $b->label]);

        return array_map(fn (NavigationItem $item) => $item->toArray(), $items);
    }

    /**
     * route => [group, place] from config/navigation.php: groups in the order written, items in the order written.
     *
     * @return array<string, array{0: string, 1: int}>
     */
    private static function placed(): array
    {
        $placed = [];
        $g = 0;
        foreach ((array) config('navigation.groups', []) as $group => $routes) {
            $g++;
            foreach (array_values((array) $routes) as $i => $route) {
                $placed[(string) $route] = [(string) $group, $g * 1000 + $i];
            }
        }

        return $placed;
    }
}
