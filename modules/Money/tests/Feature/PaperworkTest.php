<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Money\Models\Expense;
use Wurk\Money\Support\MoneyBook;
use Wurk\Money\Support\Paperwork;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Tenancy\Contracts\TenantContext;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 37: tax and deadlines — SARS, CIPC, B-BBEE and POPIA dates with reminders, and VAT and half-year figures. */

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-05-03 09:00', 'Africa/Johannesburg')); // a Monday
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $this->in = fn (callable $f) => app(TenantContext::class)->run($this->glow, $f);
    $this->owner = $this->person();
    $this->member($this->owner, $this->glow);
    ($this->in)(fn () => app(Team::class)->add($this->owner->id, 'Zodwa', 'owner'));
    $this->url = $this->app('/glow-salon/money/paperwork');
});

it('lists the deadlines that apply, with business days, and keeps them done', function () {
    $this->actingAs($this->owner)->put($this->url, ['vat_registered' => true, 'vat_cycle' => 'even', 'employees' => true, 'turnover_tax' => false, 'company' => true,
        'registered_on' => '2019-06-10', 'bbbee_signed_on' => '2026-08-01', 'popia_registered' => false])->assertSessionHas('status');
    $d = collect(($this->in)(fn () => app(Paperwork::class)->deadlines()));
    expect($d->firstWhere('key', 'emp201')['due_on'])->toBe('2027-05-07')
        ->and($d->where('key', 'emp201')->pluck('due_on')->all())->toContain('2027-11-05') // 7 Nov 2027 is a Sunday → Friday the 5th
        ->and($d->firstWhere('key', 'vat201')['due_on'])->toBe('2027-05-31') // the March–April period
        ->and($d->firstWhere('key', 'irp6_1')['due_on'])->toBe('2027-08-31')
        ->and($d->firstWhere('key', 'cipc')['due_on'])->toBe('2027-07-22') // 30 business days after 10 June
        ->and($d->firstWhere('key', 'bbbee')['due_on'])->toBe('2027-08-01')
        ->and($d->firstWhere('key', 'popia'))->not->toBeNull();

    $this->actingAs($this->owner)->post($this->url.'/done', ['key' => 'popia', 'due_on' => $d->firstWhere('key', 'popia')['due_on']]);
    expect(collect(($this->in)(fn () => app(Paperwork::class)->deadlines()))->firstWhere('key', 'popia'))->toBeNull(); // registered now
});

it('reminds a week before and the day before, once each', function () {
    ($this->in)(fn () => app(Paperwork::class)->saveProfile(['employees' => 1, 'popia_registered' => 1]));
    $sent = [];
    $push = Mockery::mock(PushNotifications::class);
    $push->shouldReceive('notify')->andReturnUsing(function (...$a) use (&$sent) {
        $sent[] = $a[1];
    });
    app()->instance(PushNotifications::class, $push);
    $this->travelTo(CarbonImmutable::parse('2027-05-31 08:00', 'Africa/Johannesburg')); // 7 days before 7 June
    $this->artisan('money:deadlines')->assertSuccessful();
    $this->artisan('money:deadlines')->assertSuccessful();
    expect($sent)->toHaveCount(1)->and($sent[0])->toContain('EMP201');
});

it('works out VAT from takings and slips, and the half-year profit, and exports them', function () {
    ($this->in)(function () {
        app(Paperwork::class)->saveProfile(['vat_registered' => 1, 'vat_cycle' => 'even', 'popia_registered' => 1]);
        Expense::query()->create(['spent_on' => '2027-03-10', 'amount_cents' => 11500, 'vat_cents' => 1500, 'category' => 'stock']);
        Expense::query()->create(['spent_on' => '2027-04-02', 'amount_cents' => 5000, 'category' => 'other']);
    });
    $s = ($this->in)(fn () => app(Paperwork::class)->summary(CarbonImmutable::parse('2027-03-01', 'Africa/Johannesburg'), CarbonImmutable::parse('2027-05-01', 'Africa/Johannesburg')));
    expect($s)->spent->toBe(16500)->input_vat->toBe(1500)->slips_without_vat->toBe(1)->to->toBe('2027-04-30');

    $this->actingAs($this->owner)->get($this->url)->assertInertia(fn (Assert $p) => $p->component('Money::Paperwork')->where('vat.from', '2027-03-01')->where('vat.input_vat', 1500)
        ->where('half.from', '2027-03-01'));
    $csv = $this->actingAs($this->owner)->get($this->url.'/export?from=2027-03-01&to=2027-04-30')->streamedContent();
    expect($csv)->toContain('"VAT on slips",15.00')->toContain('2027-03-10');
});

it('reads the VAT a slip shows, never more than a VAT invoice can carry', function () {
    $book = fn () => app(MoneyBook::class);
    $e = ($this->in)(fn () => $book()->addExpense(['amount' => '115', 'vat' => '99', 'category' => 'stock', 'spent_on' => '2027-05-01'], null));
    expect(($this->in)(fn () => Expense::query()->findOrFail($e->id)->vat_cents))->toBe(1501);
});
