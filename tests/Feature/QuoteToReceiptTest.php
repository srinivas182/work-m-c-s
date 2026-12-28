<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Messaging\Mail\CustomerMessageMail;
use Wurk\Money\Support\Invoices;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Models\Enquiry;
use Wurk\Website\Support\Pages;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 144: enquiry → quote in one tap (filled in, with the visitor's estimate) → invoice → paid → the customer's receipt. */

beforeEach(function () {
    Mail::fake();
    Queue::fake();
    $this->createShards(1);
    $this->biz = $this->createTenant('fix-it', name: 'Fix It Plumbing');
    $package = app(PackageCatalog::class)->create(['key' => 'grow', 'name' => 'Grow', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 69900, 'yearly_price_cents' => 699000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 0, 'multi_branch' => false, 'max_branches' => 1,
        'custom_domain' => true, 'monthly_credits' => 0, 'referral_max_levels' => 7, 'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null,
        'modules' => ['website', 'money']], null);
    app(Catalog::class)->subscribe($this->biz->id, $package->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $this->owner = $this->person();
    $this->member($this->owner, $this->biz);
    $this->in = fn (callable $fn) => app(TenantContext::class)->run($this->biz, $fn);
    ($this->in)(function () {
        app(Team::class)->add($this->owner->id, 'Owner', 'owner');
        app(Pages::class)->ensureSite();
    });
});

it('turns an enquiry into a filled-in quote, with the estimate the visitor saw', function () {
    ($this->in)(fn () => Enquiry::query()->create(['name' => 'Sipho Ndlovu', 'phone' => '0825550101', 'email' => 'sipho@example.com', 'form' => 'quote',
        'service' => 'Geyser replacement (150 L)', 'message' => 'Geyser replacement (150 L) + After hours. Estimate on your website: R6 480–R8 280.',
        'consented_at' => now(), 'ip_hash' => str_repeat('a', 64), 'created_at' => now()]));

    $this->actingAs($this->owner)->get($this->app('/fix-it/website/enquiries'))->assertInertia(function (Assert $p) {
        $url = $p->toArray()['props']['enquiries'][0]['quote_url'];
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
        expect($url)->toEndWith('#new-invoice')
            ->and($q)->toMatchArray(['new' => 'quote', 'name' => 'Sipho Ndlovu', 'phone' => '0825550101', 'email' => 'sipho@example.com', 'line' => 'Geyser replacement (150 L)', 'amount' => '6480']);
    });
});

it('sends the customer a receipt the moment an invoice is paid', function () {
    ($this->in)(function () {
        $i = app(Invoices::class)->create(['customer_name' => 'Sipho Ndlovu', 'customer_email' => 'sipho@example.com', 'lines' => [['description' => 'Geyser replacement', 'quantity' => 1, 'unit' => 6900]],
            'due_on' => now()->addDays(7)->toDateString()], null);
        app(Invoices::class)->markPaid($i, 'eft', $this->owner->id, 'Owner');
    });
    Mail::assertSent(CustomerMessageMail::class, fn (CustomerMessageMail $m) => $m->hasTo('sipho@example.com')
        && $m->subjectLine === 'Receipt for INV-0001 — Fix It Plumbing'
        && str_contains($m->body, 'Hi Sipho, thank you — Fix It Plumbing received your payment of R6 900')
        && str_contains($m->body, '/invoice/'));

    // No email: nothing to send, the payment still stands.
    Mail::fake();
    ($this->in)(function () {
        $i = app(Invoices::class)->create(['customer_name' => 'Cash Customer', 'customer_phone' => '0825550102', 'lines' => [['description' => 'Tap washer', 'quantity' => 1, 'unit' => 150]],
            'due_on' => now()->addDays(7)->toDateString()], null);
        app(Invoices::class)->markPaid($i, 'cash', $this->owner->id, 'Owner');
        expect($i->refresh()->status)->toBe('paid');
    });
    Mail::assertNotSent(CustomerMessageMail::class);
});
