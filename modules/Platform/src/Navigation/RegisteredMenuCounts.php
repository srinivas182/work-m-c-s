<?php

declare(strict_types=1);

namespace Wurk\Platform\Navigation;

use Wurk\Platform\Contracts\MenuCounts;

/** The menu counts modules register (122.5). */
final class RegisteredMenuCounts implements MenuCounts
{
    /** @var array<string, \Closure(): int> */
    private array $counts = [];

    public function register(string $route, \Closure $count): void
    {
        $this->counts[$route] = $count;
    }

    public function for(string $route): ?int
    {
        if (! isset($this->counts[$route])) {
            return null;
        }
        try {
            $n = ($this->counts[$route])();
        } catch (\Throwable $e) {
            report($e); // a count never breaks the menu

            return null;
        }

        return $n > 0 ? $n : null;
    }
}
