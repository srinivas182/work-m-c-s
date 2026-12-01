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
use Wurk\Plans\Contracts\Catalog;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * Trials (Sprint 30.2), hourly: remind owners 3 days before their trial ends; at the end, charge the saved card (or
 * collect the debit order) for the first period; and close businesses whose owner cancelled, once their date passes.
 * Each step happens once. A trial without a card or a declined first charge falls back to "pay to carry on".
 */
final class TrialsCommand extends Command
{
    protected $signature = 'billing:trials';

    protected $description = 'Remind trials ending soon, charge the first period when a trial ends, close cancelled businesses';

    public function handle(Catalog $catalog, Payments $payments, Mandates $mandates, TenantDirectory $tenants): int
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

        $closed = $catalog->closeCancelled(now());
        $this->components->info("Reminded {$reminded}, charged {$charged}, declined {$declined}, closed {$closed}.");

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
