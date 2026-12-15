<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Ai\Support\HouseRulesBook;
use Wurk\Bookings\Models\BookingService;
use Wurk\Bookings\Support\Booker;
use Wurk\Growth\Support\DailyBrief;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Platform\Contracts\WurkResults;
use Wurk\Shop\Models\Order;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Models\ReceptionistConversation;

/*
 * Sprint 85: the daily habit. Today opens with the brief — the day ahead in the morning, how the day went from 17:00 —
 * with one thing to do that opens Ask WURK; what WURK brought this week; and, for a new business, the first week's quick
 * wins. Pushes at 07:30, 18:00 and on Monday morning, once each. Only for the people who run the business.
 */

uses(InteractsWithIdentity::class, InteractsWithShards::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-05-05 08:00', 'Africa/Johannesburg')); // a Wednesday
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $pkg = app(PackageCatalog::class)->create([
        'key' => 'growth', 'name' => 'Growth', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 59900, 'yearly_price_cents' => 599000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 5,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 0, 'referral_max_levels' => 7,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'bookings', 'shop', 'chatbot', 'money', 'reports'],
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
        $service = BookingService::query()->create(['name' => 'Knotless braids', 'duration_minutes' => 60, 'price_cents' => 45000]);
        DB::connection(app(TenantContext::class)->connectionName())->table('booking_service_member')->insert(['service_id' => $service->id, 'member_id' => $lindiwe, 'tenant_id' => $this->glow->id]);
        $at = fn (string $t) => CarbonImmutable::parse($t, 'Africa/Johannesburg');
        app(Booker::class)->book($service, $at('2027-05-05 10:00'), ['name' => 'Thandi Mokoena'], $lindiwe, asOwner: true);
        app(Booker::class)->book($service, $at('2027-05-05 12:00'), ['name' => 'Lerato Molefe'], $lindiwe, source: 'website', asOwner: true);
        app(Booker::class)->book($service, $at('2027-05-05 14:00'), ['name' => 'Ayanda Khumalo'], $lindiwe, source: 'whatsapp', asOwner: true);
        app(Booker::class)->book($service, $at('2027-05-06 10:00'), ['name' => 'Tomorrow'], $lindiwe, asOwner: true);
        ReceptionistConversation::query()->create(['channel' => 'website', 'visitor' => str_repeat('c', 64), 'status' => 'closed', 'replies' => 3, 'last_message_at' => now()]);
        Order::query()->forceCreate(['number' => 1042, 'status' => 'paid', 'payment_method' => 'card', 'fulfilment' => 'collection', 'customer_name' => 'Sipho Dlamini',
            'customer_phone' => '+27825550202', 'subtotal_cents' => 30000, 'delivery_cents' => 0, 'total_cents' => 30000, 'paid_at' => now()]);
    });
    $this->today = $this->app('/glow-salon/today');
    $this->pushed = [];
    $push = Mockery::mock(PushNotifications::class);
    $push->shouldReceive('notify')->andReturnUsing(function (...$a) {
        $this->pushed[] = [$a[0], $a[1], $a[2], $a[4] ?? null];
    });
    app()->instance(PushNotifications::class, $push);
});

/** @return array<string, array<string, mixed>> Today's sections by key */
function briefSections(Assert $p): array
{
    return collect($p->toArray()['props']['sections'])->keyBy('key')->all();
}

it('opens the owner’s day with the day ahead and one thing to do in Ask WURK; staff don’t get it', function () {
    $this->actingAs($this->owner)->get($this->today)->assertInertia(function (Assert $p) {
        $p->where('sections.0.key', 'brief')->where('sections.0.title', 'Good morning — your day');
        $brief = briefSections($p)['brief'];
        expect($brief['items'][0]['title'])->toBe('3 bookings today')
            ->and(collect($brief['items'])->pluck('id')->all())->toContain('next');
        $next = collect($brief['items'])->firstWhere('id', 'next');
        expect($next['actions'][0]['ask'])->toBe('Plan a special for this week that ends on Sunday and put it on my website.') // a busy day: the idea of the day
            ->and($next['actions'][0]['tone'])->toBe('primary');
    });

    $this->actingAs($this->stylist)->get($this->today)->assertInertia(fn (Assert $p) => expect(briefSections($p))->not->toHaveKeys(['brief', 'quick_wins', 'wurk_results']));
});

it('suggests a special on a quiet day', function () {
    expect(app(DailyBrief::class)->nextStep(1, CarbonImmutable::now())['ask'])->toBe('Today is quiet. Write a special for today and post it on my website.')
        ->and(app(DailyBrief::class)->nextStep(-1, CarbonImmutable::now())['label'])->not->toBe('Write today’s special'); // no bookings module: no "quiet day"
});

it('turns into the end-of-day check at 17:00: what came in, tomorrow, cash up', function () {
    $this->travelTo(CarbonImmutable::parse('2027-05-05 18:30', 'Africa/Johannesburg'));
    $this->actingAs($this->owner)->get($this->today)->assertInertia(function (Assert $p) {
        $brief = briefSections($p)['brief'];
        expect($brief['title'])->toBe('End of day')
            ->and($brief['items'][0]['title'])->toStartWith('Today you took R')
            ->and($brief['items'][0]['actions'][0]['label'])->toBe('Cash up')
            ->and($brief['items'][1]['title'])->toBe('1 booking tomorrow')
            ->and($brief['items'][1]['actions'][0]['ask'])->toBe('Tomorrow is quiet. Write a special for tomorrow and post it on my website.');
    });
});

