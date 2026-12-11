<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Crm\Contracts\ContactBook;
use Wurk\Crm\Contracts\CustomerIdentity;
use Wurk\Messaging\Mail\CustomerMessageMail;
use Wurk\Payments\Support\ReturnWindow;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\OwnerDigestRefused;
use Wurk\Platform\Support\ReportPeriod;
use Wurk\Referrals\Models\ReferralProgramme;
use Wurk\Referrals\Support\Attribution;
use Wurk\Referrals\Support\Commissions;
use Wurk\Sales\Digest\SalesDigest;
use Wurk\Sales\Models\Sale;
use Wurk\Sales\Reports\CounterSalesSection;
use Wurk\Sales\Support\Sales;
use Wurk\Shop\Models\Product;
use Wurk\Shop\Models\Variant;
use Wurk\Shop\Support\BranchStock;
use Wurk\Tenancy\Contracts\BranchDirectory;
use Wurk\Tenancy\Contracts\TenantContext;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

beforeEach(function () {
    Mail::fake();
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $this->ctx = app(TenantContext::class);
    $this->in = fn (callable $fn) => $this->ctx->run($this->glow, $fn);
    $p = app(PackageCatalog::class)->create([
        'key' => 'growth', 'name' => 'Growth', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 59900, 'yearly_price_cents' => 599000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 5,
        'multi_branch' => true, 'max_branches' => 3, 'custom_domain' => false, 'monthly_credits' => 0, 'referral_max_levels' => 7,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'crm', 'referrals', 'chatbot', 'loyalty', 'reviews', 'money', 'shifts', 'customer-portal', 'reports'],
    ], null);
    app(Catalog::class)->subscribe($this->glow->id, $p->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $this->people = [];
    foreach (['owner' => 'owner', 'till' => 'staff', 'manager' => 'branch-manager', 'other' => 'branch-manager'] as $i => $key) {
        $this->people[$i] = $this->person(['phone' => '+2783100000'.array_search($i, ['owner', 'till', 'manager', 'other'], true), 'email' => $i.'@glow.co.za']);
        $this->member($this->people[$i], $this->glow);
    }
    [$this->main, $this->rosebank] = ($this->in)(function () {
        $branches = app(BranchDirectory::class);
        $main = $branches->main();
        $rosebank = $branches->add('Rosebank', null, null);
        $team = app(Team::class);
        foreach (['owner' => 'owner', 'till' => 'staff', 'manager' => 'branch-manager', 'other' => 'branch-manager'] as $key => $role) {
            $m = $team->add($this->people[$key]->id, ucfirst($key), $role);
            if ($key === 'manager') {
                $team->setBranches($m, [$main]);
            } elseif ($key === 'other') {
                $team->setBranches($m, [$rosebank]);
            }
        }
        ReferralProgramme::query()->create(['enabled' => true, 'self_bp' => 0, 'level_bp' => [1000], 'attribution' => 'first', 'link_days' => 30]);
        $thandi = app(ContactBook::class)->remember('Thandi', '082 000 0001', null, 'test', 'seed', null, 'Seed');

        return [$main, $rosebank, 'thandi' => app(Attribution::class)->member($thandi)];
    }) + [];
    $this->thandi = ($this->in)(fn () => app(Attribution::class)->member(app(ContactBook::class)->find('082 000 0001')['id']));
    $this->url = $this->app('/glow-salon/sales');
    $this->sale = ['name' => 'Sipho', 'phone' => '082 555 0101', 'email' => 'sipho@example.com', 'amount' => '450', 'method' => 'cash', 'branch_id' => null];
    // Sipho was referred by Thandi (as through her link).
    ($this->in)(function () {
        $sipho = app(ContactBook::class)->remember('Sipho', '082 555 0101', 'sipho@example.com', 'test', 'seed2', null, 'Seed');
        app(Attribution::class)->attach($sipho, $this->thandi->code);
    });
});

it('records a sale at the till: the customer, a receipt by email, and their referrer’s reward', function () {
    $this->actingAs($this->people['till'])->getJson("{$this->url}/find?phone=0825550101")->assertOk()->assertJsonPath('customer.name', 'Sipho');
    $this->actingAs($this->people['till'])->post($this->url, [...$this->sale, 'branch_id' => $this->main])->assertSessionHas('status', 'Sale recorded.');
    ($this->in)(function () {
        $sale = Sale::query()->sole();
        expect($sale->status)->toBe('recorded')->and($sale->amount_cents)->toBe(45000)->and($sale->recorded_by_name)->not->toBe('')
            ->and(app(Commissions::class)->balance($this->thandi->id)['pending'])->toBe(4500); // 10% of R450
    });
    Mail::assertSent(CustomerMessageMail::class, fn ($m) => $m->hasTo('sipho@example.com') && $m->subjectLine === 'Your receipt — Glow Salon' && str_contains($m->body, 'R450.00'));
});

