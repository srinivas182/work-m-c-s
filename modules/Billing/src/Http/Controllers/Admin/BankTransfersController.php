<?php

declare(strict_types=1);

namespace Wurk\Billing\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Billing\Models\BillingAccount;
use Wurk\Billing\Support\BillingSettings;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * HQ (122.5): "Bank payments to confirm" — every business that said it paid WURK by bank transfer and is waiting, oldest
 * first, with a count next to the menu item. Confirming opens the business's cash & EFT page (a second person approves
 * with a code); "Not received" answers the owner's claim, so the business locks again if it isn't paid up.
 */
final class BankTransfersController
{
    public function __construct(private readonly TenantDirectory $tenants, private readonly Catalog $catalog, private readonly BillingSettings $settings) {}

    /** How many are waiting (the menu count). */
    public static function waiting(): int
    {
        return BillingAccount::query()->whereNotNull('eft_sent_at')->count();
    }

    public function index(): Response
    {
        Gate::authorize('payments.record-cash');
        $days = $this->settings->dunning()['eft_grace_days'];
        $rows = BillingAccount::query()->whereNotNull('eft_sent_at')->orderBy('eft_sent_at')->limit(200)->get()->map(function (BillingAccount $a) use ($days) {
            $business = $this->tenants->find($a->tenant_id);
            $sub = $this->catalog->subscriptionOf($a->tenant_id);
            /** @var Carbon $at */
            $at = $a->eft_sent_at;

            return [
                'id' => $a->tenant_id, 'name' => $business?->displayName() ?? $a->tenant_id, 'reference' => $business?->handle(),
                'amount_cents' => (int) $a->eft_sent_cents, 'at' => $at->toIso8601String(),
                'package' => $sub['package'] ?? null, 'status' => $sub['status'] ?? null,
                'open_until' => $days > 0 ? $at->copy()->addDays($days)->toIso8601String() : null,
            ];
        })->all();

        return Inertia::render('Billing::Admin/BankTransfers', ['rows' => $rows, 'graceDays' => $days]);
    }

    public function notReceived(Request $request, string $tenant, AuditLog $audit): RedirectResponse
    {
        Gate::authorize('payments.record-cash');
        $account = BillingAccount::query()->whereKey($tenant)->whereNotNull('eft_sent_at')->firstOrFail();
        $account->update(['eft_sent_at' => null, 'eft_sent_cents' => null]);
        $audit->record('billing.eft_not_received', 'billing_account', $tenant, ['tenant_id' => $tenant, 'by' => (string) $request->user()?->getAuthIdentifier()], ['platform' => true]);

        return back()->with('status', 'Marked as not received. The owner sees the bank details again and can tell us once they’ve paid.');
    }
}
