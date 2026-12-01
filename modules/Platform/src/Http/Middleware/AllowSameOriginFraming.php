<?php

declare(strict_types=1);

namespace Wurk\Platform\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Wurk\Platform\Support\Framing;

/**
 * Lets WURK's own pages frame this route (never another site). As route middleware, ahead of any rate limit, so
 * whatever the route answers — the page, a "too many requests" or a not-found — can show inside the frame.
 */
final class AllowSameOriginFraming
{
    public function handle(Request $request, Closure $next): Response
    {
        Framing::allowSameOrigin($request);

        return $next($request);
    }
}
