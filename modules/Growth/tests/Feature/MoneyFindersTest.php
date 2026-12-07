<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Bookings\Growth\BookingsFinders;
use Wurk\Bookings\Models\Booking;
use Wurk\Bookings\Models\BookingHours;
use Wurk\Bookings\Models\BookingService;
use Wurk\Crm\Contracts\Audiences;
use Wurk\Crm\Growth\WinBackFinder;
use Wurk\Growth\Assistant\MoneyFindersTool;
use Wurk\Growth\Support\DailyBrief;
use Wurk\Money\Models\Invoice;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\AudienceSegments;
use Wurk\Platform\Contracts\MoneyFinders;
use Wurk\Tenancy\Contracts\TenantContext;

/*
 * Sprint 87: money waiting to be found. Free time tomorrow, regulars due back (also a campaign audience), no-shows on
 * services without deposits, unanswered quotes, overdue invoices and customers not seen in 60 days — each with a careful
 * estimate and one tap. Today shows the most valuable; the brief's "one thing to do" goes after the best one Ask WURK can.
 */

uses(InteractsWithIdentity::class, InteractsWithShards::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-05-05 10:00', 'Africa/Johannesburg')); // a Wednesday
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $pkg = app(PackageCatalog::class)->create([
        'key' => 'growth', 'name' => 'Growth', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 59900, 'yearly_price_cents' => 599000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 5,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 0, 'referral_max_levels' => 7,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'bookings', 'crm', 'marketing', 'money', 'reports'],
    ], null);
    app(Catalog::class)->subscribe($this->glow->id, $pkg->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $this->in = fn (callable $f) => app(TenantContext::class)->run($this->glow, $f);
    $this->owner = $this->person(['phone' => '+27831000000', 'email' => 'owner@glow.co.za']);
    $this->stylist = $this->person(['phone' => '+27831000002', 'email' => 'lindiwe@glow.co.za']);
    $this->member($this->owner, $this->glow);
    $this->member($this->stylist, $this->glow);
    ($this->in)(function () {
        app(Team::class)->add($this->owner->id, 'Zodwa', 'owner');
        $lindiwe = (string) app(Team::class)->add($this->stylist->id, 'Lindiwe', 'staff')->id;
        $braids = BookingService::query()->create(['name' => 'Knotless braids', 'duration_minutes' => 60, 'price_cents' => 45000]);
        BookingHours::query()->create(['member_id' => $lindiwe, 'weekday' => 3, 'starts' => '09:00', 'ends' => '17:00']); // Thursdays: 8 hours
        $book = fn (string $at, string $name, string $phone, string $status = 'completed') => Booking::query()->create(['service_id' => $braids->id, 'member_id' => $lindiwe,
            'starts_at' => CarbonImmutable::parse($at, 'Africa/Johannesburg')->utc(), 'ends_at' => CarbonImmutable::parse($at, 'Africa/Johannesburg')->addHour()->utc(),
            'status' => $status, 'customer_name' => $name, 'customer_phone' => $phone]);
        $book('2027-05-06 10:00', 'Tomorrow', '+27825550100', 'confirmed'); // one hour of tomorrow is booked: seven are free
        foreach (['+27825550101' => 'Thandi Mokoena', '+27825550102' => 'Sipho Dlamini'] as $phone => $name) {
            foreach (['2027-02-01', '2027-03-01', '2027-03-29'] as $day) { // every four weeks — due again by 26 April
                $book("{$day} 11:00", $name, $phone);
            }
        }
        foreach (['2027-03-01', '2027-04-02', '2027-05-03'] as $day) {
            $book("{$day} 11:00", 'Naledi', '+27825550103'); // monthly, back on 3 May: not due yet
        }
        $book('2027-04-20 14:00', 'Ayanda', '+27825550104', 'no_show');
        $book('2027-04-28 14:00', 'Lerato', '+27825550105', 'no_show');
        Invoice::query()->create(['number' => 1, 'customer_name' => 'Bongani', 'customer_phone' => '+27825550106', 'lines' => [['description' => 'Wedding package', 'quantity' => 1, 'unit_cents' => 650000]],
            'vat_bp' => 0, 'subtotal_cents' => 650000, 'vat_cents' => 0, 'total_cents' => 650000, 'issued_on' => '2027-04-30', 'due_on' => '2027-05-20', 'status' => 'quote', 'quote' => true,
            'sent_at' => now()->subDays(5)]);
    });
    $this->actingAs($this->owner);
});

