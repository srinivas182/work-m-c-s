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

    /**
     * 129: "new since you last looked" — leads or customers added since this person last opened that item (a week,
     * the first time). Opening the item clears it. @param \Closure(\Carbon\CarbonImmutable): int $count given the moment they last looked
     */
    public function registerNew(string $route, \Closure $count): void;

    /** 129: this person has just opened the item (the menu calls it for the page being shown). */
    public function seen(string $route): void;

    /** A first look counts what came in over this many days. */
    public const FIRST_LOOK_DAYS = 7;

    /** The count for a menu item, or null when there's none (or it's 0, or it failed: a count never breaks the menu). */
    public function for(string $route): ?int;
}
