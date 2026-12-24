<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Middleware;
use Symfony\Component\HttpFoundation\Response;
use Wurk\Identity\Models\Identity;
use Wurk\Identity\Support\Surface;
use Wurk\Platform\Contracts\GetStarted;
use Wurk\Platform\Contracts\PublicBrand;
use Wurk\Platform\I18n\Lite;
use Wurk\Platform\I18n\Locales;
use Wurk\Platform\Money\Money;
use Wurk\Platform\Navigation\NavigationBuilder;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

final class HandleInertiaRequests extends Middleware
{
    /**
     * The root template loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Props shared with every page.
     *
     * @return array<string, mixed>
     */
    /**
     * Server-side rendering only for the public marketing site (wurk.co.za), where
     * search engines need full HTML. If the SSR process is down, Inertia falls
     * back to rendering in the browser.
     */
    public function handle(Request $request, \Closure $next): Response
    {
        config(['inertia.ssr.enabled' => (bool) config('inertia.ssr.enabled')
            || (strcasecmp($request->getHost(), (string) config('wurk.domains.root')) === 0 && (bool) config('wurk.marketing_ssr', true))]);

        return parent::handle($request, $next);
    }

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'app' => [
                'name' => config('app.name'),
                'environment' => app()->environment(),
                'surface' => Surface::of($request), // 125.1: HQ's menu wears its own colour
            ],
            // No back-office menu on a business's customer portal (the person may also be staff somewhere).
            'navigation' => fn () => Surface::of($request) === Surface::PORTAL ? [] : app(NavigationBuilder::class)->build($request),
            // 125.6: a business's customer portal wears its look (name, logo, main colour).
            'brand' => fn () => Surface::of($request) === Surface::PORTAL ? self::portalBrand($request) : null,
            'auth' => fn () => [
                'user' => ($user = $request->user()) instanceof Identity ? [
                    'name' => $user->fullName(),
                    'email' => $user->email ?? $user->phone ?? '',
                ] : null,
            ],
            // The language (24.1): its translations load as a script before the app (resources/views/app.blade.php).
            'i18n' => fn () => ['locale' => app()->getLocale(), 'languages' => Locales::offered()],
            'currency' => fn () => Money::business()->toArray(), // 25.1b: how the business's money is written
            'lite' => fn () => ['on' => Lite::on($request), 'choice' => in_array($request->cookie(Lite::COOKIE), ['on', 'off'], true) ? $request->cookie(Lite::COOKIE) : 'auto'], // 24.4
            'flash' => fn () => ['status' => self::translated($request->session()->get('status')), 'warning' => self::translated($request->session()->get('warning')),
                'undo' => is_array($u = $request->session()->get('undo')) && is_string($u['url'] ?? null) ? ['url' => $u['url']] : null], // 128.4
            // A page-wide notice a module attached to this request (e.g. Billing's payment reminder).
            'banner' => fn () => $request->attributes->get('wurk.banner'),
            // "Ask WURK" in a business's back office (Sprint 16.2), when on.
            'assistant' => fn () => $request->attributes->get('wurk.assistant'),
            // Sprint 102: thank-you pop-ups for owners' ideas, looked up only when the page renders.
            'notices' => fn () => ($n = $request->attributes->get('wurk.notices')) instanceof \Closure ? $n() : null,
            // Sprint 128.3: "Get started with …" at the top of a module's own pages, until it's set up (or put away).
            'getStarted' => fn () => $request->user() !== null && app(TenantContext::class)->has() && Surface::of($request) !== Surface::PORTAL
                ? app(GetStarted::class)->forRoute((string) $request->route()?->getName()) : null,
            // Sprint 99: where the top bar's search asks — this business's back office, or WURK HQ.
            'search' => fn () => match (true) {
                $request->user() === null || Surface::of($request) === Surface::PORTAL => null,
                app(TenantContext::class)->has() => route('tenant.search', [], false),
                strtolower($request->getHost()) === strtolower((string) config('wurk.domains.admin')) => route('admin.search', [], false),
                default => null,
            },
            // Sprint 127: measuring ease — "Was that easy?" after a key task, where to send speed signals, the SUS survey.
            'ux' => fn () => match (true) {
                $request->user() === null || Surface::of($request) === Surface::PORTAL => null,
                ($u = $request->attributes->get('wurk.ux')) instanceof \Closure => $u(),
                strtolower($request->getHost()) === strtolower((string) config('wurk.domains.admin')) && Route::has('admin.ux.signals') => ['task' => null, 'signals_url' => route('admin.ux.signals', [], false), 'sus' => false],
                default => null,
            },
            // "Contact support" in a business's back office (Sprint 16.3).
            'support' => fn () => $request->attributes->get('wurk.support'),
        ];
    }

    /** A fixed flash message in the person's language (24.1); messages built with values stay as they are. */
    private static function translated(mixed $message): mixed
    {
        return is_string($message) ? __($message) : $message;
    }

    /**
     * 125.6: the look of the business whose portal this is — found by its address, since props are drawn after the
     * request has left the business.
     *
     * @return array{name: string, logo: string|null, color: string, on: string}|null
     */
    private static function portalBrand(Request $request): ?array
    {
        $context = app(TenantContext::class);
        if ($context->has()) {
            return app(PublicBrand::class)->current();
        }
        $tenant = app(TenantDirectory::class)->findByHandle(explode('.', strtolower($request->getHost()))[0] ?? '');

        return $tenant === null ? null : $context->run($tenant, fn () => app(PublicBrand::class)->current());
    }
}