it('finds free time tomorrow, regulars due back, no-shows without deposits and an unanswered quote — most valuable first', function () {
    $found = ($this->in)(fn () => app(MoneyFinders::class)->all());
    expect(array_map(fn ($f) => [$f['key'], $f['title'], $f['cents']], $found))->toBe([
        ['quotes', 'A quote for R6 500.00 is waiting for an answer', 650000],
        ['no_shows', 'R900.00 lost to no-shows this month', 90000],
        ['gaps', 'About 7 free hours tomorrow', 78750], // 7 h × R450 an hour × a quarter
        ['due_back', '2 regular customers are due back', 27000], // 2 × R450 × a third
    ]);
    expect($found[2]['ask'])->toStartWith('Tomorrow has about 7 free hours.')->and($found[1]['url'])->toEndWith('/bookings/settings')->and($found[1]['ask'])->toBeNull();
});

it('offers the regulars who are due back as a campaign audience', function () {
    ($this->in)(function () {
        expect(app(AudienceSegments::class)->available())->toHaveKey('due_back', 'Due back for their usual visit');
        $due = collect(app(BookingsFinders::class)->due())->pluck('phone')->all();
        expect($due)->toEqualCanonicalizing(['+27825550101', '+27825550102'])
            ->and(app(AudienceSegments::class)->contacts('due_back'))->toHaveCount(2);
    });
});

it('values customers not seen in 60 days at one in ten coming back', function () {
    $fake = Mockery::mock(Audiences::class);
    $fake->shouldReceive('audience')->with('inactive')->andReturn(array_fill(0, 12, ['id' => 'x', 'name' => 'A', 'email' => null, 'phone' => '+27820000000']));
    app()->instance(Audiences::class, $fake);
    ($this->in)(function () {
        DB::connection(app(TenantContext::class)->connectionName())->table('contact_purchases')->insert(['tenant_id' => $this->glow->id, 'source_type' => 'booking', 'source_id' => 'b1',
            'paid_cents' => 40000, 'created_at' => now()->subMonths(3)]);
        expect(app(WinBackFinder::class)->find())->toMatchArray(['title' => '12 customers you haven’t seen in 60 days', 'cents' => 48000, 'label' => 'Win them back']); // 12 × R400 × 1 in 10
    });
});

it('shows the money waiting on the owner’s Today, and the brief goes after the best one Ask WURK can do', function () {
    ($this->in)(function () {
        $section = app(DailyBrief::class)->findersSection($this->owner->id);
        expect($section['title'])->toBe('Money waiting for you — about R8 457.50')
            ->and($section['items'][0]['actions'][0])->toMatchArray(['label' => 'Follow up', 'link' => true])
            ->and($section['items'][2]['actions'][0]['label'])->toBe('Fill tomorrow')->and($section['items'][2]['badge'])->toBe('R787.50');

        $next = app(DailyBrief::class)->nextStep(5, CarbonImmutable::now(), app(DailyBrief::class)->bestFinding());
        expect($next['label'])->toBe('Fill tomorrow')->and($next['why'])->toStartWith('About 7 free hours tomorrow.');

        expect(app(MoneyFindersTool::class)->read([]))->toContain('- A quote for R6 500.00 is waiting for an answer (about R6 500.00).')
            ->toContain('the owner can say: "Draft an SMS to customers who are due back for their usual visit, with my booking link."');
    });
    $this->actingAs($this->stylist);
    ($this->in)(fn () => expect(app(DailyBrief::class)->findersSection($this->stylist->id))->toBeNull());
});

it('finds nothing when there’s nothing to find', function () {
    ($this->in)(function () {
        Booking::query()->delete();
        Invoice::query()->delete();
        BookingHours::query()->delete();
        expect(app(MoneyFinders::class)->all())->toBe([])
            ->and(app(DailyBrief::class)->findersSection($this->owner->id))->toBeNull()
            ->and(app(MoneyFindersTool::class)->read([]))->toStartWith('Nothing stands out right now');
    });
});
