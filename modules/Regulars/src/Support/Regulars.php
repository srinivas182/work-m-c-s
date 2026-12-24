<?php

declare(strict_types=1);

namespace Wurk\Regulars\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Crm\Contracts\ContactBook;
use Wurk\Messaging\Contracts\Messenger;
use Wurk\Payments\Contracts\BusinessPayments;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Regulars\Models\Member;
use Wurk\Regulars\Models\MemberPayment;
use Wurk\Regulars\Models\MemberPlan;
use Wurk\Regulars\Models\RegularsSettings;
use Wurk\Regulars\Models\Voucher;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Regular income (Sprint 36): gift vouchers, monthly memberships and packs of sessions. Paid into the business's own
 * PayFast or Yoco account (a payment is confirmed only by asking the provider); renewals by payment link; vouchers
 * last 3 years, as the Consumer Protection Act requires.
 */
final readonly class Regulars
{
    public const VOUCHER_YEARS = 3;

    public const DEFAULT_AMOUNTS = [20000, 50000, 100000];

    /** Days after paid-until before a membership counts as overdue, and before it ends. */
    public const GRACE_DAYS = 7;

    public const END_DAYS = 30;

    public function __construct(private TenantContext $context, private BusinessPayments $payments, private AuditLog $audit) {}

    /** @return array{vouchers_on: bool, amounts: list<int>} */
    public function settings(): array
    {
        $s = RegularsSettings::query()->find($this->context->id());

        return ['vouchers_on' => (bool) ($s->vouchers_on ?? false), 'amounts' => array_values(array_map('intval', $s->amounts ?? self::DEFAULT_AMOUNTS))];
    }

    /** @param array{vouchers_on: bool, amounts: list<int>} $s */
    public function saveSettings(array $s): void
    {
        RegularsSettings::query()->updateOrCreate(['tenant_id' => $this->context->id()], ['vouchers_on' => $s['vouchers_on'], 'amounts' => array_values(array_unique($s['amounts']))]);
    }

    /** Where to send the customer to pay, or null when the business takes no card payments online. */
    public function payUrl(string $reference, int $cents, string $description, string $name, ?string $email, string $return): ?string
    {
        if ($this->payments->available() === []) {
            return null;
        }

        return $this->payments->start($reference, $cents, $description, ['name' => $name, 'email' => $email], ['return' => $return, 'cancel' => $return]);
    }

    /** @param array{amount_cents: int, buyer_name: string, buyer_email: ?string, buyer_phone: ?string, recipient_name: ?string, message: ?string} $d */
    public function startVoucher(array $d): Voucher
    {
        return Voucher::query()->create([...$d, 'code' => $this->newCode(), 'balance_cents' => $d['amount_cents'], 'status' => 'pending']);
    }

    /** "GLOW-7KQP-3MXT": the business's letters and 8 characters that can't be confused (no 0/O, 1/I/L). */
    private function newCode(): string
    {
        $prefix = strtoupper(substr((string) preg_replace('/[^A-Za-z]/', '', $this->context->current()->displayName()), 0, 4)) ?: 'GIFT';
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
        do {
            $r = '';
            for ($i = 0; $i < 8; $i++) {
                $r .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $code = $prefix.'-'.substr($r, 0, 4).'-'.substr($r, 4);
        } while (Voucher::query()->where('code', $code)->exists());

        return $code;
    }

    /**
     * A provider said a payment for a voucher ("gv_…") or a membership ("mp_…") went through: checked with the
     * provider, then the voucher or membership starts. Safe to call twice.
     */
    public function confirm(string $reference): void
    {
        $paid = $this->payments->verify($reference);
        if (! $paid['paid']) {
            return;
        }
        if (str_starts_with($reference, 'gv_')) {
            $v = Voucher::query()->find(substr($reference, 3));
            if ($v !== null && $v->status === 'pending' && $paid['amount_cents'] >= $v->amount_cents) {
                $v->update(['status' => 'active', 'expires_at' => now()->addYears(self::VOUCHER_YEARS)]);
                $this->sendVoucher($v);
                $this->notify('A gift voucher was bought', $this->rand($v->amount_cents).' by '.$v->buyer_name);
            }

            return;
        }
        if (str_starts_with($reference, 'mp_')) {
            DB::connection($this->context->connectionName())->transaction(function () use ($reference, $paid): void {
                $p = MemberPayment::query()->lockForUpdate()->find(substr($reference, 3));
                if ($p === null || $p->status === 'paid' || $paid['amount_cents'] < $p->cents) {
                    return;
                }
                $p->update(['status' => 'paid']);
                $m = Member::query()->with('plan')->findOrFail($p->member_id);
                $plan = $m->plan;
                $from = $m->paid_until !== null && $m->paid_until->isFuture() ? CarbonImmutable::instance($m->paid_until) : CarbonImmutable::now();
                $m->update($plan?->kind === 'pack'
                    ? ['status' => 'active', 'sessions_left' => ($m->sessions_left ?? 0) + (int) $plan->sessions, 'paid_until' => now()->addDays($plan->valid_days ?? 90)]
                    : ['status' => 'active', 'sessions_left' => $plan?->sessions, 'paid_until' => $from->addMonthNoOverflow(), 'reminded_at' => null]);
                $this->notify($plan?->kind === 'pack' ? 'A pack was bought' : 'A membership was paid', $m->name.' · '.($plan->name ?? ''));
            });
        }
    }

    public function redeem(string $code, int $cents, ?string $by): Voucher
    {
        $v = Voucher::query()->where('code', strtoupper(trim($code)))->first();
        $why = match (true) {
            $v === null => 'No voucher has that code.',
            $v->status === 'pending' => 'This voucher hasn’t been paid for.',
            $v->status !== 'active' || $v->expires_at?->isPast() => 'This voucher has been used up or has expired.',
            $cents < 1 || $cents > $v->balance_cents => 'This voucher has '.$this->rand($v->balance_cents).' left.',
            default => null,
        };
        if ($why !== null || $v === null) {
            throw ValidationException::withMessages(['code' => (string) $why]);
        }
        DB::connection($this->context->connectionName())->table('gift_voucher_uses')->insert(['id' => strtolower((string) Str::ulid()), 'tenant_id' => $this->context->id(),
            'voucher_id' => $v->id, 'cents' => $cents, 'by' => $by, 'created_at' => now(), 'updated_at' => now()]);
        $left = $v->balance_cents - $cents;
        $v->update(['balance_cents' => $left, 'status' => $left === 0 ? 'used' : 'active']);
        $this->audit->record('regulars.voucher_redeemed', 'voucher', $v->id, ['cents' => $cents, 'by' => $by]);

        return $v;
    }

    /** @param array{name: string, phone: ?string, email: ?string} $d */
    public function join(MemberPlan $plan, array $d): MemberPayment
    {
        $contact = app(ContactBook::class)->remember($d['name'], $d['phone'], $d['email'], 'membership', $plan->id, null, 'Joined '.$plan->name);
        $m = Member::query()->create([...$d, 'plan_id' => $plan->id, 'contact_id' => $contact, 'status' => 'pending']);

        return MemberPayment::query()->create(['member_id' => $m->id, 'cents' => $plan->price_cents]);
    }

    /** A signed link a member pays their next month with (valid 14 days). */
    public function renewLink(Member $m): string
    {
        return URL::temporarySignedRoute('regulars.public.renew', now()->addDays(14), ['handle' => $this->context->current()->handle(), 'member' => $m->id]);
    }

    public function useSession(Member $m, ?string $by): void
    {
        if ($m->status !== 'active' || ($m->sessions_left !== null && $m->sessions_left < 1)) {
            throw ValidationException::withMessages(['member' => 'No sessions left.']);
        }
        DB::connection($this->context->connectionName())->table('regulars_sessions')->insert(['id' => strtolower((string) Str::ulid()), 'tenant_id' => $this->context->id(),
            'member_id' => $m->id, 'by' => $by, 'created_at' => now(), 'updated_at' => now()]);
        if ($m->sessions_left !== null) {
            $m->update(['sessions_left' => $m->sessions_left - 1, ...($m->sessions_left === 1 && $m->plan?->kind === 'pack' ? ['status' => 'ended'] : [])]);
        }
    }

    /**
     * Daily: reminders with a payment link 3 days before a membership's month ends; overdue after the grace days;
     * ended after a month unpaid; packs and vouchers past their date end. Returns how many reminders went out.
     */
    public function daily(): int
    {
        $sent = 0;
        foreach (Member::query()->with('plan')->where('status', 'active')->whereNull('reminded_at')->where('paid_until', '<=', now()->addDays(3))->get() as $m) {
            $plan = $m->plan;
            if ($plan === null || $plan->kind !== 'membership') {
                continue;
            }
            $text = 'Hi '.$m->name.', your '.$plan->name.' at '.$this->context->current()->displayName().' renews on '.$m->paid_until?->format('j M').'. Pay '
                .$this->rand($plan->price_cents).' here: '.$this->renewLink($m);
            if ($m->phone !== null) {
                app(Messenger::class)->sms($m->phone, $text, 'membership_renewal');
            }
            if ($m->email !== null) {
                Mail::raw($text, fn ($mail) => $mail->to($m->email)->subject('Your '.$plan->name.' renews soon'));
            }
            $m->update(['reminded_at' => now()]);
            $sent++;
        }
        Member::query()->where('status', 'active')->whereNotNull('paid_until')->where('paid_until', '<', now()->subDays(self::GRACE_DAYS))
            ->whereHas('plan', fn ($q) => $q->where('kind', 'membership'))->update(['status' => 'overdue']);
        Member::query()->where('status', 'overdue')->where('paid_until', '<', now()->subDays(self::END_DAYS))->update(['status' => 'ended']);
        Member::query()->where('status', 'active')->where('paid_until', '<', now())->whereHas('plan', fn ($q) => $q->where('kind', 'pack'))->update(['status' => 'ended']);
        Voucher::query()->where('status', 'active')->where('expires_at', '<', now())->update(['status' => 'expired']);

        return $sent;
    }

    private function sendVoucher(Voucher $v): void
    {
        $business = $this->context->current()->displayName();
        $text = ($v->recipient_name ? "{$v->recipient_name}, " : '').'a gift voucher for '.$this->rand($v->amount_cents)." at {$business}"
            .($v->message ? ": \"{$v->message}\"" : '').". Code: {$v->code} (valid until ".$v->expires_at?->format('j M Y').'). From '.$v->buyer_name.'.';
        if ($v->buyer_email !== null) {
            Mail::raw($text."\n\nForward this to the person it's for, or print it.", fn ($m) => $m->to((string) $v->buyer_email)->subject("Your {$business} gift voucher"));
        }
        if ($v->buyer_phone !== null) {
            app(Messenger::class)->sms($v->buyer_phone, $text, 'gift_voucher');
        }
    }

    private function notify(string $title, string $body): void
    {
        app(PushNotifications::class)->notify('regulars', $title, $body, 'https://'.config('wurk.domains.app').'/'.$this->context->current()->handle().'/regulars', 'regulars.manage');
    }

    private function rand(int $cents): string
    {
        return 'R'.number_format($cents / 100, $cents % 100 === 0 ? 0 : 2, '.', ',');
    }
}