it('holds sales over the threshold for approval — rewards only once approved; declined earns nothing', function () {
    $this->actingAs($this->people['owner'])->put($this->app('/glow-salon/settings/sales'), ['amount' => '1000'])->assertSessionHas('status', 'Sales over R1 000.00 now need approval.');
    $this->actingAs($this->people['till'])->post($this->url, [...$this->sale, 'amount' => '1500', 'branch_id' => $this->main])
        ->assertSessionHas('status', 'Sale saved — it needs a manager’s approval (over R1 000.00).');
    $this->actingAs($this->people['till'])->post($this->url, [...$this->sale, 'amount' => '2000', 'branch_id' => $this->main]);
    [$first, $second] = ($this->in)(fn () => Sale::query()->orderBy('amount_cents')->get()->all());
    expect($first->status)->toBe('pending')->and(($this->in)(fn () => app(Commissions::class)->balance($this->thandi->id)['pending']))->toBe(0);

    expect($this->actingAs($this->people['till'])->post("{$this->url}/{$first->id}/approve")->status())->toBeIn([403, 404]); // the till can't approve (hidden, like other permissions)
    $this->actingAs($this->people['other'])->post("{$this->url}/{$first->id}/approve")->assertNotFound();               // another branch's manager
    $this->actingAs($this->people['manager'])->post("{$this->url}/{$first->id}/approve")->assertSessionHas('status', 'Sale approved.');
    $this->actingAs($this->people['manager'])->post("{$this->url}/{$second->id}/decline")->assertSessionHas('status', 'Sale declined.');
    expect(($this->in)(fn () => app(Commissions::class)->balance($this->thandi->id)['pending']))->toBe(15000); // only the approved R1,500
    $this->actingAs($this->people['manager'])->post("{$this->url}/{$first->id}/approve")->assertSessionHasErrors(['sale' => 'This sale has already been decided.']);
});

it('refunds within the return window only, never more than was paid', function () {
    $this->actingAs($this->people['owner'])->post($this->url, [...$this->sale, 'branch_id' => $this->main]);
    $sale = ($this->in)(fn () => Sale::query()->sole());
    $this->actingAs($this->people['owner'])->post("{$this->url}/{$sale->id}/refund", ['amount' => '500'])->assertSessionHas('status', 'Refund recorded.');
    expect(($this->in)(fn () => $sale->refresh()->refunded_cents))->toBe(45000) // capped at R450
        ->and(($this->in)(fn () => app(Commissions::class)->balance($this->thandi->id)['pending']))->toBe(0);
    $this->actingAs($this->people['owner'])->post($this->url, [...$this->sale, 'branch_id' => $this->main]);
    $late = ($this->in)(fn () => Sale::query()->where('refunded_cents', 0)->sole());
    ($this->in)(fn () => app(ReturnWindow::class)->set(1)); // a 1-day window: travelling past the 14-day trial would (rightly) send the owner to billing
    $this->travel(2)->days();
    $this->actingAs($this->people['owner'])->post("{$this->url}/{$late->id}/refund", ['amount' => '10'])->assertSessionHasErrors('sale');
    expect(($this->in)(fn () => $late->refresh()->refunded_cents))->toBe(0);
});

it('shows the till today’s sales and tells it what it may do', function () {
    $this->actingAs($this->people['till'])->post($this->url, [...$this->sale, 'branch_id' => $this->main]);
    $this->actingAs($this->people['till'])->get($this->url)->assertInertia(fn ($p) => $p->component('Sales::Record')
        ->where('sales.0.customer', 'Sipho')->where('sales.0.amount_cents', 45000)->where('canApprove', false)->where('canManage', false));
    $this->actingAs($this->people['owner'])->get($this->url)->assertInertia(fn ($p) => $p->where('canApprove', true)->where('canManage', true));
});

it('records a sale for a customer proven by their portal code — no phone needed — and refuses altered, foreign or expired codes', function () {
    $sipho = ($this->in)(fn () => app(ContactBook::class)->find('082 555 0101')['id']);
    $code = ($this->in)(fn () => app(CustomerIdentity::class)->tokenFor($sipho));
    expect($code)->toStartWith('WURK-ID:');

    $this->actingAs($this->people['till'])->postJson("{$this->url}/identify", ['code' => $code])->assertOk()->assertJsonPath('customer.name', 'Sipho');
    $this->actingAs($this->people['till'])->post($this->url, ['customer_code' => $code, 'amount' => '450', 'method' => 'card', 'branch_id' => $this->main])
        ->assertSessionHas('status', 'Sale recorded.');
    ($this->in)(function () use ($sipho) {
        expect(Sale::query()->sole()->contact_id)->toBe($sipho)
            ->and(app(ContactBook::class)->contactFor('sale', Sale::query()->sole()->id))->toBe($sipho)
            ->and(app(Commissions::class)->balance($this->thandi->id)['pending'])->toBe(4500); // Sipho's referrer earns
    });
    Mail::assertSent(CustomerMessageMail::class, fn ($m) => $m->hasTo('sipho@example.com'));

    $altered = substr($code, 0, -1).(str_ends_with($code, '0') ? '1' : '0');
    $this->actingAs($this->people['till'])->postJson("{$this->url}/identify", ['code' => $altered])->assertStatus(422);
    $this->actingAs($this->people['till'])->post($this->url, ['customer_code' => $altered, 'amount' => '10', 'method' => 'cash', 'branch_id' => $this->main])
        ->assertSessionHasErrors(['customer_code' => 'That code isn’t valid or has expired — ask the customer to refresh it in their account.']);
    $kasi = $this->createTenant('kasi-threads');
    $foreign = $this->ctx->run($kasi, fn () => app(CustomerIdentity::class)->tokenFor($sipho));
    $this->actingAs($this->people['till'])->postJson("{$this->url}/identify", ['code' => $foreign])->assertStatus(422);
    $this->travel(6)->minutes();
    $this->actingAs($this->people['till'])->postJson("{$this->url}/identify", ['code' => $code])->assertStatus(422);
    expect(($this->in)(fn () => Sale::query()->count()))->toBe(1); // nothing else saved
});

