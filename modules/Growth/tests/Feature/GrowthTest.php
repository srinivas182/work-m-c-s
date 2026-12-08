<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Ai\Contracts\Ai;
use Wurk\Ai\Contracts\AiUnavailable;
use Wurk\Credits\Contracts\CreditWallet;
use Wurk\Crm\Contracts\Takings;
use Wurk\Growth\Mail\FundingRequestMail;
use Wurk\Growth\Models\CoachNote;
use Wurk\Growth\Models\FundingPartner;
use Wurk\Growth\Models\FundingRequest;
use Wurk\Marketing\Contracts\NearbyPrices;
use Wurk\Marketing\Models\Listing;
use Wurk\Marketing\Support\ListingPrices;
use Wurk\Messaging\Support\ProviderSettings;
use Wurk\Platform\Contracts\BusinessFacts;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Tenancy\Contracts\TenantContext;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 39: funding from WURK records (with consent), the weekly coach on WhatsApp, and prices near you. */

const GROWTH_WA = 'https://graph.facebook.com/v23.0/wurk-pn/messages';

/** Takings of R20 000 a month, rising to R26 000 in the last three months. */
final class GrowthTakings implements Takings
{
    public function net(DateTimeInterface $from, DateTimeInterface $to, ?array $branchIds): int
    {
        $days = (int) CarbonImmutable::instance($from)->diffInDays(CarbonImmutable::instance($to));
        if ($days <= 7) {
            return CarbonImmutable::instance($from)->greaterThanOrEqualTo(CarbonImmutable::parse('2027-05-03')) ? 640000 : 510000;
        }

        return CarbonImmutable::instance($from)->greaterThanOrEqualTo(CarbonImmutable::parse('2027-02-01')) ? 2600000 : 2000000;
    }

    public function paidFor(array $sources): int
    {
        return 0;
    }
}

/** A salon in Cape Town with three services. */
final class GrowthFacts implements BusinessFacts
{
    public function collect(): array
    {
        return ['name' => 'Glow Salon', 'description' => 'Hair in town', 'image' => null, 'hours' => null,
            'contact' => ['address' => '12 Long Street, Gardens, Cape Town', 'phone' => '0215550000', 'whatsapp' => '', 'email' => ''],
            'services' => [['name' => 'Ladies cut and blow', 'description' => '', 'price' => 18000, 'from' => false],
                ['name' => 'Gents cut', 'description' => '', 'price' => 9000, 'from' => false],
                ['name' => 'Keratin treatment', 'description' => '', 'price' => 120000, 'from' => false]],
            'pages' => [['title' => 'Home', 'path' => '/', 'description' => null, 'lastmod' => null]]];
    }

    public function category(): ?string
    {
        return 'salon-beauty';
    }

    public function template(): ?string
    {
        return null;
    }
}

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-05-10 07:10', 'Africa/Johannesburg')); // a Monday
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $this->glow->forceFill(['timezone' => 'Africa/Johannesburg', 'created_at' => now()->subMonths(14)])->save();
    $this->in = fn (callable $f) => app(TenantContext::class)->run($this->glow, $f);
    $this->owner = $this->person(['phone' => '+27825550101']);
    $this->owner->forceFill(['phone_verified_at' => now()])->save();
    $this->member($this->owner, $this->glow);
    ($this->in)(function () {
        app(Team::class)->add($this->owner->id, 'Thandi Mokoena', 'owner');
        app(CreditWallet::class)->grant('purchase', 100000, 'buy:1', 'Purchase');
    });
    app()->instance(Takings::class, new GrowthTakings);
    app()->instance(BusinessFacts::class, new GrowthFacts);
    $this->pushed = [];
    $push = Mockery::mock(PushNotifications::class);
    $push->shouldReceive('notify')->andReturnUsing(function (...$a) {
        $this->pushed[] = $a[1];
    });
    app()->instance(PushNotifications::class, $push);
});

