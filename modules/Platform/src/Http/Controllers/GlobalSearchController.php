<?php

declare(strict_types=1);

namespace Wurk\Platform\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Wurk\Platform\Contracts\GlobalSearch;

/** Sprint 99: the top bar's search — on a business's back office, or WURK HQ. */
final class GlobalSearchController
{
    public function __invoke(Request $request, GlobalSearch $search): JsonResponse
    {
        $q = mb_substr((string) $request->query('q', ''), 0, 80);
        $surface = $request->routeIs('admin.*') ? 'hq' : 'business';

        return new JsonResponse(['results' => $search->search($surface, $q, $request)]);
    }
}
