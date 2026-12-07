<?php

declare(strict_types=1);

namespace Wurk\Billing\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Billing\Contracts\CreditTopUps;
use Wurk\Billing\Gateways\DebitOrderProvider;
use Wurk\Billing\Gateways\FakeDebitOrderProvider;
use Wurk\Billing\Models\BillingAccount;
use Wurk\Billing\Models\CreditNote;
use Wurk\Billing\Models\CreditPack;
use Wurk\Billing\Models\Invoice;
use Wurk\Billing\Models\Mandate;
use Wurk\Billing\Models\Payment;
use Wurk\Billing\Support\AutoTopUp;
use Wurk\Billing\Support\BillingSettings;
use Wurk\Billing\Support\BillingStatus;
use Wurk\Billing\Support\CashPayments;
use Wurk\Billing\Support\CreditTopUpService;
use Wurk\Billing\Support\Dunning;
use Wurk\Billing\Support\Payments;
use Wurk\Billing\Support\PrepaidPlans;
use Wurk\Billing\Support\SaBanking;
use Wurk\Billing\Support\TrialTimeline;
use Wurk\Messaging\Contracts\ProviderCredentials;
use Wurk\Payments\Contracts\PlatformPayments;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Plans\Contracts\PackageExtras;
use Wurk\Regions\Contracts\Countries;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Contracts\SiteAudience;

/** Business owners: Settings → Billing (PRD §7.14). */
final class BillingController
{
    /** The smallest top-up, in rand including VAT (Sprint 22.5). */
    public const MIN_TOP_UP_RAND = CreditTopUps::MIN_RAND;

    public function __construct(private readonly TenantContext $context, private readonly Payments $payments, private readonly Catalog $catalog, private readonly Entitlements $entitlements) {}

    /** A package can switch off credit packs (upgrading is then the way to get more credits). */
    private function packsAllowed(): bool
    {
        return (bool) ($this->entitlements->limits($this->context->id())['credit_packs_allowed'] ?? true);
    }

    /**
     * The website after an unpaid trial (Sprint 66): when it pauses or paused, when the business closes, and — once
     * paused — how many people visited and couldn't book, order or find the number.
     *
     * @return array{paused: bool, pauses_at: string, closes_at: string|null, missed: int}|null
     */
    private function websiteState(string $tenantId): ?array
    {
        $timeline = app(TrialTimeline::class);
        $from = $timeline->websiteHoldsFrom($tenantId);
        if ($from === null) {
            return null;
        }
        $paused = $from->isPast();

        return ['paused' => $paused, 'pauses_at' => $from->toIso8601String(), 'closes_at' => $timeline->closesOn($tenantId)?->toIso8601String(),
            'missed' => $paused && app()->bound(SiteAudience::class) ? app(SiteAudience::class)->visitorsBetween($from, now()) : 0];
    }

