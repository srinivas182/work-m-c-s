<?php

declare(strict_types=1);

namespace Wurk\Regulars\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Payments\Contracts\BusinessPayments;
use Wurk\Regulars\Models\Member;
use Wurk\Regulars\Models\MemberPayment;
use Wurk\Regulars\Models\MemberPlan;
use Wurk\Regulars\Models\Voucher;
use Wurk\Regulars\Support\Regulars;
use Wurk\Tenancy\Contracts\TenantContext;

/** Customers → Regulars (Sprint 36): memberships and packs, members, gift vouchers and redeeming them. */
final readonly class RegularsController
{
    public function __construct(private Regulars $regulars, private TenantContext $context) {}

    public function show(BusinessPayments $payments): Response
    {
        $site = 'https://'.$this->context->current()->handle().'.'.config('wurk.domains.root');

        return Inertia::render('Regulars::Regulars', [
            'canTakePayments' => $payments->available() !== [],
            'settings' => $this->regulars->settings(),
            'giftUrl' => $site.'/gift',
            'plans' => MemberPlan::query()->orderBy('kind')->orderBy('price_cents')->get()->map(fn (MemberPlan $p) => [
                'id' => $p->id, 'kind' => $p->kind, 'name' => $p->name, 'description' => $p->description, 'price_cents' => $p->price_cents, 'sessions' => $p->sessions,
                'valid_days' => $p->valid_days, 'active' => $p->active, 'url' => $site.'/join/'.$p->id,
                'regulars_members' => Member::query()->where('plan_id', $p->id)->whereIn('status', ['active', 'overdue'])->count()])->all(),
            'regulars_members' => Member::query()->with('plan')->whereIn('status', ['active', 'overdue'])->orderBy('paid_until')->limit(300)->get()->map(fn (Member $m) => [
                'id' => $m->id, 'name' => $m->name, 'phone' => $m->phone, 'plan' => $m->plan->name ?? '', 'kind' => $m->plan->kind ?? 'membership', 'status' => $m->status,
                'sessions_left' => $m->sessions_left, 'paid_until' => $m->paid_until?->toIso8601String()])->all(),
            'gift_vouchers' => Voucher::query()->where('status', '!=', 'pending')->latest()->limit(100)->get()->map(fn (Voucher $v) => [
                'code' => $v->code, 'amount_cents' => $v->amount_cents, 'balance_cents' => $v->balance_cents, 'buyer' => $v->buyer_name, 'for' => $v->recipient_name,
                'status' => $v->status, 'expires_at' => $v->expires_at?->toIso8601String()])->all(),
            'income' => $this->income(),
            'totals' => $this->totals(),
        ]);
    }

    /**
     * 126.2: what memberships, packs and gift vouchers brought in, month by month (the last 6, oldest first), so the
     * page shows whether this money is growing — not only the forms to set it up.
     *
     * @return list<array{month: string, label: string, plans_cents: int, vouchers_cents: int}>
     */
    private function income(): array
    {
        $from = now()->startOfMonth()->subMonths(5);
        $months = [];
        for ($m = $from->copy(); $m <= now(); $m->addMonth()) {
            $months[$m->format('Y-m')] = ['month' => $m->format('Y-m'), 'label' => $m->format('M'), 'plans_cents' => 0, 'vouchers_cents' => 0];
        }
        foreach (MemberPayment::query()->where('status', 'paid')->where('updated_at', '>=', $from)->get(['cents', 'updated_at']) as $p) {
            $key = $p->updated_at?->format('Y-m');
            if ($key !== null && isset($months[$key])) {
                $months[$key]['plans_cents'] += $p->cents;
            }
        }
        foreach (Voucher::query()->whereNotIn('status', ['pending', 'cancelled'])->where('created_at', '>=', $from)->get(['amount_cents', 'created_at']) as $v) {
            $key = $v->created_at?->format('Y-m');
            if ($key !== null && isset($months[$key])) {
                $months[$key]['vouchers_cents'] += $v->amount_cents;
            }
        }

        return array_values($months);
    }

    /** @return array{members: int, overdue: int, monthly_cents: int, voucher_balance_cents: int} */
    private function totals(): array
    {
        $active = Member::query()->with('plan')->whereIn('status', ['active', 'overdue'])->get();

        return [
            'members' => $active->count(),
            'overdue' => $active->where('status', 'overdue')->count(),
            // What the memberships bring in each month at today's prices (packs are one-off, so they're left out).
            'monthly_cents' => (int) $active->filter(fn (Member $m) => ($m->plan->kind ?? '') === 'membership')->sum(fn (Member $m) => (int) ($m->plan->price_cents ?? 0)),
            // Vouchers sold but not yet spent: money already taken that customers will still come in for.
            'voucher_balance_cents' => (int) Voucher::query()->where('status', 'active')->sum('balance_cents'),
        ];
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $d = $request->validate(['vouchers_on' => ['required', 'boolean'], 'amounts' => ['required', 'array', 'min:1', 'max:6'], 'amounts.*' => ['integer', 'min:50', 'max:20000']]);
        $this->regulars->saveSettings(['vouchers_on' => (bool) $d['vouchers_on'], 'amounts' => array_values(array_map(fn ($r) => (int) $r * 100, $d['amounts']))]);

        return back()->with('status', 'Saved.');
    }

    public function savePlan(Request $request, ?string $plan = null): RedirectResponse
    {
        $d = $request->validate(['kind' => ['required', Rule::in(['membership', 'pack'])], 'name' => ['required', 'string', 'max:120'], 'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'numeric', 'min:10', 'max:100000'], 'sessions' => ['nullable', 'required_if:kind,pack', 'integer', 'min:1', 'max:500'],
            'valid_days' => ['nullable', 'required_if:kind,pack', 'integer', 'min:7', 'max:730'], 'active' => ['required', 'boolean']]);
        $data = ['kind' => $d['kind'], 'name' => strip_tags($d['name']), 'description' => isset($d['description']) ? strip_tags($d['description']) : null,
            'price_cents' => (int) round((float) $d['price'] * 100), 'sessions' => $d['sessions'] ?? null, 'valid_days' => $d['kind'] === 'pack' ? $d['valid_days'] : null, 'active' => (bool) $d['active']];
        $plan === null ? MemberPlan::query()->create($data) : MemberPlan::query()->findOrFail($plan)->update($data);

        return back()->with('status', 'Saved. Members keep the price they joined at until they renew.');
    }

    public function useSession(Request $request, string $member): RedirectResponse
    {
        $m = Member::query()->with('plan')->findOrFail($member);
        $this->regulars->useSession($m, (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', $m->sessions_left === null ? 'Ticked off.' : 'Ticked off: '.$m->fresh()?->sessions_left.' left.');
    }

    public function endMember(string $member): RedirectResponse
    {
        Member::query()->whereKey($member)->update(['status' => 'ended']);

        return back()->with('status', 'Ended. They won’t get any more reminders.');
    }

    public function redeem(Request $request): RedirectResponse
    {
        $d = $request->validate(['code' => ['required', 'string', 'max:20'], 'amount' => ['required', 'numeric', 'min:0.01']]);
        $v = $this->regulars->redeem($d['code'], (int) round((float) $d['amount'] * 100), (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', 'Done. R'.number_format($v->balance_cents / 100, 2, '.', ',').' left on '.$v->code.'.');
    }
}
