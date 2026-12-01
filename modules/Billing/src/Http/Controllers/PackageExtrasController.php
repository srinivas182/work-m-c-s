<?php

declare(strict_types=1);

namespace Wurk\Billing\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Wurk\Billing\Models\BillingAccount;
use Wurk\Billing\Models\YearlyBonus;
use Wurk\Billing\Support\Payments;
use Wurk\Billing\Support\Proration;
use Wurk\Billing\Support\YearlyBonuses;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Plans\Contracts\PackageExtras;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Settings → Billing (Sprint 30b): pause for a few months instead of closing, and add one feature to a package
 * instead of upgrading the whole package.
 */
final readonly class PackageExtrasController
{
    /** Below this (excl. VAT) the rest of the period of an add-on is on WURK. */
    private const SMALLEST_CHARGE_CENTS = 200;

    public function __construct(private TenantContext $context, private Catalog $catalog, private PackageExtras $extras, private Payments $payments) {}

    /**
     * What Billing shows about pausing and add-ons.
     *
     * @param  array<string, mixed>|null  $sub
     * @param  \Closure(int): int  $withVat
     * @return array<string, mixed>
     */
    public static function props(?array $sub, \Closure $withVat): array
    {
        $extras = app(PackageExtras::class)->all();
        $modules = $sub === null ? [] : app(Entitlements::class)->modules(app(TenantContext::class)->id());
        $included = (array) ($sub['package_modules'] ?? []);
        $mine = [];
        foreach ((array) ($sub['addons'] ?? []) as $a) {
            $mine[(string) $a['module']] = $a;
        }

        return [
            'pause' => [
                'available' => $extras['pause']['on'] && $sub !== null && $sub['status'] === 'active' && $sub['period'] === 'monthly' && ! $sub['prepaid'] && $sub['cancel_at'] === null,
                'monthly_total_cents' => $withVat($extras['pause']['monthly_cents']),
                'max_months' => PackageExtras::MAX_PAUSE_MONTHS,
                'from' => $sub['paused_from'] ?? null,
                'until' => $sub['paused_until'] ?? null,
                'on' => (bool) ($sub['paused'] ?? false),
                'starts' => $sub['current_period_end'] ?? null,
                'keeps' => PackageExtras::PAUSED_MODULES,
            ],
            'addons' => $sub === null || $sub['status'] === 'cancelled' ? [] : array_values(array_filter(array_map(fn (string $module, int $cents) => in_array($module, $included, true) ? null : [
                'module' => $module,
                'monthly_total_cents' => $withVat($cents),
                'added' => isset($mine[$module]),
                'ends_at' => $mine[$module]['ends_at'] ?? null,
                'on' => in_array($module, $modules, true),
            ], array_keys($extras['addons']), $extras['addons']))),
            'yearlyBonusCredits' => $extras['yearly_bonus_credits'],
            'yearlyBonusSite' => $extras['yearly_bonus_site'],
            'bonus' => YearlyBonuses::current(app(TenantContext::class)->id()),
        ];
    }

    public function pause(Request $request): RedirectResponse
    {
        $months = (int) $request->validate(['months' => ['required', 'integer', 'min:1', 'max:'.PackageExtras::MAX_PAUSE_MONTHS]])['months'];
        try {
            $p = $this->catalog->pause($this->context->id(), $months, (string) $request->user()?->getAuthIdentifier());
        } catch (\DomainException $e) {
            throw ValidationException::withMessages(['months' => $e->getMessage()]);
        }
        $fmt = fn (\DateTimeInterface $d) => CarbonImmutable::instance($d)->timezone('Africa/Johannesburg')->format('j F Y');

        return back()->with('status', 'Paused from '.$fmt($p['from']).' until '.$fmt($p['until']).'. Until then everything works as usual. You can resume any time.');
    }

    public function resume(Request $request): RedirectResponse
    {
        $this->catalog->resume($this->context->id(), (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', 'Welcome back — everything is on again.');
    }

    /** Adds a module now; a paid period pays for the rest of it (a trial pays with its first payment). */
    public function add(Request $request): HttpResponse
    {
        $module = (string) $request->validate(['module' => ['required', 'string', 'max:60']])['module'];
        $tenantId = $this->context->id();
        $by = (string) $request->user()?->getAuthIdentifier();
        $sub = $this->catalog->subscriptionOf($tenantId) ?? abort(404);
        $price = $this->extras->addonPrice($module) ?? throw ValidationException::withMessages(['module' => 'This feature can’t be added to your package.']);
        if (! in_array($sub['status'], ['trial', 'active'], true) || $sub['paused']) {
            throw ValidationException::withMessages(['module' => $sub['paused'] ? 'Resume your business first.' : 'Pay what’s due first, then add features.']);
        }

        $charge = $sub['status'] === 'trial' ? 0 : (int) round($price * ($sub['period'] === 'yearly' ? 10 : 1)
            * Proration::remainingFraction($sub['current_period_start'], $sub['current_period_end'], CarbonImmutable::now()));
        if ($charge < self::SMALLEST_CHARGE_CENTS) {
            try {
                $this->catalog->addAddon($tenantId, $module, $by);
            } catch (\DomainException $e) {
                throw ValidationException::withMessages(['module' => $e->getMessage()]);
            }

            return back()->with('status', 'Added. It’s ready to use now'.($sub['status'] === 'trial' ? ' and is part of your first payment.' : '.'));
        }

        $details = ['module' => $module, 'by' => $by];
        if ($this->payments->defaultMethod($tenantId) !== null) {
            $payment = $this->payments->chargeSaved($tenantId, 'addon', $charge, $details);

            return $payment->status === 'succeeded'
                ? back()->with('status', 'Added. It’s ready to use now and renews with your package.')
                : back()->with('warning', 'Your card was declined, so nothing was added. Update your card and try again.');
        }
        if (BillingAccount::query()->find($tenantId) === null) {
            return back()->with('warning', 'Add your billing email first.');
        }
        $result = $this->payments->checkout($tenantId, 'addon', $charge, $details, route('tenant.billing.return'));

        return $result['url'] === null
            ? back()->with('warning', 'Card payments aren’t available right now. Please try again shortly.')
            : Inertia::location($result['url']);
    }

    /** The owner claims the yearly bonus: the domain they want, and whether WURK builds the website. */
    public function claimBonus(Request $request): RedirectResponse
    {
        $request->merge(['domain' => strtolower(trim((string) $request->input('domain')))]); // GlowSalon.co.za is fine
        $d = $request->validate(['domain' => ['required', 'string', 'max:120', 'regex:'.YearlyBonuses::DOMAIN], 'wants_build' => ['required', 'boolean'], 'notes' => ['nullable', 'string', 'max:1000']],
            ['domain.regex' => 'Enter a name ending in .co.za, like glowsalon.co.za.']);
        $bonus = YearlyBonus::query()->where('tenant_id', $this->context->id())->where('status', '!=', 'done')->latest('period_start')->firstOrFail();
        $bonus->update(['domain' => strtolower($d['domain']), 'wants_build' => (bool) $d['wants_build'], 'notes' => $d['notes'] ?? null, 'status' => 'requested', 'requested_at' => now()]);

        return back()->with('status', 'Thanks! WURK registers '.strtolower($d['domain']).' for you (if it’s free) and gets in touch within 2 working days.');
    }

    public function remove(Request $request, string $module): RedirectResponse
    {
        $at = $this->catalog->removeAddon($this->context->id(), $module, (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', $at === null ? 'Nothing to remove.' : 'Removed. It stays on until '.CarbonImmutable::instance($at)->timezone('Africa/Johannesburg')->format('j F Y').' and isn’t charged again.');
    }
}