    public function show(Request $request, Countries $countries, ProviderCredentials $providers, BillingStatus $status, DebitOrderProvider $debitOrders): Response
    {
        $tenantId = $this->context->id();
        $sub = $this->catalog->subscriptionOf($tenantId);
        $vatBp = (int) ($countries->find($this->context->current()->countryCode())['vat_bp'] ?? 1500);
        $withVat = fn (int $cents) => $cents + intdiv($cents * $vatBp + 5000, 10000);
        $account = BillingAccount::query()->find($tenantId);
        $method = $this->payments->defaultMethod($tenantId);
        $user = $request->user();

        return Inertia::render('Billing::Billing', [
            'subscription' => $sub === null ? null : [...$sub, 'period_total_cents' => $withVat($sub['period_cents']), 'charge_total_cents' => $withVat($sub['charge_cents'])],
            'needsPayment' => $status->needsPayment($tenantId),
            'reason' => $status->reason($tenantId), // 30: card | trial_ended | unpaid | overdue | closed
            'website' => $this->websiteState($tenantId), // 66: when the website pauses (or paused), and who it's missing
            'trial' => $sub === null || $sub['status'] !== 'trial' ? null : [ // 30.2–30.3
                'ends_at' => $sub['trial_ends_at'], 'first_charge_cents' => $withVat($sub['charge_cents']),
                'every_feature' => app(BillingSettings::class)->trials()['all_features'],
            ],
            ...PackageExtrasController::props($sub, $withVat), // 30b: pause, add-ons, yearly bonus
            'closed' => $sub === null || $sub['status'] !== 'cancelled' ? null : [ // 30b: data kept until…, download it
                'keep_until' => CarbonImmutable::parse($sub['cancel_at'] ?? 'now')->addDays(app(PackageExtras::class)->all()['closed']['keep_days'])->toIso8601String(),
                'export_url' => Route::has('tenant.data') ? route('tenant.data') : null,
            ],
            'vatPercent' => $vatBp / 100,
            'account' => [
                'billing_email' => $account->billing_email ?? (string) ($user?->getAttribute('email') ?? ''),
                'billing_name' => $account->billing_name ?? $this->context->current()->displayName(),
                'vat_number' => $account?->vat_number,
                'saved' => $account !== null,
            ],
            'card' => $method === null ? null : ['brand' => $method->brand, 'last4' => $method->last4, 'expires' => $method->expires],
            'creditPacksAllowed' => $this->packsAllowed(),
            'credits' => (function () use ($tenantId) { // auto top-up and the usage summary (15.5b)
                $a = BillingAccount::query()->find($tenantId);

                return ['auto_top_up' => (bool) ($a->auto_top_up ?? false), 'pack_id' => $a?->auto_top_up_pack_id, 'cap_cents' => $a?->auto_top_up_cap_cents,
                    'usage_summary' => (bool) ($a->usage_summary ?? true), 'spent_cents' => app(AutoTopUp::class)->spentThisMonth($tenantId)];
            })(),
            'packs' => ! $this->packsAllowed() ? [] : CreditPack::query()->where('active', true)->orderBy('display_order')->orderBy('credits')->get()
                ->map(fn (CreditPack $p) => ['id' => $p->id, 'name' => $p->name, 'credits' => $p->credits, 'total_cents' => $withVat($p->price_cents)])->all(),
            'payments' => Payment::query()->where('tenant_id', $tenantId)->latest()->limit(20)->get()
                ->map(fn (Payment $p) => ['id' => $p->id, 'at' => $p->created_at?->toIso8601String(), 'purpose' => $p->purpose, 'total_cents' => $p->total_cents, 'status' => $p->status, 'failure' => $p->failure])->all(),
            'gatewayReady' => $providers->active('payments.paystack') !== null,
            'payMethods' => array_map(fn (string $p) => ['provider' => $p, 'name' => app(PlatformPayments::class)->name($p)], app(PlatformPayments::class)->available()),
            'wurkEft' => app(PlatformPayments::class)->eftInstructions(),
            'eftSent' => CashPayments::eftSent($tenantId),
            'reference' => $this->context->current()->handle(),
            'stage' => app(Dunning::class)->stage($tenantId),
            'prepaid' => app(PrepaidPlans::class)->status($tenantId), // pay as you go: about how many days the credits last
            'minTopUp' => self::MIN_TOP_UP_RAND,
            'packagesOnSale' => array_map(fn (array $p) => ['id' => $p['id'], 'name' => $p['name'], 'monthly_total_cents' => $withVat($p['monthly_cents']), 'yearly_total_cents' => $withVat($p['yearly_cents'])], $this->catalog->onSale()),
            'invoices' => Invoice::query()->where('tenant_id', $tenantId)->latest('issued_at')->limit(24)->get()
                ->map(fn (Invoice $i) => ['id' => $i->id, 'number' => $i->number, 'issued_at' => $i->issued_at->toIso8601String(), 'total_cents' => $i->total_cents, 'credited_cents' => $i->credited_cents])->all(),
            'creditNotes' => CreditNote::query()->where('tenant_id', $tenantId)->latest('issued_at')->get(['id', 'number', 'total_cents', 'issued_at'])->toArray(),
            'debitOrders' => [
                'available' => $debitOrders->available(),
                'simulated' => $debitOrders instanceof FakeDebitOrderProvider && $debitOrders->available(),
                'banks' => SaBanking::BANKS,
                'accountTypes' => SaBanking::ACCOUNT_TYPES,
                'method' => $account->collection_method ?? 'card',
                'mandate' => ($m = Mandate::query()->where('tenant_id', $tenantId)->latest()->first()) === null ? null : [
                    'status' => $m->status, 'bank' => $m->bank, 'account' => $m->account_masked, 'day' => $m->collection_day, 'failure' => $m->failure,
                ],
            ],
        ]);
    }

