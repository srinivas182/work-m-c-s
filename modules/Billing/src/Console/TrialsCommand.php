<?php

declare(strict_types=1);

namespace Wurk\Billing\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Throwable;
use Wurk\Billing\Mail\TrialEndingMail;
use Wurk\Billing\Models\BillingAccount;
use Wurk\Billing\Models\Payment;
use Wurk\Billing\Support\Mandates;
use Wurk\Billing\Support\Payments;
use Wurk\Billing\Support\TrialNotices;
use Wurk\Billing\Support\TrialTimeline;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\PackageExtras;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * Trials (Sprint 30.2), hourly: remind owners 3 days before their trial ends; at the end, charge the saved card (or
 * collect the debit order) for the first period; and close businesses whose owner cancelled, once their date passes.
 * Each step happens once. A trial without a card or a declined first charge falls back to "pay to carry on".
 * Sprint 66: the trial's last day, the website paused a week after it, and the business closed after 30 days — each
 * told once, by email and on the owner's phone (TrialTimeline has the dates).
 */
final class TrialsCommand extends Command
{
    protected $signature = 'billing:trials';

    protected $description = 'Remind trials ending soon, charge the first period when a trial ends, close cancelled businesses';

    public function handle(Catalog $catalog, Payments $payments, Mandates $mandates, TenantDirectory $tenants, TrialNotices $notices, PackageExtras $extras): int
    {
        $reminded = $charged = $declined = 0;
        $days = (int) config('wurk.trials.remind_days', 3);

        foreach ($catalog->trialsToRemind(now()->addDays($days)) as $tenantId) {
            $sub = $catalog->subscriptionOf($tenantId);
            $account = BillingAccount::query()->find($tenantId);
            $tenant = $tenants->find($tenantId);
            if ($sub === null || $tenant === null || $sub['trial_ends_at'] === null) {
                continue;
            }
            if ($account !== null && $account->billing_email !== '') {
                $method = $payments->defaultMethod($tenantId);
                $card = $method !== null ? trim(($method->brand ?? 'card').' ending '.$method->last4) : ($mandates->active($tenantId) !== null ? 'debit order' : null);
                $amount = 'R'.number_format((int) round($sub['charge_cents'] * 1.15) / 100, 2, '.', ',');
                Mail::to($account->billing_email)->send(new TrialEndingMail($tenant->displayName(), $sub['package'], Carbon::parse($sub['trial_ends_at'])->timezone('Africa/Johannesburg')->format('j F Y'),
                    str_ends_with($amount, '.00') ? substr($amount, 0, -3) : $amount, $card, 'https://'.config('wurk.domains.app').'/'.$tenant->handle().'/settings/billing'));
            }
            // Sprint 66: on their phone too, when no card or debit order will pay by itself.
            if ($account?->billing_phone && $payments->defaultMethod($tenantId) === null && $mandates->active($tenantId) === null) {
                $amount = 'R'.number_format((int) round($sub['charge_cents'] * 1.15) / 100, 2, '.', ',');
                $notices->phone($account->billing_phone, TrialNotices::text('reminder', $tenant->displayName(), str_ends_with($amount, '.00') ? substr($amount, 0, -3) : $amount,
                    Carbon::parse($sub['trial_ends_at'])->timezone('Africa/Johannesburg')->format('j F'), 'https://'.config('wurk.domains.app').'/'.$tenant->handle().'/settings/billing'), 'reminder');
            }
            $catalog->markTrialReminded($tenantId);
            $reminded++;
        }

        foreach ($catalog->trialsEnding(now()->addHour()) as $tenantId) {
            $sub = $catalog->subscriptionOf($tenantId);
            if ($sub === null || $sub['trial_ends_at'] === null || $sub['prepaid']) {
                continue;
            }
            $details = ['package' => $sub['package_key'], 'period' => $sub['period'], 'trial_end' => $sub['trial_ends_at'], 'addons' => self::addonKeys($sub)];
            $already = Payment::query()->where('tenant_id', $tenantId)->where('purpose', 'subscription')->whereIn('status', ['pending', 'succeeded'])
                ->where('details->trial_end', $sub['trial_ends_at'])->exists();
            if ($already) {
                continue;
            }
            $mandate = $mandates->active($tenantId);
            if ($mandate === null && $payments->defaultMethod($tenantId) === null) {
                continue; // no card: "pay to carry on" when the trial ends, as before
            }
            try {
                $payment = $mandate !== null
                    ? $mandates->collect($mandate, $tenantId, $sub['charge_cents'], $details)
                    : $payments->chargeSaved($tenantId, 'subscription', $sub['charge_cents'], $details);
                in_array($payment->status, ['succeeded', 'pending'], true) ? $charged++ : $declined++;
            } catch (Throwable $e) {
                report($e);
                $declined++;
            }
        }

        // Sprint 66, after an unpaid trial: its last day, the website paused a week on, the business closed after 30 days.
        $told = 0;
        $sa = fn (Carbon|string $d) => Carbon::parse($d)->timezone('Africa/Johannesburg')->format('j F Y');
        foreach ($catalog->trialsEnding(now()->addDay()) as $tenantId) {
            $sub = $catalog->subscriptionOf($tenantId);
            if ($sub === null || $sub['trial_ends_at'] === null || $sub['prepaid'] || $sub['status'] !== 'trial') {
                continue;
            }
            $end = Carbon::parse($sub['trial_ends_at']);
            $paysItself = $payments->defaultMethod($tenantId) !== null || $mandates->active($tenantId) !== null;
            if ($end->isFuture()) {
                $told += ! $paysItself && $notices->send($tenantId, 'last_day', $sub, $sa($end)) ? 1 : 0;

                continue;
            }
            if ($end->copy()->addDays(TrialTimeline::CLOSE_DAYS)->isPast()) {
                if ($catalog->closeUnpaidTrial($tenantId)) {
                    $told += $notices->send($tenantId, 'closed', $sub, $sa(now()->addDays($extras->all()['closed']['keep_days']))) ? 1 : 0;
                }
            } elseif ($end->copy()->addDays(TrialTimeline::HOLD_DAYS)->isPast()) {
                $told += $notices->send($tenantId, 'held', $sub, $sa($end->copy()->addDays(TrialTimeline::CLOSE_DAYS))) ? 1 : 0;
            }
        }

        $closed = $catalog->closeCancelled(now());
        $this->components->info("Reminded {$reminded}, charged {$charged}, declined {$declined}, told {$told}, closed {$closed}.");

        return self::SUCCESS;
    }

    /**
     * The add-ons a charge covers (for the invoice line).
     *
     * @param  array{addons: list<array{module: string, monthly_cents: int, ends_at: string|null}>, trial_ends_at: string|null}  $sub
     * @return list<string>
     */
    public static function addonKeys(array $sub, ?string $at = null): array
    {
        $at = Carbon::parse($at ?? $sub['trial_ends_at'] ?? 'now');

        return array_values(array_map(fn ($a) => $a['module'], array_filter($sub['addons'], fn ($a) => $a['ends_at'] === null || Carbon::parse($a['ends_at'])->greaterThan($at))));
    }
}
