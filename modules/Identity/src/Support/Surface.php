<?php

declare(strict_types=1);

namespace Wurk\Identity\Support;

use Illuminate\Http\Request;
use Wurk\Tenancy\Contracts\CustomDomains;

/** Which surface a request is for: WURK staff (admin), businesses (app), or a business's customers on its own site (portal). */
final class Surface
{
    public const ADMIN = 'admin';

    public const APP = 'app';

    /** A business's customer portal on its own address (Sprint 13.6). */
    public const PORTAL = 'portal';

    /** My WURK: a customer's businesses in one place (Sprint 13.8). */
    public const MY = 'my';

    public static function of(Request $request): string
    {
        // 73: a business's own domain (ServeCustomDomains noted it): its customer portal, as on {handle}.{root}.
        if (is_string($request->attributes->get(CustomDomains::REQUEST_HOST))) {
            return self::PORTAL;
        }
        $host = strtolower($request->getHost());

        return match (true) {
            $host === strtolower((string) config('wurk.domains.admin')) => self::ADMIN,
            $host === strtolower((string) config('wurk.domains.app')) => self::APP,
            $host === strtolower((string) config('wurk.domains.my')) => self::MY,
            // A business's WURK address ({handle}.{root}); sessions are host-only (SESSION_DOMAIN=null).
            str_ends_with($host, '.'.strtolower((string) config('wurk.domains.root'))) => self::PORTAL,
            default => self::APP,
        };
    }

    /** @return array{idle: int, absolute: int, remember: bool} */
    public static function sessionPolicy(string $surface): array
    {
        /** @var array{idle: int, absolute: int, remember: bool} */
        return config("wurk.identity.sessions.{$surface}");
    }
}
