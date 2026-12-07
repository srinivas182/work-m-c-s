<?php

declare(strict_types=1);

namespace Wurk\Sales\Assistant;

use Illuminate\Support\Facades\Gate;
use Wurk\Access\Contracts\BranchRestriction;
use Wurk\Platform\Contracts\AssistantActionTool;
use Wurk\Platform\Contracts\AssistantRefused;
use Wurk\Platform\Money\Money;
use Wurk\Sales\Models\Sale;
use Wurk\Sales\Support\SaleProblem;
use Wurk\Sales\Support\Sales;
use Wurk\Tenancy\Contracts\BranchDirectory;

/**
 * Ask WURK (Sprint 86): "sold two braids to Thandi, R900 cash" — records an in-store sale as Sales → Record sale does:
 * linked to the customer when there's a name with a number or email (a walk-in when there's neither), counted in the
 * day's takings and cash-up, waiting for approval above the owner's amount. QR payments aren't recorded by voice — the
 * provider has to confirm those on the counter screen. Undo refunds it, while refunds are still open.
 */
final readonly class RecordSaleTool implements AssistantActionTool
{
    /** By voice: not QR (the provider confirms those on the screen). */
    public const METHODS = ['cash', 'card', 'eft', 'account'];

    public function __construct(private Sales $sales, private BranchDirectory $branches, private BranchRestriction $restriction) {}

    public function name(): string
    {
        return 'record_sale';
    }

    public function description(): string
    {
        return 'Record an in-store sale (money taken at the counter), with how it was paid and, if given, who bought it.';
    }

    public function parameters(): array
    {
        return ['amount' => 'the total paid in rand, e.g. 450 or 89.90', 'method' => 'cash, card, eft, or account (pays later)',
            'customer' => 'the customer’s name, if given', 'phone' => 'their mobile number, if given', 'email' => 'their email, if given',
            'note' => 'what was sold, in a few words', 'branch' => 'the branch (only if the business has several)'];
    }

    public function permission(): string
    {
        return 'sales.record';
    }

    public function entitlement(): string
    {
        return 'crm';
    }

    public function preview(array $params): array
    {
        $p = $this->check($params);
        $changes = [Money::format($p['cents']).' · '.Sales::METHODS[$p['method']], $p['customer'] === '' ? 'A walk-in customer' : 'Customer: '.$p['customer']];
        if ($p['note'] !== null) {
            $changes[] = $p['note'];
        }
        if ($p['approval']) {
            $changes[] = 'Over '.Money::format($this->sales->threshold()).': it waits for a manager’s approval';
        }

        return ['summary' => 'Record a sale of '.Money::format($p['cents']).($p['customer'] === '' ? '' : ' to '.$p['customer']), 'changes' => $changes];
    }

    public function apply(array $params): array
    {
        $p = $this->check($params);
        $user = auth()->user();
        $sale = $this->sales->record(['name' => $p['customer'], 'phone' => $p['phone'], 'email' => $p['email'], 'amount_cents' => $p['cents'], 'method' => $p['method'],
            'note' => $p['note'], 'branch_id' => $p['branch_id'], 'contact_id' => null],
            (string) $user?->getAuthIdentifier(), (string) (data_get($user, 'name') ?? 'Ask WURK'), 'Ask WURK', Gate::allows('sales.approve'));

        return ['done' => $sale->status === 'pending' ? 'Sale saved — it waits for a manager’s approval.' : 'Sale recorded: '.Money::format($p['cents']).' '.mb_strtolower(Sales::METHODS[$p['method']]).'.',
            'link' => route('tenant.sales'), 'undo' => ['sale_id' => $sale->id]];
    }

    public function undo(array $undo): bool
    {
        $sale = Sale::query()->find((string) ($undo['sale_id'] ?? ''));
        if ($sale === null) {
            return false;
        }
        $name = (string) (data_get(auth()->user(), 'name') ?? 'Ask WURK');
        try {
            if ($sale->status === 'pending') {
                $this->sales->decline($sale, (string) auth()->id(), $name);
            } else {
                $this->sales->refund($sale, $sale->amount_cents, $name, null, 'Undone in Ask WURK', null, (string) auth()->id());
            }
        } catch (SaleProblem) {
            return false; // refunds are closed for it, or it's already refunded
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{cents: int, method: string, customer: string, phone: string|null, email: string|null, note: string|null, branch_id: string|null, approval: bool}
     */
    private function check(array $params): array
    {
        $amount = $params['amount'] ?? null;
        $cents = is_numeric($amount) ? (int) round((float) $amount * 100) : 0;
        if ($cents < 1 || $cents > 100_000_000) {
            throw new AssistantRefused('How much was paid?');
        }
        $method = mb_strtolower(trim((string) ($params['method'] ?? '')));
        $method = ['card machine' => 'card', 'speedpoint' => 'card', 'bank' => 'eft', 'transfer' => 'eft', 'on account' => 'account', 'later' => 'account'][$method] ?? $method;
        if ($method === 'qr' || in_array($method, ['snapscan', 'zapper'], true)) {
            throw new AssistantRefused('QR payments are recorded on Sales → Record sale, where the payment is confirmed on the screen.');
        }
        if (! in_array($method, self::METHODS, true)) {
            throw new AssistantRefused('How was it paid — cash, card, EFT, or on account?');
        }
        $customer = trim(mb_substr((string) ($params['customer'] ?? ''), 0, 80));
        $phone = trim((string) ($params['phone'] ?? '')) ?: null;
        if ($phone !== null && preg_match('/^[+0-9 ()-]{6,20}$/', $phone) !== 1) {
            throw new AssistantRefused('That phone number doesn’t look right. What is it?');
        }
        $email = trim((string) ($params['email'] ?? '')) ?: null;
        if ($email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new AssistantRefused('That email doesn’t look right. What is it?');
        }
        if ($method === 'account' && $phone === null && $email === null) {
            throw new AssistantRefused('For a sale on account I need the customer’s phone or email, so you can ask them to pay.');
        }
        if ($customer === '' && ($phone !== null || $email !== null)) {
            throw new AssistantRefused('What is the customer’s name?');
        }
        $note = trim(mb_substr((string) ($params['note'] ?? ''), 0, 200)) ?: null;
        $allowed = $this->restriction->branchRestriction((string) auth()->id());
        $open = array_values(array_filter($this->branches->open(), fn (array $b) => $allowed === null || in_array($b['id'], $allowed, true)));
        $name = mb_strtolower(trim((string) ($params['branch'] ?? '')));
        if ($name !== '') {
            $branch = array_values(array_filter($open, fn (array $b) => mb_strtolower($b['name']) === $name))[0] ?? throw new AssistantRefused('Which branch?');
        } elseif ($this->branches->several() && count($open) !== 1) {
            throw new AssistantRefused('Which branch was the sale made at — '.implode(' or ', array_column($open, 'name')).'?');
        } else {
            $branch = $open[0] ?? null;
        }

        return ['cents' => $cents, 'method' => $method, 'customer' => $customer, 'phone' => $phone, 'email' => $email, 'note' => $note,
            'branch_id' => $branch['id'] ?? $this->branches->main(), 'approval' => ! Gate::allows('sales.approve') && $this->sales->threshold() > 0 && $cents > $this->sales->threshold()];
    }
}
