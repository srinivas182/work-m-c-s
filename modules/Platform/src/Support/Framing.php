<?php

declare(strict_types=1);

namespace Wurk\Platform\Support;

use Illuminate\Http\Request;

/**
 * Every page refuses to be framed (Security's headers), except routes a module names here: WURK's own pages may then
 * frame them, never another site. Decided by the route, so whatever the route answers — the page, a redirect, a rate
 * limit or a not-found — can show inside the frame. Signup's live preview of a design uses it (Sprint 27.3).
 */
final class Framing
{
    /** @var array<string, true> */
    private static array $routes = [];

    public static function allowRoute(string $name): void
    {
        self::$routes[$name] = true;
    }

    public static function sameOriginAllowed(Request $request): bool
    {
        $name = $request->route()?->getName();

        return is_string($name) && isset(self::$routes[$name]);
    }
}