describe('funding', function () {
    beforeEach(function () {
        Mail::fake();
        $this->lulalend = FundingPartner::query()->create(['name' => 'Kasi Capital', 'kind' => 'cash_advance', 'blurb' => 'Paid back from card sales.', 'ncr_number' => 'NCRCP1234',
            'min_months' => 6, 'min_monthly_cents' => 1500000, 'max_amount_cents' => 50000000, 'fee_bp' => 300, 'email' => 'deals@kasi.example', 'active' => true]);
        $this->big = FundingPartner::query()->create(['name' => 'Big Bank', 'kind' => 'loan', 'blurb' => 'Term loans.', 'min_months' => 24, 'min_monthly_cents' => 0,
            'fee_bp' => 100, 'email' => 'sme@big.example', 'active' => true]);
        $this->url = $this->app('/glow-salon/funding');
    });

    it('shows the business in figures and which partners it fits', function () {
        $this->actingAs($this->owner)->get($this->url)->assertInertia(fn (Assert $p) => $p->component('Growth::Funding')
            ->where('snapshot.months_on_wurk', 14)->where('snapshot.average_cents', 2300000)->where('snapshot.trend_pct', 30)->has('snapshot.monthly', 6)
            ->where('partners.0.name', 'Big Bank')->where('partners.0.fits', false)->where('partners.0.why', 'Asks for 24 months of records on WURK (you have 14).')
            ->where('partners.1.fits', true));
    });

    it('sends a request only with consent, to that lender only, and can be withdrawn', function () {
        $this->actingAs($this->owner)->post($this->url, ['partner' => $this->lulalend->id, 'amount' => 80000, 'purpose' => 'Two new chairs', 'agreed' => false])
            ->assertSessionHasErrors('agreed');
        $this->actingAs($this->owner)->post($this->url, ['partner' => $this->big->id, 'amount' => 80000, 'purpose' => 'Chairs', 'agreed' => true])->assertSessionHasErrors('partner');
        Mail::assertNothingSent();

        $this->actingAs($this->owner)->post($this->url, ['partner' => $this->lulalend->id, 'amount' => 80000, 'purpose' => 'Two new chairs', 'agreed' => true])->assertSessionHas('status');
        $r = FundingRequest::query()->sole();
        expect($r->amount_cents)->toBe(8000000)->and($r->snapshot['owner']['phone'])->toBe('+27825550101')->and($r->consent)->toContain('Kasi Capital')
            ->and($r->snapshot['average_cents'])->toBe(2300000);
        Mail::assertSent(FundingRequestMail::class, fn (FundingRequestMail $m) => $m->hasTo('deals@kasi.example') && ! $m->withdrawn
            && str_contains($m->render(), 'R23 000') && str_contains($m->render(), 'Two new chairs'));
        $this->actingAs($this->owner)->post($this->url, ['partner' => $this->lulalend->id, 'amount' => 1000, 'purpose' => 'More', 'agreed' => true])->assertSessionHasErrors('partner'); // one at a time

        $this->actingAs($this->owner)->post($this->url.'/'.$r->id.'/withdraw')->assertSessionHas('status');
        expect($r->refresh()->status)->toBe('withdrawn');
        Mail::assertSent(FundingRequestMail::class, fn (FundingRequestMail $m) => $m->withdrawn && str_contains($m->render(), 'delete'));
    });

    it('lets WURK record what the lender did, earning its fee on what is funded', function () {
        $this->actingAs($this->owner)->post($this->url, ['partner' => $this->lulalend->id, 'amount' => 80000, 'purpose' => 'Chairs', 'agreed' => true]);
        $r = FundingRequest::query()->sole();
        $staff = $this->staffWithRole('super-admin', 'ops2@wurk.co.za');
        $admin = 'https://'.config('wurk.domains.admin').'/funding';
        $this->actingAs($staff)->get($admin)->assertInertia(fn (Assert $p) => $p->component('Growth::Admin/Funding')->has('partners', 2)->where('requests.0.business', 'Glow Salon'));
        $this->actingAs($staff)->put($admin.'/requests/'.$r->id, ['status' => 'funded'])->assertSessionHasErrors('funded');
        $this->actingAs($staff)->put($admin.'/requests/'.$r->id, ['status' => 'funded', 'funded' => 75000])->assertSessionHas('status');
        expect($r->refresh()->fee_cents)->toBe(225000)->and($this->pushed)->toBe(['Kasi Capital paid out your funding']); // 3% of R75 000
        $this->actingAs($staff)->post($admin.'/partners', ['name' => 'X', 'kind' => 'loan', 'blurb' => 'Y', 'min_months' => 3, 'min_monthly' => 0, 'fee_pct' => 2.5,
            'email' => 'x@x.example', 'active' => true])->assertSessionHas('status');
        expect(FundingPartner::query()->where('name', 'X')->value('fee_bp'))->toBe(250);
    });
});

