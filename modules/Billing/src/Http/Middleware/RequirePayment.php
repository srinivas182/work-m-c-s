<?php

declare(strict_types=1);

namespace Wurk\Billing\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Wurk\Billing\Support\BillingStatus;
use Wurk\Billing\Support\Dunning;
use Wurk\Tenancy\Contracts\TenantContext;

/** A business that hasn't paid (or whose trial has ended) can only reach Billing. */
final readonly class RequirePayment
{
    public function __construct(private TenantContext $context, private BillingStatus $status, private Dunning $dunning) {}

    public function handle(Request $request, Closure $next): Response
    {
        $route = (string) $request->route()?->getName();
        // Owners can always download their data (POPIA), even when closed or unpaid (30b).
        $open = str_starts_with($route, 'tenant.billing') || in_array($route, ['tenant.data', 'tenant.data.export', 'tenant.data.download'], true);
        if ($this->context->has() && ! $open && $this->status->needsPayment($this->context->id())) {
            return redirect()->route('tenant.billing');
        }

        // Paused (30b): everything but the website rests; say so on every page, with the way back.
        if ($this->context->has() && ($until = $this->status->pausedUntil($this->context->id())) !== null) {
            $request->attributes->set('wurk.banner', [
                'tone' => 'info',
                'message' => 'Your business is paused until '.$until->timezone('Africa/Johannesburg')->format('j F Y').'. Your website and chat stay on; bookings, the shop and the rest are resting.',
                'action' => ['label' => 'Resume now', 'href' => route('tenant.billing').'#pause'],
            ]);
        }

        // Dunning grace (days 1–7): full service, with a banner on every page.
        if ($this->context->has() && $this->dunning->stage($this->context->id()) === 'grace') {
            // On the request, never Inertia::share(): shared state outlives the request in
            // long-running Octane workers and would leak this banner to other businesses.
            $request->attributes->set('wurk.banner', [
                'tone' => 'danger',
                'message' => 'We couldn’t take your last payment. Pay now to keep everything running.',
                'action' => ['label' => 'Pay now', 'href' => route('tenant.billing')],
            ]);
        }

        return $next($request);
    }
}
