<?php

declare(strict_types=1);

namespace Wurk\Sales\Support;

use Illuminate\Support\Facades\DB;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Crm\Contracts\ContactBook;
use Wurk\Crm\Contracts\PurchaseMade;
use Wurk\Crm\Contracts\PurchaseRefunded;
use Wurk\Messaging\Contracts\MessageTemplates;
use Wurk\Payments\Contracts\InPersonPayments;
use Wurk\Payments\Contracts\Refunds;
use Wurk\Payments\Contracts\RefundWindow;
use Wurk\Platform\Contracts\CounterStock;
use Wurk\Platform\Money\Money;
use Wurk\Sales\Contracts\SalesTotals;
use Wurk\Sales\Models\Sale;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Record sale (Sprint 13.5): an in-store sale linked to the customer. Above the owner's threshold it waits for
 * approval (unless the person recording can approve). A recorded sale is a purchase — rewards, final once the return
 * window from the sale closes — and the customer gets an email receipt if they have an email. Refunds only within the window.
 */
final readonly class Sales implements SalesTotals
{
    public const METHODS = ['cash' => 'Cash', 'card' => 'Card', 'qr' => 'SnapScan / Zapper', 'eft' => 'EFT', 'account' => 'On account (pays later)']; // account: 23.5a; qr: 40

    /** The receipt (Settings → Messages to customers): standard wording. */
    public const RECEIPT = [
        'group' => 'Sales', 'label' => 'In-store sale receipt', 'placeholders' => ['client', 'business', 'amount', 'when'], 'required' => [],
        'subject' => 'Your receipt — {business}', 'text' => 'Hi {client}, thank you for your purchase of {amount} at {business} on {when}.',
        'sample' => ['client' => 'Thandi', 'business' => 'Glow Salon', 'amount' => 'R450.00', 'when' => '3 May 2027'], 'channels' => ['email'],
    ];

    public function __construct(private TenantContext $context, private ContactBook $contacts, private AuditLog $audit) {}

    public function threshold(): int
    {
        return (int) (DB::connection($this->context->connectionName())->table('sales_preferences')->where('tenant_id', $this->context->id())->value('approval_above_cents') ?? 0);
    }

    public function setThreshold(int $cents): void
    {
        DB::connection($this->context->connectionName())->table('sales_preferences')->updateOrInsert(['tenant_id' => $this->context->id()], ['approval_above_cents' => $cents]);
        $this->audit->record('sales.threshold', 'sales_preferences', 'approval_above_cents', ['cents' => $cents]);
    }

    /** @param array{name: string, phone: string|null, email: string|null, amount_cents: int, method: string, note: string|null, branch_id: string|null, contact_id?: string|null} $d */
    public function record(array $d, string $byId, string $byName, ?string $device, bool $canApprove): Sale
    {
        $needsApproval = ! $canApprove && $this->threshold() > 0 && $d['amount_cents'] > $this->threshold();
        $sale = DB::connection($this->context->connectionName())->transaction(function () use ($d, $byId, $byName, $device, $needsApproval) {
            // Sprint 109: products sold come off the branch's stock (all or nothing; "only 2 left" stops the sale).
            $items = ($d['items'] ?? []) !== [] && app()->bound(CounterStock::class) ? app(CounterStock::class)->sell($d['items'], $d['branch_id']) : null;
            $sale = Sale::query()->create(['amount_cents' => $d['amount_cents'], 'method' => $d['method'], 'note' => $d['note'], 'branch_id' => $d['branch_id'], 'items' => $items,
                'status' => $needsApproval ? 'pending' : 'recorded', 'recorded_by' => $byId, 'recorded_by_name' => $byName, 'device' => $device, 'recorded_at' => now()]);
            $summary = 'In-store sale: '.Money::format((int) $d['amount_cents']);
            if (($d['contact_id'] ?? null) !== null) { // proven by their code: exactly this customer
                $this->contacts->link($d['contact_id'], 'sale', $sale->id, $d['branch_id'], $summary);
                $contact = $d['contact_id'];
            } elseif (trim((string) $d['name']) === '' && ($d['phone'] ?? null) === null && ($d['email'] ?? null) === null) {
                $contact = null; // a walk-in (86: recorded by voice with nobody named) — no nameless contact
            } else {
                $contact = $this->contacts->remember($d['name'], $d['phone'], $d['email'], 'sale', $sale->id, $d['branch_id'], $summary);
            }
            $sale->update(['contact_id' => $contact]);

            return $sale;
        });
        $this->audit->record('sales.recorded', 'sale', $sale->id, ['cents' => $sale->amount_cents, 'method' => $sale->method, 'status' => $sale->status, 'device' => $device]);
        if ($sale->status === 'recorded') {
            $this->complete($sale);
        }

        return $sale;
    }

    public function approve(Sale $sale, string $byId, string $byName): void
    {
        $this->decide($sale, 'recorded', $byId, $byName);
        $this->complete($sale->refresh());
    }

    public function decline(Sale $sale, string $byId, string $byName): void
    {
        $this->decide($sale, 'declined', $byId, $byName);
        if ($sale->items !== null && $sale->items !== [] && app()->bound(CounterStock::class)) { // 109: back on the shelf
            app(CounterStock::class)->putBack(array_map(fn (array $i) => ['id' => $i['id'], 'quantity' => $i['quantity']], $sale->items), $sale->branch_id);
        }
    }

    public function totals(\DateTimeInterface $from, \DateTimeInterface $to, ?string $branchId = null): array
    {
        return Sale::query()->where('status', 'recorded')->where('recorded_at', '>=', $from)->where('recorded_at', '<', $to)
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->get(['method', 'amount_cents'])->groupBy('method')
            // In full on the day of the sale: refunds are money out on the day they're paid back (Refunds, 25.5).
            ->map(fn ($g) => (int) $g->sum(fn (Sale $s) => $s->amount_cents))->all();
    }

    /**
     * A sale on account is paid (23.5a): in person (cash, card machine, QR at the counter, counted in the day's takings)
     * or by EFT.
     */
    public function settle(Sale $sale, string $how, string $byId, string $byName): void
    {
        if ($sale->method !== 'account' || $sale->settled_at !== null || $sale->status !== 'recorded') {
            throw new SaleProblem('This sale isn’t waiting to be paid.');
        }
        if (! isset(InPersonPayments::METHODS[$how]) && $how !== 'eft') {
            throw new SaleProblem('Choose how it was paid.');
        }
        DB::connection($this->context->connectionName())->transaction(function () use ($sale, $how, $byId, $byName): void {
            $sale->update(['settled_at' => now(), 'settled_how' => $how]);
            if (isset(InPersonPayments::METHODS[$how])) {
                app(InPersonPayments::class)->record('sale', $sale->id, $how, $sale->amount_cents - $sale->refunded_cents, $byId, $byName, $sale->branch_id);
            }
        });
        $this->audit->record('sales.settled', 'sale', $sale->id, ['how' => $how, 'by' => $byName]);
    }

    /** A refund in store — only within the return window (decision D), never more than was paid. */
    /** The ways a sale paid in each way can be paid back (store credit is always a choice, never forced: 25.5). */
    public const REFUND_METHODS = ['cash' => ['cash', 'store_credit'], 'card' => ['card_machine', 'eft', 'store_credit'], 'qr' => ['eft', 'cash', 'store_credit'], 'eft' => ['eft', 'cash', 'store_credit'],
        'account' => ['cash', 'eft', 'store_credit']];

    public function refund(Sale $sale, int $cents, string $by, ?string $method = null, string $reason = 'Refund', ?string $note = null, ?string $byId = null): void
    {
        $method ??= self::REFUND_METHODS[$sale->method][0] ?? 'cash';
        if (! in_array($method, self::REFUND_METHODS[$sale->method] ?? ['cash'], true)) {
            throw new SaleProblem('A sale paid that way can’t be refunded that way.');
        }
        $window = app(RefundWindow::class);
        if ($sale->status !== 'recorded') {
            throw new SaleProblem('Only recorded sales can be refunded.');
        }
        if (! $window->open($sale->recorded_at)) {
            throw new SaleProblem($window->days() === 0 ? 'This business doesn’t give refunds.' : 'Refunds for this sale closed on '.$window->finalAt($sale->recorded_at)->format('j M Y').'.');
        }
        $cents = min($cents, $sale->amount_cents - $sale->refunded_cents);
        if ($cents <= 0) {
            throw new SaleProblem('This sale has already been refunded in full.');
        }
        $sale->update(['refunded_cents' => $sale->refunded_cents + $cents]);
        event(new PurchaseRefunded('sale', $sale->id, $cents));
        $this->audit->record('sales.refunded', 'sale', $sale->id, ['cents' => $cents, 'by' => $by]);
        // One record of every refund; paid back at the counter, it's money out of today's cash-up (25.5).
        $customer = $sale->contact_id === null ? [] : ['name' => $this->contacts->names([$sale->contact_id])[$sale->contact_id] ?? '',
            'email' => $this->contacts->emails([$sale->contact_id])[$sale->contact_id] ?? null, 'what' => __('your in-store purchase')];
        app(Refunds::class)->record('sale', $sale->id, $cents, $method, $reason, $note, $byId, $by, $sale->branch_id, $customer);
    }

    private function decide(Sale $sale, string $status, string $byId, string $byName): void
    {
        if ($sale->status !== 'pending') {
            throw new SaleProblem('This sale has already been decided.');
        }
        $sale->update(['status' => $status, 'decided_by' => $byId, 'decided_by_name' => $byName, 'decided_at' => now()]);
        $this->audit->record($status === 'recorded' ? 'sales.approved' : 'sales.declined', 'sale', $sale->id, ['by' => $byName]);
    }

    /** A recorded sale: a purchase (rewards; final once the return window closes) and an email receipt. */
    private function complete(Sale $sale): void
    {
        event(new PurchaseMade('sale', $sale->id, $sale->amount_cents, $sale->amount_cents, $sale->branch_id, app(RefundWindow::class)->finalAt($sale->recorded_at)));
        $email = $sale->contact_id === null ? null : ($this->contacts->emails([$sale->contact_id])[$sale->contact_id] ?? null);
        if ($email === null || $sale->contact_id === null) {
            return; // no email: no receipt (an SMS would spend the business's credits on every sale)
        }
        $tenant = $this->context->current();
        app(MessageTemplates::class)->email('sale.receipt', $email, ['client' => $this->contacts->names([$sale->contact_id])[$sale->contact_id] ?? 'there',
            'business' => $tenant->displayName(), 'amount' => Money::format((int) $sale->amount_cents), 'when' => $sale->recorded_at->setTimezone($tenant->timezone())->format('j M Y')]);
    }
}
