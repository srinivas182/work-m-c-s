<?php

declare(strict_types=1);

namespace Wurk\Plans\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Plans\Support\ModuleCatalogue;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Route middleware "entitled:{module}" for business routes. A business without
 * the module gets a friendly "not in your package" page instead of the feature.
 */
final readonly class EnsureEntitled
{
    public function __construct(private Entitlements $entitlements, private TenantContext $context, private ModuleCatalogue $catalogue) {}

    public function handle(Request $request, Closure $next, string $module): Response
    {
        // 123.1: "marketing|shop" — any one of them is enough (coupons come with selling or with marketing).
        $any = explode('|', $module);
        if ($this->context->has() && ! collect($any)->contains(fn (string $m) => $this->entitlements->entitled($this->context->id(), $m))) {
            return Inertia::render('Plans::NotIncluded', [
                'module' => $this->catalogue->all()[$any[0]]['name'] ?? $any[0],
                // Sprint 107: straight to Billing → Change package, for whoever may change it; others are told who can.
                'upgrade' => Route::has('tenant.billing') && Gate::allows('billing.manage')
                    ? route('tenant.billing', ['tenant' => $this->context->current()->handle()]).'#change'
                    : null,
            ])->toResponse($request)->setStatusCode(403);
        }

        return $next($request);
    }
}