describe('the weekly coach', function () {
    beforeEach(function () {
        app(ProviderSettings::class)->save('whatsapp', 'meta', ['access_token' => 'wurk-token', 'app_secret' => 'app-secret'], ['phone_number_id' => 'wurk-pn'], true, null);
        Http::fake([GROWTH_WA => Http::response(['messages' => [['id' => 'wamid.1']]])]);
        $this->asked = [];
        $ai = Mockery::mock(Ai::class);
        $ai->shouldReceive('run')->andReturnUsing(function (string $task, string $system, string $prompt) {
            $this->asked[] = [$task, $prompt];

            return 'Here you go: ["Send a 10% comeback offer to the 40 customers who haven’t visited in 60 days.", "Ask last week’s 12 clients for a review.", "Post your Saturday gaps on Facebook on Thursday."]';
        });
        app()->instance(Ai::class, $ai);
    });

    it('writes three things on Monday morning from last week, and sends them to the owner on WhatsApp once', function () {
        $this->artisan('growth:coach')->expectsOutput('Coaching written: 1.');
        $this->artisan('growth:coach')->expectsOutput('Coaching written: 0.'); // once a week
        expect($this->asked)->toHaveCount(1)->and($this->asked[0][0])->toBe('coach')->and($this->asked[0][1])->toContain('R6400 (week before: R5100)');
        $sent = collect(Http::recorded())->map(fn ($p) => $p[0])->filter(fn ($r) => $r->url() === GROWTH_WA)->values();
        expect($sent)->toHaveCount(1)->and($sent[0]['template']['name'])->toBe('wurk_weekly_coach')
            ->and($sent[0]['template']['components'][0]['parameters'][0]['text'])->toBe('Thandi')
            ->and($sent[0]['template']['components'][0]['parameters'][2]['text'])->toStartWith('1) Send a 10% comeback offer');
        $note = ($this->in)(fn () => CoachNote::query()->sole());
        expect($note->tips)->toHaveCount(3)->and($note->sent_to)->toBe(1);

        $this->actingAs($this->owner)->get($this->app('/glow-salon/coach'))->assertInertia(fn (Assert $p) => $p->component('Growth::Coach')->where('notes.0.tips.1', 'Ask last week’s 12 clients for a review.'));
        $this->actingAs($this->owner)->post($this->app('/glow-salon/coach/'.$note->id.'/helpful'), ['helpful' => 'yes'])->assertSessionHas('status');
    });

    it('stays quiet when switched off or before 07:00, and tries again when WURK AI is down', function () {
        $this->travelTo(CarbonImmutable::parse('2027-05-10 06:30', 'Africa/Johannesburg'));
        $this->artisan('growth:coach')->expectsOutput('Coaching written: 0.');
        $this->travelTo(CarbonImmutable::parse('2027-05-10 07:30', 'Africa/Johannesburg'));
        $this->actingAs($this->owner)->put($this->app('/glow-salon/coach'), ['enabled' => false, 'whatsapp' => true])->assertSessionHas('status');
        $this->artisan('growth:coach')->expectsOutput('Coaching written: 0.');

        $this->actingAs($this->owner)->put($this->app('/glow-salon/coach'), ['enabled' => true, 'whatsapp' => false]);
        $down = Mockery::mock(Ai::class);
        $down->shouldReceive('run')->andThrow(new AiUnavailable('all down'));
        app()->instance(Ai::class, $down);
        $this->artisan('growth:coach')->expectsOutput('Coaching written: 0.');
        app()->forgetInstance(Ai::class);
        $ok = Mockery::mock(Ai::class);
        $ok->shouldReceive('run')->andReturn('["Do one thing.", "Do another."]');
        app()->instance(Ai::class, $ok);
        $this->artisan('growth:coach')->expectsOutput('Coaching written: 1.');
        expect(collect(Http::recorded())->filter(fn ($p) => $p[0]->url() === GROWTH_WA))->toHaveCount(0); // WhatsApp off: on the page only
    });
});

