<?php

declare(strict_types=1);

namespace Wurk\Platform\Navigation;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Wurk\Platform\Contracts\MenuCounts;

/** The menu counts modules register (122.5), and "new since you last looked" counts (129). */
final class RegisteredMenuCounts implements MenuCounts
{
    /** @var array<string, \Closure(): int> */
    private array $counts = [];

    /** @var array<string, \Closure(CarbonImmutable): int> */
    private array $news = [];

    public function register(string $route, \Closure $count): void
    {
        $this->counts[$route] = $count;
    }

    public function registerNew(string $route, \Closure $count): void
    {
        $this->news[$route] = $count;
    }

    public function seen(string $route): void
    {
        if (isset($this->news[$route]) && ($key = self::key($route)) !== null) {
            Cache::forever($key, now()->toIso8601String());
        }
    }

    public function for(string $route): ?int
    {
        try {
            if (isset($this->news[$route])) {
                $at = ($key = self::key($route)) === null ? null : Cache::get($key);
                $n = ($this->news[$route])(is_string($at) ? CarbonImmutable::parse($at) : CarbonImmutable::now()->subDays(self::FIRST_LOOK_DAYS));
            } elseif (isset($this->counts[$route])) {
                $n = ($this->counts[$route])();
            } else {
                return null;
            }
        } catch (\Throwable $e) {
            report($e); // a count never breaks the menu

            return null;
        }

        return $n > 0 ? $n : null;
    }

    /** Per person, per business (a count of another business's leads would mean nothing here). */
    private static function key(string $route): ?string
    {
        $user = auth()->id();
        $tenant = request()->route('tenant');
        $tenant = is_string($tenant) ? $tenant : '';

        return $user === null ? null : "menu-seen:{$tenant}:{$user}:{$route}";
    }
}
