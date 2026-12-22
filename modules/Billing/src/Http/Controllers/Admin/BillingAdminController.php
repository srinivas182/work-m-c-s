<?php

declare(strict_types=1);

namespace Wurk\Billing\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Billing\Events\PaymentChargedBack;
use Wurk\Billing\Models\CreditNote;
use Wurk\Billing\Models\Invoice;
use Wurk\Billing\Models\Payment;
use Wurk\Billing\Models\YearlyBonus;
use Wurk\Billing\Support\BillingSettings;
use Wurk\Billing\Support\Dunning;
use Wurk\Billing\Support\Invoices;
use Wurk\Billing\Support\Mandates;
use Wurk\Billing\Support\Payments;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\PackageExtras;
use Wurk\Security\Contracts\PlatformSettings;
use Wurk\Tenancy\Contracts\TenantDirectory;

/** WURK staff: invoice settings, a business's invoices and payments, and the failed-payment queue. */
final class BillingAdminController
{
    public function __construct(private readonly BillingSettings $settings, private readonly TenantDirectory $tenants, private readonly Catalog $catalog, private readonly Dunning $dunning) {}

    public function settings(): Response
    {
        Gate::authorize('invoices.manage');

        return Inertia::render('Billing::Admin/InvoiceSettings', ['issuer' => $this->settings->issuer(), 'placeholder' => $this->settings->issuerIsPlaceholder(), 'refundDays' => $this->settings->refundDays(), 'dunning' => $this->settings->dunning(), 'trials' => $this->settings->trials(), 'extras' => self::extrasForm(),
            'cartCouponPercent' => (int) (app(PlatformSettings::class)->get('shop_cart_coupon_percent') ?? 5)]);
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        Gate::authorize('invoices.manage');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:255'],
            'vat_number' => ['required', 'regex:/^4\d{9}$/'],
            'registration' => ['nullable', 'string', 'max:30'],
            'retry_days' => ['required', 'array', 'min:1', 'max:5'],
            'retry_days.*' => ['integer', 'between:1,30'],
            'restrict_from_day' => ['required', 'integer', 'between:1,30'],
            'suspend_on_day' => ['required', 'integer', 'between:2,60', 'gt:restrict_from_day'],
            'prepaid_grace_days' => ['sometimes', 'integer', 'between:0,30'], // unchanged when not sent
            'eft_grace_days' => ['sometimes', 'integer', 'between:0,14'], // unchanged when not sent (122.5)
            'refund_days' => ['sometimes', 'integer', 'between:0,365'], // unchanged when not sent
            'shop_cart_coupon_percent' => ['sometimes', 'integer', 'between:0,50'], // 124.2: every shop's default for the last cart reminder
        ], ['vat_number.regex' => 'South African VAT numbers have 10 digits and start with 4.']);
        $by = (string) $request->user()?->getAuthIdentifier();

        $this->settings->setIssuer(['name' => $data['name'], 'address' => $data['address'], 'vat_number' => $data['vat_number'], 'registration' => (string) ($data['registration'] ?? '')], $by);
        $days = array_values(array_unique(array_map('intval', $data['retry_days'])));
        sort($days);
        $this->settings->setDunning(['retry_days' => $days, 'restrict_from_day' => (int) $data['restrict_from_day'], 'suspend_on_day' => (int) $data['suspend_on_day'],
            'prepaid_grace_days' => (int) ($data['prepaid_grace_days'] ?? $this->settings->dunning()['prepaid_grace_days']),
            'eft_grace_days' => (int) ($data['eft_grace_days'] ?? $this->settings->dunning()['eft_grace_days'])], $by);
        if (array_key_exists('shop_cart_coupon_percent', $data)) {
            app(PlatformSettings::class)->set('shop_cart_coupon_percent', (int) $data['shop_cart_coupon_percent'], $by);
        }
        if (array_key_exists('refund_days', $data)) {
            $this->settings->setRefundDays((int) $data['refund_days'], $by); // WURK's refund window (14.4)
        }

        return back()->with('status', 'Invoice and dunning settings saved. Invoices already issued keep their original details.');
    }

    /** Trials (Sprint 30): a card at the start; every feature while trying. */
    public function saveTrials(Request $request, AuditLog $audit): RedirectResponse
    {
        Gate::authorize('invoices.manage');
        $data = $request->validate(['card' => ['required', 'boolean'], 'all_features' => ['required', 'boolean'], 'one_per_person' => ['sometimes', 'boolean']]);
        $trials = ['card' => (bool) $data['card'], 'all_features' => (bool) $data['all_features'],
            'one_per_person' => (bool) ($data['one_per_person'] ?? $this->settings->trials()['one_per_person'])];
        $this->settings->setTrials($trials, (string) $request->user()?->getAuthIdentifier());
        $audit->record('billing.trial_settings', 'platform', 'trials', $trials);

        return back()->with('status', 'Trial settings saved. They apply to new sign-ups.');
    }

    /**
     * Package extras (Sprint 30b) as staff edit them: prices in rand including VAT (blank = an add-on isn't sold).
     *
     * @return array<string, mixed>
     */
    private static function extrasForm(): array
    {
        $e = app(PackageExtras::class)->all();
        $rand = fn (int $excl) => round($excl * 1.15 / 100);
        $addons = [];
        foreach (array_unique([...array_keys(PackageExtras::ADDONS), ...array_keys($e['addons'])]) as $module) {
            $addons[$module] = isset($e['addons'][$module]) ? $rand($e['addons'][$module]) : null;
        }

        return ['pause_on' => $e['pause']['on'], 'pause_rand' => $rand($e['pause']['monthly_cents']), 'addons' => $addons,
            'yearly_bonus_site' => $e['yearly_bonus_site'], 'yearly_bonus_credits' => $e['yearly_bonus_credits'], 'keep_days' => $e['closed']['keep_days'], 'delete' => $e['closed']['delete']];
    }

    /** Yearly bonuses to deliver (30b): register the domain, build the site, mark done. */
    public function bonuses(TenantDirectory $tenants): Response
    {
        Gate::authorize('invoices.manage');
        $rows = YearlyBonus::query()->whereIn('status', ['requested', 'waiting'])->orderByRaw("case when status = 'requested' then 0 else 1 end")->orderBy('requested_at')->limit(200)->get();

        return Inertia::render('Billing::Admin/Bonuses', ['bonuses' => $rows->map(fn (YearlyBonus $b) => ['id' => $b->id, 'business' => $tenants->find($b->tenant_id)?->displayName() ?? $b->tenant_id,
            'handle' => $tenants->find($b->tenant_id)?->handle(), 'status' => $b->status, 'domain' => $b->domain, 'wants_build' => $b->wants_build, 'notes' => $b->notes,
            'requested_at' => $b->requested_at?->toIso8601String(), 'earned' => $b->period_start->toIso8601String()])->all()]);
    }

    public function bonusDone(Request $request, string $bonus, AuditLog $audit): RedirectResponse
    {
        Gate::authorize('invoices.manage');
        $b = YearlyBonus::query()->findOrFail($bonus);
        $b->update(['status' => 'done', 'done_at' => now(), 'done_by' => (string) $request->user()?->getAuthIdentifier()]);
        $audit->record('billing.yearly_bonus_done', 'tenant', $b->tenant_id, ['domain' => $b->domain, 'built' => $b->wants_build]);

        return back()->with('status', 'Marked as delivered.');
    }

    /** Package extras (Sprint 30b): pause, add-ons, the yearly bonus, and closed businesses' data. */
    public function saveExtras(Request $request, PackageExtras $extras, AuditLog $audit): RedirectResponse
    {
        Gate::authorize('invoices.manage');
        $d = $request->validate([
            'pause_on' => ['required', 'boolean'], 'pause_rand' => ['required', 'integer', 'min:0', 'max:5000'],
            'addons' => ['array'], 'addons.*' => ['nullable', 'integer', 'min:1', 'max:20000'],
            'yearly_bonus_site' => ['required', 'boolean'], 'yearly_bonus_credits' => ['required', 'integer', 'min:0', 'max:100000'],
            'keep_days' => ['required', 'integer', 'min:30', 'max:3650'], 'delete' => ['required', 'boolean'],
        ]);
        // Prices are whole rand including VAT; each must come to exactly that once VAT is added (R79 can't; R78 and R80 can).
        $unreachable = [];
        $excl = function (int|string $rand, string $field) use (&$unreachable): int {
            $cents = app(PackageExtras::class)->exclFor((int) $rand * 100);
            if ($cents === null) {
                $near = fn (int $step) => collect(range(1, 20))->map(fn ($i) => (int) $rand + $i * $step)->first(fn ($r) => $r > 0 && app(PackageExtras::class)->exclFor($r * 100) !== null);
                $unreachable[$field] = "R{$rand} can’t be charged exactly once VAT is added. Try R".$near(-1).' or R'.$near(1).'.';
            }

            return (int) $cents;
        };
        $addons = [];
        foreach ((array) ($d['addons'] ?? []) as $module => $rand) {
            if (is_string($module) && preg_match('/^[a-z-]{2,60}$/', $module) === 1 && $rand !== null) {
                $addons[$module] = $excl($rand, 'addons.'.$module);
            }
        }
        $pauseCents = (int) $d['pause_rand'] === 0 ? 0 : $excl($d['pause_rand'], 'pause_rand');
        if ($unreachable !== []) {
            throw ValidationException::withMessages($unreachable);
        }
        $saved = ['pause' => ['on' => (bool) $d['pause_on'], 'monthly_cents' => $pauseCents], 'addons' => $addons,
            'yearly_bonus_site' => (bool) $d['yearly_bonus_site'], 'yearly_bonus_credits' => (int) $d['yearly_bonus_credits'], 'closed' => ['keep_days' => (int) $d['keep_days'], 'delete' => (bool) $d['delete']]];
        $extras->save($saved, (string) $request->user()?->getAuthIdentifier());
        $audit->record('billing.package_extras', 'platform', 'package_extras', $saved);
        // 122.7 (WURK's decision, 22 Dec 2026): HQ's prices reach every business — add-ons already bought too, from their next payment.
        $repriced = 0;
        foreach ($addons as $module => $cents) {
            $repriced += $this->catalog->repriceAddon($module, $cents);
        }

        return back()->with('status', $repriced > 0 ? "Package extras saved. {$repriced} add-on(s) already bought move to the new price from their next payment." : 'Package extras saved.');
    }

    public function business(string $tenant): Response
    {
        Gate::authorize('invoices.view');
        $business = $this->tenants->find($tenant) ?? abort(404);

        return Inertia::render('Billing::Admin/BusinessBilling', [
            'business' => ['id' => $tenant, 'name' => $business->displayName()],
            'subscription' => $this->catalog->subscriptionOf($tenant),
            'stage' => $this->dunning->stage($tenant),
            'day' => $this->dunning->day($tenant),
            'canManage' => Gate::allows('invoices.manage'),
            'invoices' => Invoice::query()->where('tenant_id', $tenant)->latest('issued_at')->get()->map(fn (Invoice $i) => [
                'id' => $i->id, 'number' => $i->number, 'issued_at' => $i->issued_at->toIso8601String(), 'total_cents' => $i->total_cents, 'credited_cents' => $i->credited_cents,
                'credit_notes' => CreditNote::query()->where('invoice_id', $i->id)->get(['id', 'number', 'total_cents', 'refund', 'refund_status'])->toArray(),
            ])->all(),
            'payments' => Payment::query()->where('tenant_id', $tenant)->latest()->limit(30)->get()
                ->map(fn (Payment $p) => ['id' => $p->id, 'at' => $p->created_at?->toIso8601String(), 'purpose' => $p->purpose, 'gateway' => $p->gateway, 'total_cents' => $p->total_cents, 'status' => $p->status, 'failure' => $p->failure])->all(),
        ]);
    }

    public function credit(Request $request, string $tenant, string $invoice, Invoices $invoices): RedirectResponse
    {
        Gate::authorize('invoices.manage');
        $model = Invoice::query()->where('tenant_id', $tenant)->findOrFail($invoice);
        $data = $request->validate(['amount' => ['nullable', 'numeric', 'min:0.01'], 'reason' => ['required', 'string', 'min:5', 'max:255']]);
        $note = $invoices->credit($model, isset($data['amount']) ? (int) round((float) $data['amount'] * 100) : null, (string) $data['reason'], (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', "Credit note {$note->number} issued".($note->refund === 'eft' ? ' — refund by EFT is waiting for finance.' : '.'));
    }

    public function markRefunded(string $tenant, string $note): RedirectResponse
    {
        Gate::authorize('invoices.manage');
        CreditNote::query()->where('tenant_id', $tenant)->where('refund', 'eft')->findOrFail($note)->update(['refund_status' => 'done']);

        return back()->with('status', 'EFT refund marked as paid.');
    }

    public function retry(string $tenant, Payments $payments, Mandates $mandates): RedirectResponse
    {
        Gate::authorize('invoices.manage');
        $sub = $this->catalog->subscriptionOf($tenant) ?? abort(404);
        abort_unless(in_array($sub['status'], ['past_due', 'suspended'], true), 422);

        $details = ['package' => $sub['package_key'], 'period' => $sub['period'], 'renewal_of' => $sub['current_period_end'], 'manual_retry' => true];
        $mandate = $mandates->active($tenant);
        $payment = $mandate !== null ? $mandates->collect($mandate, $tenant, $sub['period_cents'], $details) : $payments->chargeSaved($tenant, 'subscription', $sub['period_cents'], $details);

        return back()->with($payment->status === 'failed' ? 'warning' : 'status', match ($payment->status) {
            'succeeded' => 'Payment taken — the business is active again.',
            'pending' => 'Debit order submitted; the bank confirms in a few days.',
            default => 'Retry failed: '.$payment->failure,
        });
    }

    public function queue(): Response
    {
        Gate::authorize('invoices.view');
        $rows = [];
        foreach ($this->catalog->inDunning() as $tenantId => $state) {
            $last = Payment::query()->where('tenant_id', $tenantId)->where('status', 'failed')->latest()->first();
            $rows[] = [
                'id' => $tenantId, 'name' => $this->tenants->find($tenantId)?->displayName() ?? $tenantId,
                'stage' => $this->dunning->stage($tenantId), 'day' => $this->dunning->day($tenantId), 'since' => $state['since'],
                'last_failure' => $last?->failure,
            ];
        }
        usort($rows, fn ($a, $b) => ($b['day'] ?? 0) <=> ($a['day'] ?? 0));

        return Inertia::render('Billing::Admin/FailedPayments', ['rows' => $rows, 'canManage' => Gate::allows('invoices.manage')]);
    }

    public function download(string $tenant, string $invoice, Invoices $invoices): HttpResponse
    {
        Gate::authorize('invoices.view');
        $model = Invoice::query()->where('tenant_id', $tenant)->findOrFail($invoice);

        return new HttpResponse($invoices->pdf($model), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="'.$model->number.'.pdf"']);
    }

    /** A card payment disputed with the bank and taken back: recorded by WURK staff (there's no dispute feed) — Sprint 14.4. */
    public function chargeback(Request $request, string $payment): RedirectResponse
    {
        Gate::authorize('invoices.manage');
        $p = Payment::query()->findOrFail($payment);
        if ($p->status !== 'succeeded') {
            throw ValidationException::withMessages(['payment' => 'Only a paid payment can be charged back.']);
        }
        $p->update(['status' => 'charged_back']);
        app(AuditLog::class)->record('payment.charged_back', 'payment', $p->id, ['tenant_id' => $p->tenant_id, 'total' => $p->total_cents / 100], ['platform' => true]);
        event(new PaymentChargedBack($p->id));

        return back()->with('status', 'Chargeback recorded. Any agent commission on it has been reversed.');
    }
}