describe('prices near you', function () {
    beforeEach(function () {
        $n = 0;
        $this->other = function (string $city, array $services) use (&$n) {
            $t = $this->createTenant('salon-'.(++$n), name: 'Salon '.$n);
            Listing::query()->create(['tenant_id' => $t->id, 'handle' => $t->handle(), 'name' => 'Salon '.$n, 'trade' => 'salons', 'city' => $city, 'website' => 'https://x/',
                'services' => array_map(fn ($s) => ['name' => $s[0], 'price' => $s[1], 'from' => $s[2] ?? false], $services), 'visible' => true, 'listed' => true]);
        };
        foreach ([15000, 20000, 25000, 30000] as $i => $price) {
            ($this->other)('Cape Town', [['Cut & blow-dry, ladies', $price], [$i < 2 ? 'Gents cut' : 'Gents haircut', 12000]]);
        }
        ($this->other)('Durban', [['Gents cut', 11000], ['Keratin', 50000, true]]);
        ($this->other)('Johannesburg', [['Mens cut', 10000]]);
        ($this->other)('Pretoria', [['Ladies cut and blow', 99900]]);
    });

    it('shows the business’s prices against the range nearby, never one business’s price', function () {
        $this->actingAs($this->owner)->get($this->app('/glow-salon/prices'))->assertInertia(fn (Assert $p) => $p->component('Growth::Prices')
            ->where('compared.city', 'Cape Town')->where('compared.trade', 'salons')
            ->where('compared.services.0', ['name' => 'Ladies cut and blow', 'yours' => 18000, 'others' => 4, 'low' => 18750, 'median' => 22500, 'high' => 26250, 'where' => 'town'])
            ->where('compared.services.1', ['name' => 'Gents cut', 'yours' => 9000, 'others' => 3, 'low' => 11500, 'median' => 12000, 'high' => 12000, 'where' => 'country']) // only 2 in town
            ->where('compared.unmatched', 1)); // keratin: one "from" price elsewhere, not compared
    });

    it('matches services by their words', function () {
        expect(ListingPrices::similar(ListingPrices::words('Ladies cut and blow'), ListingPrices::words('Cut & blow-dry, ladies')))->toBeTrue()
            ->and(ListingPrices::similar(ListingPrices::words('Gents cut'), ListingPrices::words('Gents haircut')))->toBeFalse()
            ->and(ListingPrices::similar(ListingPrices::words('Full set acrylic nails'), ListingPrices::words('Acrylic nails full set')))->toBeTrue()
            ->and(NearbyPrices::MIN_OTHERS)->toBe(3);
    });
});

it('gives testable coaching with the simulated provider (test servers without AI keys)', function () {
    $this->travelTo(CarbonImmutable::parse('2027-05-12 09:00', 'Africa/Johannesburg')); // a Wednesday
    $this->actingAs($this->owner)->post($this->app('/glow-salon/coach/now'))->assertSessionHas('status', 'Here are this week’s three things.');
    expect(($this->in)(fn () => CoachNote::query()->sole()->tips))->toHaveCount(3)->each->toStartWith('Simulated suggestion');
});