it('puts sales waiting for approval in the owner’s evening summary, answerable from WhatsApp (21.6)', function () {
    $this->actingAs($this->people['owner'])->put($this->app('/glow-salon/settings/sales'), ['amount' => '1000']);
    $this->actingAs($this->people['till'])->post($this->url, [...$this->sale, 'amount' => '1500', 'branch_id' => $this->main]);
    $this->actingAs($this->people['till'])->post($this->url, [...$this->sale, 'amount' => '2000', 'branch_id' => $this->main]);
    ($this->in)(function () {
        $digest = app(SalesDigest::class);
        $requests = $digest->requests();
        expect(array_column($requests, 'label'))->toHaveCount(2)->and($requests[0]['label'])->toStartWith('Approve ')->toContain('R1 500.00');
        expect($digest->decide($requests[0]['id'], true, $this->people['owner']->id, 'Thandi'))->toBe('The R1 500.00 sale is approved.')
            ->and($digest->decide($requests[1]['id'], false, $this->people['owner']->id, 'Thandi'))->toBe('The R2 000.00 sale is declined.')
            ->and(fn () => $digest->decide($requests[0]['id'], false, $this->people['owner']->id, 'Thandi'))->toThrow(OwnerDigestRefused::class, 'already been decided')
            ->and($digest->figures(CarbonImmutable::now()->startOfDay())['received_cents'])->toBe(150000);
    });
});

it('takes what was sold at the counter off the branch’s stock, refuses more than is left, and puts it back when declined (Sprint 109)', function () {
    [$variant] = ($this->in)(function () {
        $p = Product::query()->create(['name' => 'T-shirt', 'slug' => 't-shirt', 'status' => 'published', 'options' => ['Size']]);
        $v = Variant::query()->create(['product_id' => $p->id, 'position' => 0, 'label' => 'M', 'values' => ['Size' => 'M'], 'price_cents' => 29900, 'stock' => null]);
        app(BranchStock::class)->set($v, [$this->main => 3]);

        return [$v->fresh()];
    });
    $this->actingAs($this->people['owner'])->get($this->url)->assertInertia(fn ($p) => $p->where('products.0.name', 'T-shirt — M')->where('products.0.stock', 3));

    $this->actingAs($this->people['till'])->post($this->url, [...$this->sale, 'amount' => '598', 'branch_id' => $this->main, 'items' => [['id' => $variant->id, 'quantity' => 2]]])
        ->assertSessionHas('status', 'Sale recorded.');
    $this->actingAs($this->people['till'])->post($this->url, [...$this->sale, 'amount' => '598', 'branch_id' => $this->main, 'items' => [['id' => $variant->id, 'quantity' => 2]]])
        ->assertSessionHasErrors(['items' => 'Only 1 of “T-shirt — M” left in stock.']);
    ($this->in)(function () use ($variant) {
        expect(app(BranchStock::class)->at($variant->fresh(), $this->main))->toBe(1)
            ->and(Sale::query()->sole()->items)->toBe([['id' => $variant->id, 'name' => 'T-shirt — M', 'quantity' => 2, 'price_cents' => 29900]]);
        Sale::query()->update(['status' => 'pending']); // over the approval limit
        app(Sales::class)->decline(Sale::query()->sole(), $this->people['owner']->id, 'Owner');
        expect(app(BranchStock::class)->at($variant->fresh(), $this->main))->toBe(3);
    });
});

it('shows in-store sales in Reports, by how they were paid (Sprint 112, P-16)', function () {
    $this->actingAs($this->people['owner'])->post($this->url, [...$this->sale, 'branch_id' => $this->main])->assertSessionHas('status', 'Sale recorded.');
    $section = ($this->in)(fn () => app(CounterSalesSection::class)->build(ReportPeriod::named('month', 'Africa/Johannesburg')));
    expect($section['title'])->toBe('In-store sales')->and($section['metrics'][0]['value'])->toBe(45000)
        ->and($section['extra']['data'][0])->toBe(['Cash', '1', 'R450.00']);
});
