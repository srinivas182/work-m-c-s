<?php

declare(strict_types=1);

namespace Wurk\Counter\Support;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Counter\Contracts\CounterCharges;
use Wurk\Counter\Drivers\QrProvider;
use Wurk\Counter\Drivers\SnapScan;
use Wurk\Counter\Drivers\Zapper;
use Wurk\Counter\Models\CounterCharge;
use Wurk\Counter\Models\CounterSettings;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Payments at the counter (Sprint 40). A QR for the exact amount from the business's own SnapScan or Zapper account;
 * the screen asks until the provider says it's paid, then the sale, order or booking claims it once. The money goes
 * straight to the business: WURK isn't in the flow and takes nothing.
 */
final readonly class Counter implements CounterCharges
{
    public const TAP_PARTNERS = ['yoco' => 'Yoco', 'ikhokha' => 'iKhokha', 'adumo' => 'Adumo'];

    /** A QR shown longer than this is no longer accepted. */
    public const MINUTES = 30;

    public function __construct(private TenantContext $context, private AuditLog $audit) {}

    public function settings(): CounterSettings
    {
        return CounterSettings::query()->firstOrNew(['tenant_id' => $this->context->id()]);
    }

    public function driver(string $provider): QrProvider
    {
        return match ($provider) {
            'snapscan' => app(SnapScan::class),
            'zapper' => app(Zapper::class),
            default => throw ValidationException::withMessages(['provider' => 'Choose SnapScan or Zapper.']),
        };
    }

    public function tapPartner(): ?string
    {
        return self::TAP_PARTNERS[$this->settings()->tap_partner ?? ''] ?? null;
    }

    public function providers(): array
    {
        $s = $this->settings();

        return array_values(array_filter(array_keys(self::PROVIDERS), fn (string $p) => $this->driver($p)->ready($s)));
    }

    /** Whether payments are confirmed by the provider (an API key or token), not by staff. */
    public function confirms(string $provider): bool
    {
        $s = $this->settings();

        return $provider === 'zapper' ? $this->driver('zapper')->ready($s) : ($s->snapscan_key !== null && $s->snapscan_key !== '');
    }

    public function start(string $provider, int $cents, ?string $by, ?string $branchId): CounterCharge
    {
        $s = $this->settings();
        if (! in_array($provider, $this->providers(), true)) {
            throw ValidationException::withMessages(['provider' => 'Set up '.(self::PROVIDERS[$provider] ?? 'it').' in Settings → QR pay at the counter first.']);
        }
        $reference = 'ct_'.Str::lower(Str::random(10));
        $made = $this->driver($provider)->create($s, $reference, $cents);

        return CounterCharge::query()->create(['reference' => $reference, 'provider' => $provider, 'amount_cents' => $cents, 'code' => $made['code'],
            'provider_ref' => $made['provider_ref'], 'created_by' => $by, 'branch_id' => $branchId]);
    }

    /** Asks the provider (when it can confirm) and returns the charge's status. */
    public function check(CounterCharge $charge): string
    {
        if ($charge->status === 'pending' && $charge->created_at->gt(now()->subMinutes(self::MINUTES)) && $this->confirms($charge->provider)
            && $this->driver($charge->provider)->paid($this->settings(), $charge)) {
            $charge->update(['status' => 'paid', 'paid_at' => now()]);
            $this->audit->record('counter.paid', 'counter_charge', $charge->id, ['provider' => $charge->provider, 'cents' => $charge->amount_cents]);
        }

        return $charge->status;
    }

    /** Staff saw it paid on the customer's phone (no API key set up). Audited with who said so. */
    public function confirmByHand(CounterCharge $charge, string $by): void
    {
        if ($charge->status !== 'pending' || $this->confirms($charge->provider)) {
            throw ValidationException::withMessages(['charge' => 'This payment is confirmed by '.(self::PROVIDERS[$charge->provider] ?? 'the provider').', not by hand.']);
        }
        $charge->update(['status' => 'paid', 'paid_at' => now()]);
        $this->audit->record('counter.confirmed_by_hand', 'counter_charge', $charge->id, ['by' => $by, 'cents' => $charge->amount_cents]);
    }

    public function cancel(CounterCharge $charge): void
    {
        if ($charge->status === 'pending') {
            $charge->update(['status' => 'cancelled']);
        }
    }

    public function assertClaimable(string $chargeId, int $cents): void
    {
        $this->claimable($chargeId, $cents);
    }

    public function claim(string $chargeId, int $cents, string $type, string $id): void
    {
        $this->claimable($chargeId, $cents)->update(['claimed_type' => $type, 'claimed_id' => $id]);
    }

    private function claimable(string $chargeId, int $cents): CounterCharge
    {
        $charge = CounterCharge::query()->find($chargeId);
        if ($charge === null || $charge->status !== 'paid' || $charge->claimed_id !== null) {
            throw ValidationException::withMessages(['charge_id' => 'That QR payment hasn’t come through yet, or was already used.']);
        }
        if ($charge->amount_cents !== $cents) {
            throw ValidationException::withMessages(['amount' => 'The amount changed after the QR code was shown. Show a new code.']);
        }

        return $charge;
    }
}
