<?php

declare(strict_types=1);

namespace Wurk\Billing\Support;

use Illuminate\Support\Carbon;
use Wurk\Messaging\Contracts\ProviderCredentials;
use Wurk\Plans\Contracts\Catalog;

/** Whether a business must pay before using its back office (unpaid, trial ended, or dunning day 8+). */
final readonly class BillingStatus
{
    public function __construct(private Catalog $catalog, private Dunning $dunning) {}

    public function needsPayment(string $tenantId): bool
    {
        return $this->reason($tenantId) !== null;
    }

    /**
     * Why only Billing is open, or null when everything is: 'card' (a trial that starts with a card, Sprint 30.1),
     * 'trial_ended', 'unpaid', 'overdue' (dunning) or 'closed' (cancelled, 30.4).
     */
    public function reason(string $tenantId): ?string
    {
        $sub = $this->catalog->subscriptionOf($tenantId);
        if ($sub === null) {
            return null;
        }

        $reason = $this->locked($tenantId, $sub);

        // 122.5: the owner said they paid by bank transfer: everything stays open for a few days (HQ sets how many)
        // while WURK checks the bank, instead of locking them out of a business they've just paid for.
        return $reason !== null && in_array($reason, ['unpaid', 'trial_ended', 'overdue'], true) && $this->waitingOnEft($tenantId) ? null : $reason;
    }

    /** Whether the owner told WURK they paid by bank transfer recently enough to keep working while it's checked. */
    public function waitingOnEft(string $tenantId): bool
    {
        $sent = CashPayments::eftSent($tenantId);
        $days = app(BillingSettings::class)->dunning()['eft_grace_days'];

        return $sent !== null && $days > 0 && Carbon::parse($sent['at'])->addDays($days)->isFuture();
    }

    /** @param  array<string, mixed>  $sub */
    private function locked(string $tenantId, array $sub): ?string
    {
        if (in_array($this->dunning->stage($tenantId), ['restricted', 'suspended'], true)) {
            return 'overdue';
        }

        return match ($sub['status']) {
            'pending_payment' => 'unpaid',
            'cancelled' => 'closed',
            'trial' => match (true) {
                $sub['trial_ends_at'] !== null && Carbon::parse($sub['trial_ends_at'])->isPast() => 'trial_ended',
                $this->cardFirst($tenantId) => 'card',
                default => null,
            },
            default => null,
        };
    }

    /** When a pause that's on now ends (30b), or null. */
    public function pausedUntil(string $tenantId): ?Carbon
    {
        $sub = $this->catalog->subscriptionOf($tenantId);

        return $sub !== null && $sub['paused'] && $sub['paused_until'] !== null ? Carbon::parse($sub['paused_until']) : null;
    }

    /** The trial waits for a card (or a debit order) when WURK asks for one and card payments are set up. */
    public function cardFirst(string $tenantId): bool
    {
        if (! app(BillingSettings::class)->trials()['card'] || app(ProviderCredentials::class)->active('payments.paystack') === null) {
            return false;
        }

        return app(Payments::class)->defaultMethod($tenantId) === null && app(Mandates::class)->active($tenantId) === null;
    }
}
