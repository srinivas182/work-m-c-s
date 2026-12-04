<?php

declare(strict_types=1);

namespace Wurk\Tenancy\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;
use Wurk\Tenancy\Contracts\CustomDomains;

/**
 * Sprint 73: a visitor on a business's own domain stays on it. ServeCustomDomains answers the domain as the business's
 * {handle}.{root} address so the same routes match; once a route has matched, this puts the visitor's domain back, so
 * every address made from here on — the redirect after signing in to the customer portal, "back to my account", a
 * form's next page — is on the domain the visitor used, where their session cookie is. (Before, they went to
 * {handle}.{root}: signed out there, and an app screen's redirect was blocked by the browser as another site.)
 *
 * Addresses for another host (route() of a {handle}.{root} route) are unchanged; those are page visits that
 * ServeCustomDomains sends to the main domain.
 */
final class KeepCustomHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $custom = $request->attributes->get(CustomDomains::REQUEST_HOST);
        if (is_string($custom) && $custom !== '') {
            $request->headers->set('HOST', $custom);
            $request->server->set('HTTP_HOST', $custom);
            URL::setRequest($request); // addresses already worked out for the WURK address are forgotten
        }

        return $next($request);
    }
}