    public function saveAccount(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'billing_email' => ['required', 'email', 'max:255'],
            'billing_name' => ['required', 'string', 'max:120'],
            'vat_number' => ['nullable', 'regex:/^4\d{9}$/'], // SA VAT numbers: 10 digits starting with 4
        ], ['vat_number.regex' => 'South African VAT numbers have 10 digits and start with 4.']);
        BillingAccount::query()->updateOrCreate(['tenant_id' => $this->context->id()], $data);

        return back()->with('status', 'Billing details saved.');
    }

    /** Close at the end of the trial or the paid period (30.4); nothing more is charged. */
    public function cancel(Request $request): RedirectResponse
    {
        $at = $this->catalog->cancel($this->context->id(), (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', $at === null ? 'Nothing to cancel.' : 'Cancelled. Everything keeps working until '.CarbonImmutable::instance($at)->timezone('Africa/Johannesburg')->format('j F Y').', and you won’t be charged again. You can change your mind before then.');
    }

    /** Changed their mind before the date (30.4). */
    public function keep(Request $request): RedirectResponse
    {
        $this->catalog->keep($this->context->id(), (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', 'Your business carries on as before.');
    }

    /** Pay for the subscription (first payment, end of trial, or catching up). */
    /** Sprint 90: the owner says they've paid WURK by bank transfer; finance records and approves it. */
    public function eftSent(Request $request, CashPayments $cash): RedirectResponse
    {
        abort_if(app(PlatformPayments::class)->eftInstructions() === null, 404);
        $amount = (string) $request->validate(['amount' => ['required', 'numeric', 'min:1', 'max:1000000']])['amount'];
        $cash->ownerPaidByEft($this->context->id(), (int) round((float) $amount * 100), (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', 'Thanks — we’ll confirm your payment as soon as it reaches our account.');
    }

    public function pay(): HttpResponse
    {
        $sub = $this->catalog->subscriptionOf($this->context->id()) ?? abort(404);

        return $this->toCheckout('subscription', $sub['charge_cents'], ['package' => $sub['package_key'], 'period' => $sub['period'], 'kind' => $sub['charge_kind']]);
    }

    public function buyCredits(Request $request): HttpResponse
    {
        if (! $this->packsAllowed()) {
            throw ValidationException::withMessages(['pack_id' => 'Your package doesn’t include buying credit packs. Upgrade for more monthly credits.']);
        }
        $data = $request->validate([
            'pack_id' => ['required_without:amount', 'nullable', 'exists:credit_packs,id'], 'saved_card' => ['boolean'],
            // Any amount from R20, VAT included (Sprint 22.5): small, frequent top-ups for pay as you go.
            'amount' => ['required_without:pack_id', 'nullable', 'numeric', 'min:'.self::MIN_TOP_UP_RAND, 'max:50000'],
        ], ['amount.min' => 'Top up at least R'.self::MIN_TOP_UP_RAND.'.']);
        if (($data['pack_id'] ?? null) === null) {
            $pack = app(CreditTopUpService::class)->pack($this->context->id(), (float) $data['amount']);
        } else {
            $pack = CreditPack::query()->whereKey($data['pack_id'])->where('active', true)->firstOrFail();
        }
        $details = ['pack' => $pack->name, 'credits' => $pack->credits];

        if (($data['saved_card'] ?? false) && $this->payments->defaultMethod($this->context->id()) !== null) {
            $payment = $this->payments->chargeSaved($this->context->id(), 'credits', $pack->price_cents, $details);

            return back()->with('status', $payment->status === 'succeeded' ? "{$pack->credits} credits added." : 'Your card was declined: '.$payment->failure);
        }

        return $this->toCheckout('credits', $pack->price_cents, $details);
    }

    /** Save a new card with a R1 check that is refunded straight away. */
    public function updateCard(): HttpResponse
    {
        return $this->toCheckout('card_check', 100, ['note' => 'Card check, refunded immediately']);
    }

    /** The person comes back from checkout; we confirm with Paystack ourselves. */
    public function returned(Request $request): RedirectResponse
    {
        $reference = (string) $request->query('reference', '');
        $payment = Payment::query()->where('reference', $reference)->where('tenant_id', $this->context->id())->firstOrFail();
        $payment = $this->payments->confirm($payment->reference);

        $message = match ($payment->status) {
            'succeeded', 'refunded' => match ($payment->purpose) {
                'credits' => 'Payment received — your credits are ready.',
                'card_check' => 'Card saved.',
                default => 'Payment received — thank you.',
            },
            'failed' => 'The payment didn’t go through: '.$payment->failure,
            default => 'We’re waiting for the bank to confirm your payment. This page updates when it does.',
        };

        return redirect()->route('tenant.billing')->with($payment->status === 'failed' ? 'warning' : 'status', $message);
    }

    /** @param  array<string, mixed>  $details */
    private function toCheckout(string $purpose, int $exclCents, array $details): HttpResponse
    {
        if (BillingAccount::query()->find($this->context->id()) === null) {
            return back()->with('warning', 'Add your billing email first.');
        }

        $method = $purpose === 'card_check' ? null : request()->input('method'); // one of WURK's methods (super admin), or the default card checkout (a card check saves a card, so it stays on card)
        $result = $this->payments->checkout($this->context->id(), $purpose, $exclCents, $details, route('tenant.billing.return'), is_string($method) ? $method : null);

        return $result['url'] === null
            ? back()->with('warning', 'Card payments aren’t available right now. Please try again shortly.')
            : Inertia::location($result['url']);
    }

    /** Auto top-up and the monthly usage summary (Sprint 15.5b). */
    public function saveCreditSettings(Request $request, AuditLog $audit): RedirectResponse
    {
        $d = $request->validate(['auto_top_up' => ['required', 'boolean'], 'pack_id' => ['nullable', 'required_if:auto_top_up,true', 'exists:credit_packs,id'],
            'cap' => ['nullable', 'numeric', 'min:1', 'max:100000'], 'usage_summary' => ['required', 'boolean']], ['pack_id.required_if' => 'Choose the pack to buy.']);
        if ($d['auto_top_up'] && ! $this->packsAllowed()) {
            throw ValidationException::withMessages(['pack_id' => 'Your package doesn’t include buying credit packs.']);
        }
        $account = BillingAccount::query()->findOrFail($this->context->id());
        $account->update(['auto_top_up' => (bool) $d['auto_top_up'], 'auto_top_up_pack_id' => $d['auto_top_up'] ? $d['pack_id'] : null,
            'auto_top_up_cap_cents' => isset($d['cap']) ? (int) round((float) $d['cap'] * 100) : null, 'usage_summary' => (bool) $d['usage_summary']]);
        $audit->record('billing.credit_settings', 'billing_account', $this->context->id(), ['auto_top_up' => (bool) $d['auto_top_up'], 'usage_summary' => (bool) $d['usage_summary']]);

        return back()->with('status', 'Saved.');
    }
}
