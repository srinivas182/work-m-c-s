<?php

declare(strict_types=1);

namespace Wurk\Platform\Support;

use Throwable;
use Wurk\Platform\Contracts\GetStarted;

/** Sprint 128.3: modules' "Get started" checklists (see the contract). */
final class GetStartedRegistry implements GetStarted
{
    /** @var array<string, array{title: string, routes: list<string>, steps: list<array<string, mixed>>, applies: \Closure}> */
    private array $modules = [];

    private ?\Closure $dismissed = null;

    public function register(string $module, string $title, array $routes, array $steps, \Closure $applies): void
    {
        $this->modules[$module] = ['title' => $title, 'routes' => $routes, 'steps' => $steps, 'applies' => $applies];
    }

    public function dismissedFrom(\Closure $dismissed): void
    {
        $this->dismissed = $dismissed;
    }

    public function has(string $module): bool
    {
        return isset($this->modules[$module]);
    }

    public function forRoute(string $route): ?array
    {
        foreach ($this->modules as $key => $m) {
            if (! in_array($route, $m['routes'], true)) {
                continue;
            }
            try {
                if (! ($m['applies'])() || in_array($key, $this->dismissed === null ? [] : (array) ($this->dismissed)(), true)) {
                    return null;
                }
                $steps = array_map(fn (array $s): array => ['title' => (string) $s['title'], 'url' => self::url($s['url'] ?? null), 'done' => (bool) ($s['done'])()], $m['steps']);
            } catch (Throwable $e) {
                report($e); // a checklist never breaks the page it sits on

                return null;
            }
            $done = count(array_filter($steps, fn (array $s) => $s['done']));

            return $done === count($steps) ? null : ['module' => (string) $key, 'title' => $m['title'], 'steps' => array_values($steps), 'done' => $done];
        }

        return null;
    }

    private static function url(mixed $url): ?string
    {
        $url = $url instanceof \Closure ? $url() : $url;

        return is_string($url) && $url !== '' ? $url : null;
    }
}
