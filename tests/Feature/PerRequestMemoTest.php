<?php

declare(strict_types=1);

use Wurk\Access\AccessManager;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;

/*
 * 122.7: the test server runs Laravel Octane, where a singleton lives for hundreds of requests. Services that remember
 * answers "for this request" must be scoped, or a business keeps the modules (or a person the permissions) it had when
 * the worker first asked — a new business got no Website menu although its package included it.
 */
it('keeps per-request memos per request', function (string $abstract) {
    $first = app($abstract);
    app()->forgetScopedInstances(); // what Octane does between requests
    expect(app($abstract))->not->toBe($first);
})->with([Entitlements::class, AccessManager::class, Catalog::class]);
