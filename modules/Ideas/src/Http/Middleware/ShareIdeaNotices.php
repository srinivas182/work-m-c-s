<?php

declare(strict_types=1);

namespace Wurk\Ideas\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Wurk\Ideas\Support\IdeaNotices;
use Wurk\Tenancy\Contracts\TenantContext;

/** Sprint 102: the thank-you pop-ups for this person in the business's back office (looked up only when a page renders). */
final readonly class ShareIdeaNotices
{
    public function __construct(private TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($this->context->has() && $user !== null) {
            $tenant = $this->context->id();
            $identity = (string) $user->getAuthIdentifier();
            // On the request, never Inertia::share() — shared state outlives the request in Octane workers.
            $request->attributes->set('wurk.notices', fn () => [
                'items' => IdeaNotices::unread($tenant, $identity),
                'read_url' => route('tenant.ideas', [], false).'/notices',
            ]);
        }

        return $next($request);
    }
}
