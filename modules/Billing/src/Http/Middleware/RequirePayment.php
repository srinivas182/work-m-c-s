<?php

declare(strict_types=1);

namespace Wurk\Billing\Http\Middleware;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Wurk\Billing\Support\BillingStatus;
use Wurk\Billing\Support\Dunning;
use Wurk\Billing\Support\Mandates;
use Wurk\Billing\Support\Payments;
use Wurk\Plans\Contracts\Catalog;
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
            // Sprint 111: say why — clicking Dashboard and landing back on Billing looked like a broken link.
            return redirect()->route('tenant.billing')->with('warning', __('That page opens once your business is paid up. Pay or choose a package below, and everything opens straight away.'));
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

        // The trial's last 3 days (Sprint 66), when nothing will pay by itself: a countdown on every page, with the way on.
        if ($this->context->has() && ! $request->attributes->has('wurk.banner') && ($ends = $this->trialEndsSoon($this->context->id())) !== null) {
            $days = (int) ceil(now()->diffInHours($ends) / 24);
            $request->attributes->set('wurk.banner', [
                'tone' => 'warning',
                'message' => ($days <= 1 ? 'Your free trial ends today.' : "Your free trial ends in {$days} days.")
                    .' Add a card to keep your website, bookings and orders running — nothing is charged before '.$ends->timezone('Africa/Johannesburg')->format('j F').'.',
                'action' => ['label' => 'Add a card', 'href' => route('tenant.billing')],
            ]);
        }

        return $next($request);
    }

    /** The end of a trial within 3 days that no card or debit order will pay for, or null. */
    private function trialEndsSoon(string $tenantId): ?CarbonImmutable
    {
        $sub = app(Catalog::class)->subscriptionOf($tenantId);
        if ($sub === null || $sub['status'] !== 'trial' || $sub['trial_ends_at'] === null || $sub['prepaid'] || $sub['cancel_at'] !== null) {
            return null;
        }
        $ends = CarbonImmutable::parse($sub['trial_ends_at']);
        if ($ends->isPast() || $ends->greaterThan(now()->addDays(3))) {
            return null;
        }

        return app(Payments::class)->defaultMethod($tenantId) === null && app(Mandates::class)->active($tenantId) === null ? $ends : null;
    }
}
