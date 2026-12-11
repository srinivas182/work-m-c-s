<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Shifts\Support\Payslips;
use Wurk\Tenancy\Contracts\TenantContext;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 37: payslips — pay, commission and tips, UIF 1% up to the ceiling, PAYE as the owner sets it, and annual leave (BCEA). */

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-05-31 18:00', 'Africa/Johannesburg'));
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $this->in = fn (callable $f) => app(TenantContext::class)->run($this->glow, $f);
    $this->owner = $this->person(['phone' => '+27831000000', 'email' => 'owner@glow.co.za']);
    $staff = $this->person(['phone' => '+27831000002', 'email' => 'lindiwe@glow.co.za']);
    $this->member($this->owner, $this->glow);
    $this->member($staff, $this->glow);
    [$this->lindiwe] = ($this->in)(function () use ($staff) {
        app(Team::class)->add($this->owner->id, 'Zodwa', 'owner');

        return [(string) app(Team::class)->add($staff->id, 'Lindiwe', 'staff')->id];
    });
    // 34 working days clocked (8 hours each) in April and May → 2 days' leave earned; 1 approved day taken.
    ($this->in)(function () {
        $d = CarbonImmutable::parse('2027-04-01 08:00', 'Africa/Johannesburg');
        $n = 0;
        while ($n < 34) {
            if (! $d->isWeekend()) {
                DB::connection(app(TenantContext::class)->connectionName())->table('clock_entries')->insert(['id' => (string) Str::ulid(), 'tenant_id' => $this->glow->id,
                    'member_id' => $this->lindiwe, 'in_at' => $d, 'out_at' => $d->addHours(8), 'created_at' => now(), 'updated_at' => now()]);
                $n++;
            }
            $d = $d->addDay();
        }
        DB::connection(app(TenantContext::class)->connectionName())->table('shift_requests')->insert(['id' => (string) Str::ulid(), 'tenant_id' => $this->glow->id,
            'member_id' => $this->lindiwe, 'kind' => 'leave', 'from' => '2027-05-21', 'until' => '2027-05-21', 'status' => 'approved', 'created_at' => now(), 'updated_at' => now()]);
    });
});

it('pays a monthly salary less UIF and PAYE, with annual leave left', function () {
    $url = $this->app('/glow-salon/shifts/payslips');
    $this->actingAs($this->owner)->put($url.'/'.$this->lindiwe, ['kind' => 'monthly', 'amount' => '9500', 'paye' => '0', 'uif' => true])->assertSessionHas('status');
    $this->actingAs($this->owner)->get($url.'?month=2027-05')->assertInertia(fn (Assert $p) => $p->component('Shifts::Payslips')
        ->where('payslips.0.gross_cents', 950000)->where('payslips.0.uif_cents', 9500)->where('payslips.0.uif_employer_cents', 9500)
        ->where('payslips.0.net_cents', 940500)->where('payslips.0.leave_days', 1));
});

it('caps UIF at the ceiling and pays by the hour from clocked hours', function () {
    ($this->in)(fn () => app(Payslips::class)->save($this->lindiwe, ['kind' => 'monthly', 'amount_cents' => 3000000, 'paye_cents' => 450000, 'uif' => true, 'started_on' => null], 'x'));
    $slip = ($this->in)(fn () => app(Payslips::class)->month(CarbonImmutable::parse('2027-05-01', 'Africa/Johannesburg'))[0]);
    expect($slip['uif_cents'])->toBe(17712)->and($slip['net_cents'])->toBe(3000000 - 17712 - 450000);

    ($this->in)(fn () => app(Payslips::class)->save($this->lindiwe, ['kind' => 'hourly', 'amount_cents' => 5000, 'paye_cents' => 0, 'uif' => false, 'started_on' => null], 'x'));
    $slip = ($this->in)(fn () => app(Payslips::class)->month(CarbonImmutable::parse('2027-05-01', 'Africa/Johannesburg'))[0]);
    expect($slip['basic_cents'])->toBe((int) round($slip['hours'] * 5000))->and($slip['hours'])->toBeGreaterThan(90)->and($slip['uif_cents'])->toBe(0);
});

it('never pays less than nothing: PAYE can’t be the whole salary, and an old setting is taken only as far as there is pay (Sprint 112, T-09)', function () {
    $url = $this->app('/glow-salon/shifts/payslips');
    $this->actingAs($this->owner)->put($url.'/'.$this->lindiwe, ['kind' => 'monthly', 'amount' => '100', 'paye' => '100', 'uif' => true])->assertSessionHasErrors('paye');
    ($this->in)(fn () => app(Payslips::class)->save($this->lindiwe, ['kind' => 'monthly', 'amount_cents' => 10000, 'paye_cents' => 10000, 'uif' => true, 'started_on' => null], 'x'));
    $slip = ($this->in)(fn () => app(Payslips::class)->month(CarbonImmutable::parse('2027-05-01', 'Africa/Johannesburg'))[0]);
    expect($slip['net_cents'])->toBe(0)->and($slip['paye_cents'])->toBe(9900)->and($slip['paye_capped'])->toBeTrue()->and($slip['hours'])->toBeGreaterThan(0);
});
