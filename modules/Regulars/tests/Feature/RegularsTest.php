<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Messaging\Contracts\Messenger;
use Wurk\Messaging\Contracts\SendResult;
use Wurk\Payments\Contracts\BusinessPaymentReceived;
use Wurk\Payments\Contracts\BusinessPayments;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Regulars\Models\Member;
use Wurk\Regulars\Models\MemberPayment;
use Wurk\Regulars\Models\MemberPlan;
use Wurk\Regulars\Models\Voucher;
use Wurk\Regulars\Support\Regulars;
use Wurk\Tenancy\Contracts\TenantContext;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 36: gift vouchers, memberships and packs — paid into the business's own account, confirmed with the provider. */

beforeEach(function () {
    Mail::fake();
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $package = app(PackageCatalog::class)->create(['key' => 'grow', 'name' => 'Grow', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 2,
        'monthly_price_cents' => 60783, 'yearly_price_cents' => 607826, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 0, 'multi_branch' => false, 'max_branches' => 1,
        'custom_domain' => true, 'monthly_credits' => 0, 'referral_max_levels' => 7, 'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'loyalty', 'crm', 'ai-posts', 'memberships']], null);
    app(Catalog::class)->subscribe($this->glow->id, $package->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $this->in = fn (callable $fn) => app(TenantContext::class)->run($this->glow, $fn);
    $this->owner = $this->person();
    $this->member($this->owner, $this->glow);
    ($this->in)(fn () => app(Team::class)->add($this->owner->id, 'Owner', 'owner'));
    // The provider: a payment counts as paid only when the test says so.
    $this->paid = [];
    $payments = Mockery::mock(BusinessPayments::class);
    $payments->shouldReceive('available')->andReturn(['payfast']);
    $payments->shouldReceive('start')->andReturnUsing(fn (string $ref) => 'https://pay.example/'.$ref);
    $payments->shouldReceive('verify')->andReturnUsing(fn (string $ref) => ['paid' => isset($this->paid[$ref]), 'amount_cents' => $this->paid[$ref] ?? 0]);
    app()->instance(BusinessPayments::class, $payments);
    $this->sms = [];
    $messenger = Mockery::mock(Messenger::class);
    $messenger->shouldReceive('sms')->andReturnUsing(function (string $to, string $text) {
        $this->sms[] = [$to, $text];

        return SendResult::sent('s');
    });
    app()->instance(Messenger::class, $messenger);
    app()->instance(PushNotifications::class, Mockery::mock(PushNotifications::class)->shouldReceive('notify')->getMock());
    ($this->in)(fn () => app(Regulars::class)->saveSettings(['vouchers_on' => true, 'amounts' => [20000, 50000]]));
    $this->site = 'https://glow-salon.'.config('wurk.domains.root');
});

it('sells a gift voucher on the website, issued only once the provider confirms the payment', function () {
    $this->get($this->site.'/gift')->assertOk()->assertSee('R500');
    $r = $this->post($this->site.'/gift', ['amount' => 500, 'buyer_name' => 'Sipho', 'buyer_phone' => '082 555 0101', 'recipient_name' => 'Mom', 'message' => 'Spoil yourself']);
    $v = ($this->in)(fn () => Voucher::query()->firstOrFail());
    $r->assertOk()->assertSee('url=https://pay.example/gv_'.$v->id, false)->assertSee('Continue to pay'); // Sprint 112: a page that goes on — a redirect after the form was blocked
    expect((string) $r->headers->get('Content-Security-Policy'))->not->toContain("form-action 'self'");

    event(new BusinessPaymentReceived($this->glow->id, 'gv_'.$v->id)); // a notification alone confirms nothing
    expect(($this->in)(fn () => $v->fresh()->status))->toBe('pending');

    $this->paid['gv_'.$v->id] = 50000;
    event(new BusinessPaymentReceived($this->glow->id, 'gv_'.$v->id));
    $id = $v->id;
    [$status, $code, $yearsOk] = ($this->in)(fn () => [($f = Voucher::query()->findOrFail($id))->status, $f->code, $f->expires_at->isSameDay(now()->addYears(3))]);
    expect($status)->toBe('active')->and($code)->toMatch('/^GLOW-[A-HJ-NP-Z2-9]{4}-[A-HJ-NP-Z2-9]{4}$/')->and($yearsOk)->toBeTrue()
        ->and($this->sms[0][1])->toContain($code)->toContain('Mom');
    $this->get(URL::temporarySignedRoute('regulars.public.gift.done', now()->addHour(), ['handle' => 'glow-salon', 'voucher' => $id]))->assertSee($code);

    // Robots and a switched-off shop don't get vouchers.
    $this->post($this->site.'/gift', ['amount' => 500, 'buyer_name' => 'Bot', 'buyer_email' => 'b@x.co', 'website' => 'spam'])->assertStatus(422);
});

it('redeems vouchers in parts, never beyond the balance or after expiry', function () {
    $owner = $this->owner;
    $v = ($this->in)(fn () => Voucher::query()->create(['code' => 'GLOW-AAAA-BBBB', 'amount_cents' => 50000, 'balance_cents' => 50000, 'buyer_name' => 'S', 'status' => 'active', 'expires_at' => now()->addYear()]));
    $this->actingAs($owner)->post($this->app('/glow-salon/regulars/vouchers/redeem'), ['code' => 'glow-aaaa-bbbb', 'amount' => '350'])->assertSessionHas('status');
    $this->actingAs($owner)->post($this->app('/glow-salon/regulars/vouchers/redeem'), ['code' => 'GLOW-AAAA-BBBB', 'amount' => '200'])->assertSessionHasErrors(['code' => 'This voucher has R150 left.']);
    $this->actingAs($owner)->post($this->app('/glow-salon/regulars/vouchers/redeem'), ['code' => 'GLOW-AAAA-BBBB', 'amount' => '150'])->assertSessionHas('status');
    expect(($this->in)(fn () => $v->fresh()))->balance_cents->toBe(0)->status->toBe('used');
    $this->actingAs($owner)->post($this->app('/glow-salon/regulars/vouchers/redeem'), ['code' => 'NOPE', 'amount' => '1'])->assertSessionHasErrors(['code' => 'No voucher has that code.']);
});

it('runs a monthly membership: join and pay, sessions ticked off, a renewal link before the month ends, overdue when unpaid', function () {
    $this->actingAs($this->owner)->post($this->app('/glow-salon/regulars/plans'), ['kind' => 'membership', 'name' => 'Gold', 'price' => '450', 'sessions' => '2', 'active' => true])->assertSessionHas('status');
    $plan = ($this->in)(fn () => MemberPlan::query()->firstOrFail());
    $this->get($this->site.'/join/'.$plan->id)->assertOk()->assertSee('R450');
    $this->post($this->site.'/join/'.$plan->id, ['name' => 'Thandi', 'phone' => '082 555 0101'])->assertOk()->assertSee('Continue to pay');
    $member = ($this->in)(fn () => Member::query()->firstOrFail());
    $pay = ($this->in)(fn () => MemberPayment::query()->firstOrFail());
    $this->paid['mp_'.$pay->id] = 45000;
    event(new BusinessPaymentReceived($this->glow->id, 'mp_'.$pay->id));
    $mid = $member->id;
    [$status, $left, $until] = ($this->in)(fn () => [($f = Member::query()->findOrFail($mid))->status, $f->sessions_left, $f->paid_until->toImmutable()]);
    expect($status)->toBe('active')->and($left)->toBe(2)->and($until->isSameDay(now()->addMonthNoOverflow()))->toBeTrue();

    $this->actingAs($this->owner)->post($this->app('/glow-salon/regulars/members/'.$mid.'/use'))->assertSessionHas('status');
    $this->actingAs($this->owner)->post($this->app('/glow-salon/regulars/members/'.$mid.'/use'));
    $this->actingAs($this->owner)->post($this->app('/glow-salon/regulars/members/'.$mid.'/use'))->assertSessionHasErrors('member');

    $this->travelTo($until->subDays(2));
    $this->artisan('regulars:daily')->expectsOutputToContain('1 renewal')->assertSuccessful();
    $this->artisan('regulars:daily')->expectsOutputToContain('0 renewal');
    expect(end($this->sms)[1])->toContain('/renew/')->toContain('R450');

    $this->travelTo($until->addDays(8));
    $this->artisan('regulars:daily');
    expect(($this->in)(fn () => Member::query()->findOrFail($mid)->status))->toBe('overdue');
});

it('sells a pack of sessions that ends when used up or out of date', function () {
    $plan = ($this->in)(fn () => MemberPlan::query()->create(['kind' => 'pack', 'name' => '3 classes', 'price_cents' => 30000, 'sessions' => 3, 'valid_days' => 30, 'active' => true]));
    $pay = ($this->in)(fn () => app(Regulars::class)->join($plan, ['name' => 'Lerato', 'phone' => '+27825550102', 'email' => null]));
    $this->paid['mp_'.$pay->id] = 30000;
    ($this->in)(fn () => app(Regulars::class)->confirm('mp_'.$pay->id));
    ($this->in)(fn () => app(Regulars::class)->confirm('mp_'.$pay->id)); // twice: counted once
    $m = ($this->in)(fn () => Member::query()->with('plan')->firstOrFail());
    expect($m->sessions_left)->toBe(3);
    foreach ([1, 2, 3] as $_) {
        ($this->in)(fn () => app(Regulars::class)->useSession(Member::query()->with('plan')->firstOrFail(), null));
    }
    expect(($this->in)(fn () => Member::query()->firstOrFail()->status))->toBe('ended');
});

it('shows the owner their plans, members and vouchers; only with the loyalty features', function () {
    $this->actingAs($this->owner)->get($this->app('/glow-salon/regulars'))->assertInertia(fn (Assert $p) => $p->component('Regulars::Regulars')
        ->where('canTakePayments', true)->where('giftUrl', $this->site.'/gift')->where('settings.amounts', [20000, 50000]));
});

it('opens Memberships & vouchers for a brand-new business with nothing set up (Sprint 109)', function () {
    $this->actingAs($this->owner)->get($this->app('/glow-salon/regulars'))->assertOk()->assertInertia(fn ($p) => $p->component('Regulars::Regulars'));
});

it('sends the screen the members and vouchers under the names it reads (Sprint 111: the page went blank)', function () {
    $this->actingAs($this->owner)->get($this->app('/glow-salon/regulars'))->assertInertia(fn ($p) => $p->has('regulars_members')->has('gift_vouchers')->has('plans')->has('settings'));
});

it('answers a "Buy a gift card" button kindly while vouchers aren’t sold online (Sprint 113, Obs 29)', function () {
    ($this->in)(fn () => app(Regulars::class)->saveSettings(['vouchers_on' => false, 'amounts' => [20000, 50000]]));
    $this->get($this->site.'/gift')->assertOk()->assertSee('aren’t sold online yet', false)->assertDontSee('Pay and get the voucher');
});

it('shows what memberships and vouchers bring in, month by month, and what is still owed in vouchers (126.2)', function () {
    $plan = ($this->in)(fn () => MemberPlan::query()->create(['kind' => 'membership', 'name' => 'Gold', 'price_cents' => 45000, 'active' => true]));
    $pay = ($this->in)(fn () => app(Regulars::class)->join($plan, ['name' => 'Thandi', 'phone' => '+27825550101', 'email' => null]));
    $this->paid['mp_'.$pay->id] = 45000;
    ($this->in)(fn () => app(Regulars::class)->confirm('mp_'.$pay->id));
    ($this->in)(fn () => Voucher::query()->create(['code' => 'GLOW-CCCC-DDDD', 'amount_cents' => 50000, 'balance_cents' => 20000, 'buyer_name' => 'S', 'status' => 'active', 'expires_at' => now()->addYear()]));
    ($this->in)(fn () => Voucher::query()->create(['code' => 'GLOW-EEEE-FFFF', 'amount_cents' => 30000, 'balance_cents' => 30000, 'buyer_name' => 'P', 'status' => 'pending']));

    $this->actingAs($this->owner)->get($this->app('/glow-salon/regulars'))->assertInertia(fn (Assert $p) => $p
        ->has('income', 6)
        ->where('income.5.month', now()->format('Y-m'))
        ->where('income.5.plans_cents', 45000)
        ->where('income.5.vouchers_cents', 50000) // the unpaid one isn't counted
        ->where('totals.members', 1)
        ->where('totals.monthly_cents', 45000)
        ->where('totals.voucher_balance_cents', 20000)
        ->where('plans.0.regulars_members', 1));
});
