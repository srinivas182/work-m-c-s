<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Money\Models\CashUp;
use Wurk\Money\Models\Expense;
use Wurk\Money\Models\Invoice;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Tenancy\Contracts\TenantContext;

/* Sprint 128.3 — next steps: "Get started with …" on a module's own pages, and "First one done — next: …" after a first. */

uses(InteractsWithIdentity::class, InteractsWithShards::class);

beforeEach(function () {
    Cache::flush();
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $this->owner = $this->person();
    $this->partner = $this->person(['email' => 'lindi@glow.co.za', 'phone' => '+27820000077']);
    $this->staff = $this->person(['email' => 'zinhle@glow.co.za', 'phone' => '+27820000078']);
    foreach ([$this->owner, $this->partner, $this->staff] as $p) {
        $this->member($p, $this->glow);
    }
    $pkg = app(PackageCatalog::class)->create([
        'key' => 'salon', 'name' => 'Salon', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 29900, 'yearly_price_cents' => 299000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 5,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 0, 'referral_max_levels' => 7,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['money', 'crm'],
    ], null);
    app(Catalog::class)->subscribe($this->glow->id, $pkg->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $this->in = fn (callable $f) => app(TenantContext::class)->run($this->glow, $f);
    ($this->in)(function () {
        app(Team::class)->add($this->owner->id, 'Zodwa', 'owner');
        app(Team::class)->add($this->partner->id, 'Lindi', 'owner');
        app(Team::class)->add($this->staff->id, 'Zinhle', 'staff');
    });
    $this->base = $this->app('/glow-salon');
});

it('shows "Get started with money" on its pages until each step is done, ticking them off from what really happened', function () {
    $this->actingAs($this->owner)->get($this->base.'/money/expenses')->assertInertia(fn (Assert $p) => $p
        ->where('getStarted.module', 'money')->where('getStarted.title', 'Get started with money')->where('getStarted.done', 0)->has('getStarted.steps', 3)
        ->where('getStarted.steps.0.url', fn ($u) => str_ends_with((string) $u, '/glow-salon/money/owed')));
    ($this->in)(fn () => Expense::query()->create(['spent_on' => now()->toDateString(), 'amount_cents' => 35000, 'category' => 'rent']));
    $this->actingAs($this->owner)->get($this->base.'/money/owed')->assertInertia(fn (Assert $p) => $p
        ->where('getStarted.done', 1)->where('getStarted.steps.1.done', true)->where('getStarted.steps.0.done', false));

    // Other pages don't carry it, and staff who can't do the work never see it.
    $this->actingAs($this->owner)->get($this->base)->assertInertia(fn (Assert $p) => $p->where('getStarted', null));
    $this->actingAs($this->staff)->get($this->base.'/today')->assertInertia(fn (Assert $p) => $p->where('getStarted', null));
});

it('lets each person put a checklist away, for them only', function () {
    $this->actingAs($this->owner)->post($this->base.'/ux/started/dismiss', ['module' => 'money'])->assertRedirect();
    $this->actingAs($this->owner)->get($this->base.'/money/expenses')->assertInertia(fn (Assert $p) => $p->where('getStarted', null));
    $this->actingAs($this->partner)->get($this->base.'/money/expenses')->assertInertia(fn (Assert $p) => $p->where('getStarted.module', 'money'));
    $this->actingAs($this->owner)->post($this->base.'/ux/started/dismiss', ['module' => 'made-up'])->assertStatus(422);
});

it('says "First one done — next: …" the first time a business does a key task, and not after', function () {
    $today = now('Africa/Johannesburg')->toDateString();
    $this->actingAs($this->owner)->post($this->base.'/money/expenses', ['amount' => 350, 'category' => 'rent', 'spent_on' => $today])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->get($this->base.'/money/expenses')->assertInertia(fn (Assert $p) => $p
        ->where('ux.task.first', true)->where('ux.task.next.label', 'See this month’s profit')->where('ux.task.next.href', '/glow-salon/money/expenses'));
    $this->actingAs($this->partner)->post($this->base.'/money/expenses', ['amount' => 80, 'category' => 'stock', 'spent_on' => $today]);
    $this->actingAs($this->partner)->get($this->base.'/money/expenses')->assertInertia(fn (Assert $p) => $p->where('ux.task.first', false)->where('ux.task.next', null));
});

it('is done when every step is', function () {
    ($this->in)(function () {
        Expense::query()->create(['spent_on' => now()->toDateString(), 'amount_cents' => 100, 'category' => 'rent']);
        Invoice::query()->create(['number' => 1, 'customer_name' => 'Bongani', 'lines' => [['description' => 'Hair', 'quantity' => 1, 'unit_cents' => 1000]],
            'vat_bp' => 0, 'subtotal_cents' => 1000, 'vat_cents' => 0, 'total_cents' => 1000, 'issued_on' => now()->toDateString(), 'due_on' => now()->toDateString(), 'status' => 'sent']);
        CashUp::query()->create(['day' => now()->toDateString(), 'expected' => ['cash' => 0, 'card_machine' => 0, 'qr' => 0], 'counted' => ['cash' => 0, 'card_machine' => 0, 'qr' => 0],
            'difference_cents' => 0, 'status' => 'closed', 'counted_by' => 'x', 'counted_by_name' => 'Zodwa']);
    });
    $this->actingAs($this->owner)->get($this->base.'/money/expenses')->assertInertia(fn (Assert $p) => $p->where('getStarted', null));
});
