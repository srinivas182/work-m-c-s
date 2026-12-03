<?php

declare(strict_types=1);

namespace Wurk\Marketing\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Marketing\Models\Influencer;
use Wurk\Marketing\Models\InfluencerPayment;
use Wurk\Marketing\Models\InfluencerPlan;
use Wurk\Payments\Contracts\PlatformPayments;

/**
 * Influencers paying for a plan (Sprint 69), through the same checkout businesses use to pay WURK (card, Capitec Pay,
 * SnapScan, … — whatever HQ has switched on in Payment methods). Paid up front for 1, 3 or 12 months; the plan runs
 * until the paid date and then falls back to Free on its own. Paying again before then adds to it.
 */
final readonly class InfluencerBilling
{
    public const MONTHS = [1, 3, 12];

    public function __construct(private PlatformPayments $payments, private AuditLog $audit) {}

    /** @return list<array{provider: string, name: string}> the ways to pay WURK right now */
    public function methods(): array
    {
        return array_map(fn (string $p) => ['provider' => $p, 'name' => $this->payments->name($p)], $this->payments->available());
    }

    /**
     * What a plan costs now: switching from a paid plan with time left, that time's value counts toward the new one
     * (added as extra days once paid), so nobody pays twice.
     *
     * @return array{amount_cents: int, until: CarbonImmutable}
     */
    public function quote(Influencer $influencer, InfluencerPlan $plan, int $months): array
    {
        $now = CarbonImmutable::now();
        $current = $influencer->plan_until !== null && $influencer->plan_until->isFuture() && $influencer->plan !== 'free' ? CarbonImmutable::instance($influencer->plan_until) : null;
        if ($current !== null && $influencer->plan === $plan->key) {
            return ['amount_cents' => $plan->monthly_cents * $months, 'until' => $current->addMonths($months)]; // renewing: added to the end
        }
        $until = $now->addMonths($months);
        if ($current !== null) { // switching: the unused time of the old plan, in days of the new one
            $old = InfluencerPlan::query()->find($influencer->plan);
            $left = $now->diffInSeconds($current);
            if ($old !== null && $plan->monthly_cents > 0) {
                $until = $until->addSeconds((int) floor($left * $old->monthly_cents / $plan->monthly_cents));
            }
        }

        return ['amount_cents' => $plan->monthly_cents * $months, 'until' => $until];
    }

    /** Starts a checkout; returns where to send them. */
    public function checkout(Influencer $influencer, string $planKey, int $months, string $provider, string $returnUrl, string $cancelUrl): string
    {
        $plan = InfluencerPlan::query()->where('active', true)->find($planKey);
        if ($plan === null || $plan->monthly_cents <= 0 || ! in_array($months, self::MONTHS, true)) {
            throw ValidationException::withMessages(['plan' => 'Choose a paid plan and how many months.']);
        }
        if (! in_array($provider, $this->payments->available(), true)) {
            throw ValidationException::withMessages(['plan' => 'Online payment isn’t switched on yet — WURK will send you an invoice instead.']);
        }
        $quote = $this->quote($influencer, $plan, $months);
        $payment = InfluencerPayment::query()->create(['influencer_id' => $influencer->id, 'reference' => 'INF-'.Str::upper(Str::random(16)), 'plan' => $plan->key,
            'months' => $months, 'amount_cents' => $quote['amount_cents'], 'provider' => $provider, 'status' => 'pending']);
        $url = $this->payments->start($payment->reference, $payment->amount_cents, "WURK influencer plan: {$plan->name}, {$months} ".($months === 1 ? 'month' : 'months'),
            ['name' => $influencer->name, 'email' => $influencer->email], ['return' => $returnUrl.'?reference='.rawurlencode($payment->reference), 'cancel' => $cancelUrl], $provider);
        if ($url === null) {
            $payment->update(['status' => 'failed']);
            throw ValidationException::withMessages(['plan' => 'We couldn’t start the payment. Please try again, or choose another way to pay.']);
        }

        return $url;
    }

    public function handles(string $reference): bool
    {
        return InfluencerPayment::query()->where('reference', $reference)->exists();
    }

    /** Asks the provider; on a paid, matching payment the plan starts (once, however often this runs). */
    public function confirm(string $reference): InfluencerPayment
    {
        $verified = $this->payments->verify($reference);

        return DB::transaction(function () use ($reference, $verified): InfluencerPayment {
            $payment = InfluencerPayment::query()->where('reference', $reference)->lockForUpdate()->firstOrFail();
            if ($payment->status !== 'pending' || ! $verified['paid']) {
                return $payment;
            }
            if ($verified['amount_cents'] !== $payment->amount_cents) {
                $payment->update(['status' => 'failed']);
                $this->audit->record('influencers.payment_mismatch', 'influencer_payment', $payment->id, ['expected' => $payment->amount_cents, 'confirmed' => $verified['amount_cents']], ['platform' => true]);

                return $payment;
            }
            $influencer = Influencer::query()->lockForUpdate()->findOrFail($payment->influencer_id);
            $plan = InfluencerPlan::query()->findOrFail($payment->plan);
            $until = $this->quote($influencer, $plan, $payment->months)['until']; // from when it's paid, not when checkout started
            $influencer->update(['plan' => $plan->key, 'plan_until' => $until, 'plan_requested' => null, 'plan_reminded_for' => null,
                'verified' => $influencer->verified || $plan->verified]);
            $payment->update(['status' => 'paid', 'paid_at' => now(), 'plan_until' => $until]);
            $this->audit->record('influencers.plan_paid', 'influencer', $influencer->id, ['plan' => $plan->key, 'months' => $payment->months, 'until' => $until->toIso8601String()], ['platform' => true]);

            return $payment;
        });
    }
}
