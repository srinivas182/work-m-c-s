<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

/**
 * "Get started with …" (Sprint 128.3): a short checklist at the top of a module's own pages until it's set up — the
 * first product, a photo, putting it in the shop; a service, opening hours, the first booking. Each module adds its
 * steps, judged from the business's real state. Unlike "Get your business ready" (115.1) on Home, it lives where the
 * work is, and it comes back whenever a module is switched on later. The owner can put a checklist away.
 *
 * A module: register('shop', 'Get started with your shop', ['tenant.shop.products', 'tenant.shop.orders'], $steps,
 *   $applies) — $steps: list<array{title: string, url: string|\Closure(): ?string|null, done: \Closure(): bool}>,
 *   $applies: \Closure(): bool (this person may do the work and the business has the module).
 */
interface GetStarted
{
    /**
     * @param  list<string>  $routes  route names of the pages that show it
     * @param  list<array{title: string, url?: string|(\Closure(): ?string)|null, done: \Closure(): bool}>  $steps
     * @param  \Closure(): bool  $applies
     */
    public function register(string $module, string $title, array $routes, array $steps, \Closure $applies): void;

    /** Where the checklists the owner put away are kept (the Experience module). @param \Closure(): list<string> $dismissed */
    public function dismissedFrom(\Closure $dismissed): void;

    /**
     * The checklist for a page, or null when there is none, it's all done, or it was put away.
     *
     * @return array{module: string, title: string, steps: list<array{title: string, url: string|null, done: bool}>, done: int}|null
     */
    public function forRoute(string $route): ?array;

    /** Whether a module has a checklist at all (so only real ones can be put away). */
    public function has(string $module): bool;
}