it('shows what WURK brought this week — bookings customers made, the AI receptionist, online orders — with their value', function () {
    $results = ($this->in)(fn () => app(WurkResults::class)->between(CarbonImmutable::now()->subDays(7), CarbonImmutable::now()->addMinute()));
    expect(collect($results)->map(fn ($r) => [$r['label'], $r['count'], $r['cents']])->all())->toEqualCanonicalizing([
        ['Bookings customers made online', 1, 45000],
        ['Bookings your AI receptionist made', 1, 45000],
        ['Orders in your online shop', 1, 30000],
        ['Customers your AI receptionist answered', 1, 0],
    ]);

    $this->travel(1)->minutes();
    $this->actingAs($this->owner)->get($this->today)->assertInertia(fn (Assert $p) => expect(briefSections($p)['wurk_results']['title'])->toBe('WURK brought you R1 200.00 this week'));
});

it('lists the first week’s quick wins, judged from the real business, and lets the owner tick the rest', function () {
    $wins = fn () => ($this->in)(fn () => collect(app(DailyBrief::class)->quickWins())->pluck('done', 'key')->all());
    expect($wins())->toMatchArray(['house_rule' => false, 'share_link' => false])->not->toHaveKeys(['services', 'publish', 'photos']); // 115.1: those are "Get your business ready" steps now

    ($this->in)(fn () => app(HouseRulesBook::class)->add('We never discount colour.', null));
    expect($wins()['house_rule'])->toBeTrue();

    $this->actingAs($this->owner)->get($this->today)->assertInertia(function (Assert $p) {
        $section = briefSections($p)['quick_wins'];
        expect($section['title'])->toMatch('/^Your first week: \d of 3 done$/');
        $share = collect($section['items'])->firstWhere('id', 'win:share_link');
        expect(collect($share['actions'])->pluck('label')->all())->toBe(['Do it with WURK', 'Done']);
    });

    $this->actingAs($this->owner)->post($this->app('/glow-salon/today/wins/share_link'))->assertSessionHas('status', 'Nice — one more done.');
    $this->actingAs($this->owner)->post($this->app('/glow-salon/today/wins/not_a_win'))->assertNotFound();
    $this->actingAs($this->stylist)->post($this->app('/glow-salon/today/wins/review_page'))->assertNotFound(); // not theirs to tick
    expect($wins()['share_link'])->toBeTrue();

    expect(($this->in)(fn () => app(DailyBrief::class)->quickWinsSection($this->owner->id)))->not->toBeNull();
    $this->travel(15)->days(); // past the first two weeks
    expect(($this->in)(fn () => app(DailyBrief::class)->quickWinsSection($this->owner->id)))->toBeNull();
});

it('pushes the day ahead at 07:30, what WURK brought on Mondays, and how the day went at 18:00 — each once', function () {
    $this->travelTo(CarbonImmutable::parse('2027-05-10 07:20', 'Africa/Johannesburg')); // Monday, before the brief
    expect(DailyBrief::pushAll())->toBe(0);

    $this->travelTo(CarbonImmutable::parse('2027-05-10 07:35', 'Africa/Johannesburg'));
    expect(DailyBrief::pushAll())->toBe(2)->and(DailyBrief::pushAll())->toBe(0);
    expect($this->pushed[0][0])->toBe('brief')->and($this->pushed[0][1])->toBe('Your day at Glow Salon')->and($this->pushed[0][3])->toBe('growth.coach')
        ->and($this->pushed[0][2])->toContain('No bookings today')->and($this->pushed[0][2])->toContain('One thing to do: Write today’s special')
        ->and($this->pushed[1][1])->toBe('What WURK brought you last week')->and($this->pushed[1][2])->toBe('4 bookings, orders and answers, worth R1 200.00.');

    $this->travelTo(CarbonImmutable::parse('2027-05-10 18:05', 'Africa/Johannesburg'));
    expect(DailyBrief::pushAll())->toBe(1)->and($this->pushed[2][1])->toBe('End of day at Glow Salon')->and($this->pushed[2][2])->toStartWith('You took R');
});

it('can be switched off on the Coach page', function () {
    $this->actingAs($this->owner)->put($this->app('/glow-salon/coach'), ['enabled' => true, 'whatsapp' => true, 'brief' => false])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->get($this->app('/glow-salon/coach'))->assertInertia(fn (Assert $p) => $p->where('settings.brief', false));
    $this->actingAs($this->owner)->get($this->today)->assertInertia(fn (Assert $p) => expect(briefSections($p))->not->toHaveKey('brief'));

    $this->travelTo(CarbonImmutable::parse('2027-05-06 07:45', 'Africa/Johannesburg'));
    expect(DailyBrief::pushAll())->toBe(0);
});

it('shows last month next to what WURK cost in the first week, and pushes it on the 1st (121.2)', function () {
    app(Catalog::class)->markPaid($this->glow->id, CarbonImmutable::parse('2027-05-19'), CarbonImmutable::parse('2027-07-19')); // past the trial
    $this->travelTo(CarbonImmutable::parse('2027-06-01 07:35', 'Africa/Johannesburg'));
    $this->actingAs($this->owner)->get($this->today)->assertInertia(function (Assert $p) {
        $month = briefSections($p)['month_value'];
        expect($month['title'])->toBe('In May WURK brought you R1 200.00 — your plan was R599.00')
            ->and(collect($month['items'])->pluck('title')->all())->toContain('Bookings customers made online');
    });
    DailyBrief::pushAll();
    expect(collect($this->pushed)->pluck(1)->filter(fn ($t) => str_starts_with((string) $t, 'In May WURK brought you'))->count())->toBe(1);

    $this->travelTo(CarbonImmutable::parse('2027-06-09 08:00', 'Africa/Johannesburg'));
    $this->actingAs($this->owner)->get($this->today)->assertInertia(fn (Assert $p) => expect(briefSections($p))->not->toHaveKey('month_value'));
});
