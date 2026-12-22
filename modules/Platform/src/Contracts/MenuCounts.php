<?php

declare(strict_types=1);

namespace Wurk\Platform\Contracts;

/**
 * Menu counts (122.5): a small number next to a menu item for things waiting on someone — "Bank payments to confirm (2)"
 * in HQ, so nothing that needs an action hides behind a closed menu group. Each module registers its own, by the item's
 * route; the count runs only when the menu is built for someone who can see that item, and 0 shows nothing.
 */
interface MenuCounts
{
    /** @param  \Closure(): int  $count */
    public function register(string $route, \Closure $count): void;

    /** The count for a menu item, or null when there's none (or it's 0, or it failed: a count never breaks the menu). */
    public function for(string $route): ?int;
}
