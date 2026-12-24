<?php

declare(strict_types=1);

use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Agents\Models\Agent;
use Wurk\Bookings\Models\Booking;
use Wurk\Bookings\Models\BookingService;
use Wurk\Crm\Contracts\ContactBook;
use Wurk\Crm\Contracts\LeadBook;
use Wurk\Money\Models\Invoice;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Shop\Models\Order;
use Wurk\Shop\Models\Product;
use Wurk\Support\Models\SupportTicket;
use Wurk\Tenancy\Contracts\TenantContext;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 128.2: search across everything — one box finds bookings, orders, invoices, jobs, leads, products and the team. */

beforeEach(function () {
    $this->createShards(1);
    $this->biz = $this->createTenant('glow-salon', name: 'Glow Salon');
    $this->owner = $this->person(['email' => 'owner@glow.co.za', 'phone' => '+27821110000']);
    $this->staff = $this->person(['email' => 'zinhle@glow.co.za', 'phone' => '+27821110001']);
    foreach ([$this->owner, $this->staff] as $p) {
        $this->member($p, $this->biz);
    }
    $pkg = app(PackageCatalog::class)->create([
        'key' => 'all', 'name' => 'All', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 26000, 'yearly_price_cents' => 260000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 5,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 0, 'referral_max_levels' => 1,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'crm', 'money', 'jobs', 'shop', 'bookings'],
    ], null);
    app(Catalog::class)->subscribe($this->biz->id, $pkg->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    app(TenantContext::class)->run($this->biz, function () {
        app(Team::class)->add($this->owner->id, 'Thandi Mokoena', 'owner');
        app(Team::class)->add($this->staff->id, 'Zinhle Dube', 'staff');
        Invoice::query()->create(['number' => 12, 'customer_name' => 'Bongani Khumalo', 'lines' => [['description' => 'Wedding', 'quantity' => 1, 'unit_cents' => 150000]],
            'vat_bp' => 0, 'subtotal_cents' => 150000, 'vat_cents' => 0, 'total_cents' => 150000, 'issued_on' => now()->toDateString(), 'due_on' => now()->addWeek()->toDateString(), 'status' => 'sent']);
        Order::query()->create(['number' => 1001, 'status' => 'awaiting_payment', 'payment_method' => 'offline', 'fulfilment' => 'collection', 'customer_name' => 'Lerato Bongani',
            'customer_phone' => '0825550102', 'subtotal_cents' => 25000, 'total_cents' => 25000]);
        Product::query()->create(['name' => 'Bonnet silk wrap', 'slug' => 'bonnet-silk-wrap', 'status' => 'published', 'position' => 1]);
        $service = BookingService::query()->create(['name' => 'Braids', 'duration_minutes' => 60]);
        $at = now()->addDay()->setTime(10, 0);
        Booking::query()->create(['service_id' => $service->id, 'member_id' => (string) Str::ulid(), 'starts_at' => $at, 'ends_at' => $at->copy()->addHour(),
            'status' => 'confirmed', 'customer_name' => 'Bongi Nkosi', 'customer_phone' => '+27825550199']);
        $contact = app(ContactBook::class)->remember('Sipho', '082 555 0101', null, 'booking', 'b1', null, 'Braids');
        app(LeadBook::class)->open($contact, 'Bonolo wedding party', 'chat');
    });
    $this->search = fn ($who, string $q) => collect($this->actingAs($who)->getJson($this->app('/glow-salon/_search?q='.urlencode($q)))->assertOk()->json('results'))
        ->mapWithKeys(fn ($g) => [$g['group'] => collect($g['items'])->pluck('title')->all()])->all();
});

it('finds bookings, orders, invoices, leads and products by name, and records by number', function () {
    $found = ($this->search)($this->owner, 'bon');
    expect($found['Invoices'] ?? null)->toBe(['INV-0012 · Bongani Khumalo'])
        ->and($found['Orders'] ?? null)->toBe(['#1001 · Lerato Bongani'])
        ->and($found['Bookings'] ?? null)->toBe(['Bongi Nkosi'])
        ->and($found['Leads'] ?? null)->toBe(['Bonolo wedding party'])
        ->and($found['Products'] ?? null)->toBe(['Bonnet silk wrap']);

    expect(($this->search)($this->owner, 'INV-0012')['Invoices'] ?? null)->toBe(['INV-0012 · Bongani Khumalo'])
        ->and(($this->search)($this->owner, '#1001')['Orders'] ?? null)->toBe(['#1001 · Lerato Bongani'])
        ->and(($this->search)($this->owner, 'zinhle')['Team'] ?? null)->toBe(['Zinhle Dube']);

    // Each result opens the right place.
    $items = collect($this->actingAs($this->owner)->getJson($this->app('/glow-salon/_search?q=bon'))->json('results'))->keyBy('group');
    expect($items['Orders']['items'][0]['href'])->toStartWith('/glow-salon/shop/orders/')
        ->and($items['Invoices']['items'][0]['href'])->toStartWith('/glow-salon/money/owed#invoice-')
        ->and($items['Bookings']['items'][0]['href'])->toBe('/glow-salon/bookings?date='.now()->addDay()->setTimezone('Africa/Johannesburg')->format('Y-m-d'))
        ->and($items['Products']['items'][0]['href'])->toContain('/glow-salon/shop/products?find=');
});

it('shows staff only what their role lets them see', function () {
    $found = ($this->search)($this->staff, 'bon');
    expect($found)->not->toHaveKey('Invoices')->not->toHaveKey('Products')->not->toHaveKey('Team');
});

it('finds support tickets and agents in WURK HQ for the staff who handle them', function () {
    SupportTicket::query()->create(['number' => 2042, 'tenant_id' => $this->biz->id, 'opened_by' => $this->owner->id, 'subject' => 'Card payments not arriving', 'status' => 'open',
        'priority' => 'normal', 'target_hours' => 8, 'first_response_due_at' => now()]);
    Agent::query()->create(['identity_id' => $this->staff->id, 'code' => 'ZAN042', 'status' => 'active']);
    $hq = fn ($who, string $q) => collect($this->actingAs($who)->getJson($this->admin('/_search?q='.urlencode($q)))->assertOk()->json('results'))
        ->mapWithKeys(fn ($g) => [$g['group'] => collect($g['items'])->pluck('title')->all()])->all();

    expect($hq($this->staffWithRole('super-admin'), 'card payments')['Support tickets'] ?? null)->toBe(['#2042 · Card payments not arriving'])
        ->and($hq($this->staffWithRole('super-admin', 'boss2@wurk.co.za'), '2042')['Support tickets'] ?? null)->toBe(['#2042 · Card payments not arriving'])
        ->and($hq($this->staffWithRole('super-admin', 'boss3@wurk.co.za'), 'zan04')['Agents'] ?? null)->toBe(['Agent ZAN042']);
});
