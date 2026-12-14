<?php

declare(strict_types=1);

namespace Wurk\Regulars\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;
use Wurk\Platform\Support\OnToPayment;
use Wurk\Regulars\Models\Member;
use Wurk\Regulars\Models\MemberPayment;
use Wurk\Regulars\Models\MemberPlan;
use Wurk\Regulars\Models\Voucher;
use Wurk\Regulars\Support\Regulars;
use Wurk\Tenancy\Contracts\CurrentTenant;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * On the business's own address (Sprint 36): buy a gift voucher, join a membership or buy a pack, and pay the next
 * month from a reminder. No session (nothing signed in); a hidden spam field and rate limits; results by signed link.
 */
final readonly class PublicRegularsController
{
    public function __construct(private TenantDirectory $tenants, private TenantContext $context) {}

    public function gift(string $handle): Response
    {
        return $this->within($handle, fn (CurrentTenant $t) => $this->giftForm($t, null));
    }

    public function buyGift(Request $request, string $handle): Response
    {
        return $this->within($handle, function (CurrentTenant $t) use ($request) {
            $r = app(Regulars::class);
            abort_unless($r->settings()['vouchers_on'], 404);
            if ($request->filled('website')) {
                abort(422); // the hidden field only robots fill
            }
            $v = Validator::make($request->all(), ['amount' => ['required', 'integer', 'min:50', 'max:20000'], 'buyer_name' => ['required', 'string', 'max:120'],
                'buyer_email' => ['required_without:buyer_phone', 'nullable', 'email', 'max:190'], 'buyer_phone' => ['nullable', 'regex:/^\+?[0-9 ]{9,15}$/'],
                'recipient_name' => ['nullable', 'string', 'max:120'], 'message' => ['nullable', 'string', 'max:300']],
                ['buyer_email.required_without' => 'Add your email or cellphone number so we can send you the voucher.']);
            if ($v->fails()) {
                return $this->giftForm($t, (string) $v->errors()->first(), 422);
            }
            $d = $v->validated();
            $voucher = $r->startVoucher(['amount_cents' => (int) $d['amount'] * 100, 'buyer_name' => strip_tags($d['buyer_name']), 'buyer_email' => $d['buyer_email'] ?? null,
                'buyer_phone' => isset($d['buyer_phone']) ? preg_replace('/\s/', '', $d['buyer_phone']) : null, 'recipient_name' => isset($d['recipient_name']) ? strip_tags($d['recipient_name']) : null,
                'message' => isset($d['message']) ? strip_tags($d['message']) : null]);
            $url = $r->payUrl('gv_'.$voucher->id, $voucher->amount_cents, 'Gift voucher', $voucher->buyer_name, $voucher->buyer_email,
                URL::temporarySignedRoute('regulars.public.gift.done', now()->addDay(), ['handle' => $t->handle(), 'voucher' => $voucher->id]));

            return $url === null ? $this->giftForm($t, 'Online payments aren’t switched on yet. Please buy your voucher in store.', 422) : OnToPayment::to($url);
        });
    }

    public function giftDone(string $handle, string $voucher): Response
    {
        return $this->within($handle, function (CurrentTenant $t) use ($voucher) {
            app(Regulars::class)->confirm('gv_'.$voucher);
            $v = Voucher::query()->findOrFail($voucher);

            return $this->view('done', ['business' => $t->displayName(), 'paid' => $v->status === 'active',
                'lines' => $v->status === 'active' ? ['Your voucher code: '.$v->code, 'We’ve sent it to you too. It’s valid until '.$v->expires_at?->format('j F Y').'.'] : ['We’re waiting for the payment to come through. Check your email in a few minutes.']]);
        });
    }

    public function plan(string $handle, string $plan): Response
    {
        return $this->within($handle, fn (CurrentTenant $t) => $this->planForm($t, MemberPlan::query()->where('active', true)->findOrFail($plan), null));
    }

    public function join(Request $request, string $handle, string $plan): Response
    {
        return $this->within($handle, function (CurrentTenant $t) use ($request, $plan) {
            $p = MemberPlan::query()->where('active', true)->findOrFail($plan);
            if ($request->filled('website')) {
                abort(422);
            }
            $v = Validator::make($request->all(), ['name' => ['required', 'string', 'max:120'], 'phone' => ['required', 'regex:/^\+?[0-9 ]{9,15}$/'], 'email' => ['nullable', 'email', 'max:190']],
                ['phone.*' => 'Add your cellphone number, so we can remind you before you pay again.']);
            if ($v->fails()) {
                return $this->planForm($t, $p, (string) $v->errors()->first(), 422);
            }
            $d = $v->validated();
            $r = app(Regulars::class);
            $payment = $r->join($p, ['name' => strip_tags($d['name']), 'phone' => preg_replace('/\s/', '', $d['phone']), 'email' => $d['email'] ?? null]);

            return $this->pay($t, $payment, $p, (string) strip_tags($d['name']), $d['email'] ?? null) ?? $this->planForm($t, $p, 'Online payments aren’t switched on yet. Please join in store.', 422);
        });
    }

    public function renew(string $handle, string $member): Response
    {
        return $this->within($handle, function (CurrentTenant $t) use ($member) {
            $m = Member::query()->with('plan')->findOrFail($member);
            abort_if($m->plan === null || $m->status === 'ended', 410, 'This membership has ended. Join again on the website.');
            $payment = MemberPayment::query()->create(['member_id' => $m->id, 'cents' => $m->plan->price_cents]);

            return $this->pay($t, $payment, $m->plan, $m->name, $m->email) ?? abort(503, 'Online payments aren’t available right now.');
        });
    }

    public function joined(string $handle, string $payment): Response
    {
        return $this->within($handle, function (CurrentTenant $t) use ($payment) {
            app(Regulars::class)->confirm('mp_'.$payment);
            $p = MemberPayment::query()->findOrFail($payment);
            $m = Member::query()->with('plan')->findOrFail($p->member_id);

            return $this->view('done', ['business' => $t->displayName(), 'paid' => $p->status === 'paid', 'lines' => $p->status === 'paid'
                ? [($m->plan?->kind === 'pack' ? 'Your pack is ready: '.$m->sessions_left.' sessions, until ' : 'You’re a member until ').$m->paid_until?->format('j F Y').'.', 'Show your name when you visit.']
                : ['We’re waiting for the payment to come through. Refresh in a minute.']]);
        });
    }

    private function pay(CurrentTenant $t, MemberPayment $payment, MemberPlan $plan, string $name, ?string $email): RedirectResponse|Response|null
    {
        $url = app(Regulars::class)->payUrl('mp_'.$payment->id, $payment->cents, $plan->name, $name, $email,
            URL::temporarySignedRoute('regulars.public.joined', now()->addDay(), ['handle' => $t->handle(), 'payment' => $payment->id]));

        return $url === null ? null : OnToPayment::to($url);
    }

    private function giftForm(CurrentTenant $t, ?string $problem, int $status = 200): Response
    {
        $s = app(Regulars::class)->settings();
        // Sprint 113 (Obs 29): a site's "Buy a gift card" button comes here — when vouchers aren't sold online yet,
        // say so and point back, instead of a "page not found".
        if (! $s['vouchers_on']) {
            return $this->view('gift', ['business' => $t->displayName(), 'amounts' => [], 'off' => true, 'action' => '',
                'problem' => __('Gift vouchers aren’t sold online yet — please ask us in person or by WhatsApp.')], 200);
        }

        return $this->view('gift', ['business' => $t->displayName(), 'amounts' => $s['amounts'], 'off' => false, 'problem' => $problem, 'action' => route('regulars.public.gift.buy', ['handle' => $t->handle()])], $status);
    }

    private function planForm(CurrentTenant $t, MemberPlan $p, ?string $problem, int $status = 200): Response
    {
        return $this->view('join', ['business' => $t->displayName(), 'plan' => $p, 'problem' => $problem, 'action' => route('regulars.public.join', ['handle' => $t->handle(), 'plan' => $p->id])], $status);
    }

    /** @param array<string, mixed> $data */
    private function view(string $name, array $data, int $status = 200): Response
    {
        return response()->view('regulars::public.'.$name, $data, $status)->header('X-Robots-Tag', 'noindex');
    }

    private function within(string $handle, \Closure $fn): Response
    {
        $tenant = $this->tenants->findByHandle($handle);
        abort_if($tenant === null || ! $tenant->isActive(), 404);

        return $this->context->run($tenant, fn () => $fn($tenant));
    }
}
