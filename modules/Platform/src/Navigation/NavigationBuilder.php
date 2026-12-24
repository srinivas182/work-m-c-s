<?php

declare(strict_types=1);

namespace Wurk\Platform\Navigation;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Routing\UrlGenerator;
use Wurk\Platform\Contracts\MenuChoices;
use Wurk\Platform\Contracts\MenuCounts;
use Wurk\Platform\Modules\ModuleServiceProvider;

/**
 * Builds the back-office menu from every module's menu() declaration.
 *
 * Items whose route does not exist are skipped, so a module can declare an item
 * for a route that is only registered in some environments or packages.
 * Items with a permission are shown only to people who hold it (via the Gate).
 */
final class NavigationBuilder
{
    public function __construct(
        private readonly Application $app,
        private readonly Router $router,
        private readonly UrlGenerator $url,
        private readonly Gate $gate,
    ) {}

    /** @var list<array{label: string, href: string}> */
    private array $hidden = [];

    /** @var list<array{route: string, label: string, section: string, shown: bool, locked: bool}> */
    private array $choosable = [];

    /**
     * Sprint 115.2: every item this person could have in the business's menu, in menu order, and whether it is in it —
     * for "Your menu".
     *
     * @return list<array{route: string, label: string, section: string, shown: bool, locked: bool}>
     */
    public function choosable(Request $request): array
    {
        $this->build($request);

        return $this->choosable;
    }

    /**
     * Sprint 111: what the business's package includes but its menu leaves out, as not fitting it (Tables in a salon).
     *
     * @return list<array{label: string, href: string}>
     */
    public function hidden(Request $request): array
    {
        $this->build($request);

        return $this->hidden;
    }

    /**
     * @return list<array{label: string, href: string, icon: string, section: string, active: bool, count: int|null}>
     */
    public function build(Request $request): array
    {
        $this->hidden = [];
        $this->choosable = [];
        $choosable = [];
        // Sprint 115.2: what the business left out of its menu ("Your menu"), when a module keeps that.
        $ownerHidden = app()->bound(MenuChoices::class) ? app(MenuChoices::class)->hidden() : [];
        $items = [];
        $routes = []; // each item's route name, by position (Sprint 108)
        $placed = $this->placed($request);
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
                    // Sprint 111: kept out of the menu, but listed in Plan & usage so the owner can still find it.
                    if (array_diff($route->parameterNames(), array_keys(array_filter($this->url->getDefaultParameters(), fn ($v) => $v !== null && $v !== ''))) === []) {
                        $this->hidden[] = ['label' => __($entry['label']), 'href' => $this->url->route($entry['route'], [], false)];
                    }

                    continue;
                }

                // A business's item on a page outside any business has no {tenant} to link to.
                if (array_diff($route->parameterNames(), array_keys(array_filter($this->url->getDefaultParameters(), fn ($v) => $v !== null && $v !== ''))) !== []) {
                    continue;
                }
                $href = $this->url->route($entry['route'], [], false);
                // Sprint 67: config/navigation.php decides the group and the place; otherwise the module's own choice.
                [$section, $order] = $placed[$entry['route']] ?? [$entry['section'] ?? 'Main', 100_000 + ($entry['order'] ?? 100)];
                // Sprint 115.2: what the owner left out of the menu ("Your menu") — still listed in Plan & usage.
                $ownerHid = in_array($entry['route'], $ownerHidden, true) && ! in_array($entry['route'], MenuChoices::LOCKED, true);
                $choosable[] = ['route' => $entry['route'], 'label' => __($entry['label']), 'section' => __($section), 'order' => $order,
                    'shown' => ! $ownerHid, 'locked' => in_array($entry['route'], MenuChoices::LOCKED, true)];
                if ($ownerHid) {
                    $this->hidden[] = ['label' => __($entry['label']), 'href' => $href];

                    continue;
                }
                $routes[count($items)] = $entry['route'];
                if ($request->isMethod('GET') && $request->routeIs($entry['route'])) {
                    $this->app->make(MenuCounts::class)->seen($entry['route']); // 129: opening it clears its "new" count
                }
                $items[] = new NavigationItem(
                    label: __($entry['label']), // the person's language (24.1)
                    href: $href,
                    icon: $entry['icon'] ?? 'circle',
                    section: __($section),
                    order: $order,
                    active: $request->routeIs($entry['route'], $entry['route'].'.*'),
                    count: $this->app->make(MenuCounts::class)->for($entry['route']),
                );
            }
        }

        // Sprint 108: on Job settings (tenant.jobs.settings) only that item is current, not Jobs (tenant.jobs) as well:
        // the most specific active route wins.
        $exact = array_keys(array_filter($routes, fn (string $r, int $i) => $items[$i]->active && $request->routeIs($r), ARRAY_FILTER_USE_BOTH));
        if ($exact !== []) {
            foreach ($items as $i => $item) {
                if ($item->active && ! in_array($i, $exact, true)) {
                    $items[$i] = new NavigationItem($item->label, $item->href, $item->icon, $item->section, $item->order, false, $item->count);
                }
            }
        }

        usort($items, fn (NavigationItem $a, NavigationItem $b) => [$a->order, $a->label] <=> [$b->order, $b->label]);
        usort($choosable, fn (array $a, array $b) => [$a['order'], $a['label']] <=> [$b['order'], $b['label']]);
        $this->choosable = array_map(fn (array $c) => ['route' => $c['route'], 'label' => $c['label'], 'section' => $c['section'], 'shown' => $c['shown'], 'locked' => $c['locked']], $choosable);

        return array_map(fn (NavigationItem $item) => $item->toArray(), $items);
    }

    /**
     * route => [group, place] from config/navigation.php: groups in the order written, items in the order written; an item
     * listed twice goes to the first group that takes it.
     *
     * @return array<string, array{0: string, 1: int}>
     */
    private function placed(Request $request): array
    {
        $placed = [];
        $g = 0;
        $onlyWith = (array) config('navigation.only_with', []);
        foreach ((array) config('navigation.groups', []) as $group => $routes) {
            $g++;
            // Sprint 116.3: a group for one module takes its items only when the business has that module.
            if (isset($onlyWith[$group]) && ! $this->gate->forUser($request->user())->allows('use-module', (string) $onlyWith[$group])) {
                continue;
            }
            foreach (array_values((array) $routes) as $i => $route) {
                $placed[(string) $route] ??= [(string) $group, $g * 1000 + $i]; // the first group that takes it
            }
        }

        return $placed;
    }
}
