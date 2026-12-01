<?php

declare(strict_types=1);

namespace Wurk\Platform\Support;

use Illuminate\Http\Request;

/**
 * Every page refuses to be framed (Security's headers), except one a controller marks here: WURK's own pages may then
 * frame it, never another site. Signup's live preview of a design uses it (Sprint 27.3).
 */
final class Framing
{
    public const SAME_ORIGIN = 'wurk.frameable-by-self';

    public static function allowSameOrigin(Request $request): void
    {
        $request->attributes->set(self::SAME_ORIGIN, true);
    }

    public static function sameOriginAllowed(Request $request): bool
    {
        return $request->attributes->get(self::SAME_ORIGIN) === true;
    }
}
