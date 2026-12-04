<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Marketing\Mail\CollaborationMail;
use Wurk\Marketing\Mail\InfluencerPlanMail;
use Wurk\Marketing\Models\Collaboration;
use Wurk\Marketing\Models\Influencer;
use Wurk\Marketing\Models\InfluencerPayment;
use Wurk\Marketing\Models\InfluencerRequest;
use Wurk\Marketing\Support\Directories;
use Wurk\Marketing\Support\InfluencerBilling;
use Wurk\Marketing\Support\Influencers;
use Wurk\Marketing\Support\SampleInfluencers;
use Wurk\Payments\Contracts\PlatformPaymentReceived;
use Wurk\Payments\Contracts\PlatformPayments;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Referrals\Models\ReferralMember;
use Wurk\Referrals\Models\ReferralProgramme;
use Wurk\Tenancy\Contracts\TenantContext;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 69: the influencer marketplace — HQ creates and approves, businesses ask, influencers accept and pay for plans. */

/** A payment provider that says whatever the test sets. */
final class FakeWurkPayments implements PlatformPayments
{
    /** @var array<string, array{paid: bool, amount_cents: int}> */
    public array $results = [];

    /** @var list<array{reference: string, amount: int}> */
    public array $started = [];

    public function available(): array
    {
        return ['paystack'];
    }

    public function handles(string $reference): bool
    {
        return isset($this->results[$reference]);
    }

    public function name(string $provider): string
    {
        return 'Card';
    }

    public function eftInstructions(): ?string
    {
        return null;
    }

    public function start(string $reference, int $amountCents, string $description, array $customer, array $urls, string $provider): ?string
    {
        $this->started[] = ['reference' => $reference, 'amount' => $amountCents];
        $this->results[$reference] = ['paid' => false, 'amount_cents' => 0];

        return 'https://checkout.example/'.$reference;
    }

    public function verify(string $reference): array
    {
        return $this->results[$reference] ?? ['paid' => false, 'amount_cents' => 0];
    }
}

function completeProfile(Influencer $i): void
{
    $i->update(['photo' => 'https://cdn.example/p.jpg', 'bio' => 'Braids, wigs and honest salon reviews from Soweto, every week.', 'city' => 'Johannesburg',
        'niches' => ['beauty'], 'platforms' => [['platform' => 'instagram', 'handle' => 'lerato', 'url' => '', 'followers' => 18000]],
        'samples' => [['url' => 'https://instagram.com/p/1', 'caption' => ''], ['url' => 'https://instagram.com/p/2', 'caption' => ''], ['url' => 'https://instagram.com/p/3', 'caption' => '']],
        'payout' => ['holder' => 'L Mokoena', 'bank' => 'Capitec', 'account' => '1234567890']]);
}

beforeEach(function () {
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $this->in = fn (callable $fn) => app(TenantContext::class)->run($this->glow, $fn);
    $p = app(PackageCatalog::class)->create([
        'key' => 'grow', 'name' => 'Grow', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 60783, 'yearly_price_cents' => 607826, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 0,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => true, 'monthly_credits' => 0, 'referral_max_levels' => 3,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'referrals', 'crm', 'customer-portal', 'marketing', 'influencer-directory'],
    ], null);
    app(Catalog::class)->subscribe($this->glow->id, $p->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    ($this->in)(fn () => ReferralProgramme::query()->create(['enabled' => true, 'self_bp' => 0, 'level_bp' => [500], 'attribution' => 'first', 'link_days' => 30]));
    $this->owner = $this->person();
    $this->member($this->owner, $this->glow);
    ($this->in)(fn () => app(Team::class)->add($this->owner->id, 'Owner', 'owner'));
    $this->admin = $this->staffWithRole('super-admin');
    $this->root = 'http://'.config('wurk.domains.root');
    $this->my = 'http://'.config('wurk.domains.my');
});

it('lets HQ create an influencer, approves only a complete profile, and shows it only while the directory is open', function () {
    $this->actingAs($this->admin)->post($this->admin('/influencers'), ['name' => 'Lerato M', 'phone' => '082 555 0101'])->assertRedirect();
    $i = Influencer::query()->firstOrFail();
    expect($i->status)->toBe('draft')->and($i->plan)->toBe('free')->and($i->completeness())->toBeLessThan(100);

    $this->actingAs($this->admin)->post($this->admin('/influencers/'.$i->id.'/status'), ['status' => 'live'])->assertSessionHasErrors('profile');
    completeProfile($i->refresh());
    expect($i->completeness())->toBe(100);
    $this->actingAs($this->admin)->post($this->admin('/influencers/'.$i->id.'/status'), ['status' => 'live'])->assertSessionHas('status');
    expect($i->refresh()->status)->toBe('live');

    auth()->logout();
    app(Directories::class)->set('influencers', false, null); // 71: it starts open; HQ can close it
    $this->get($this->root.'/influencers')->assertNotFound();
    app(Directories::class)->set('influencers', true, null);
    $this->get($this->root.'/influencers')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Marketing::Influencers')->where('total', 1)
        ->where('influencers.0.name', 'Lerato M')->missing('influencers.0.phone')->missing('influencers.0.payout'));
    $this->get($this->root.'/influencers/'.$i->slug)->assertOk()->assertDontSee('082 555 0101')->assertDontSee('1234567890');
});

it('lets a business ask, the influencer accept as its partner within the plan limit, and either side end it', function () {
    app(Directories::class)->set('influencers', true, null);
    $i = app(Influencers::class)->create('Lerato M', '082 555 0101', null, null);
    completeProfile($i);
    app(Influencers::class)->approve($i, null);
    $creator = $this->person(['email' => 'lerato@example.com', 'phone' => '+27825550101']);
    $i->update(['identity_id' => $creator->id]);

    $this->actingAs($this->owner)->get($this->app('/glow-salon/influencers'))->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('Marketing::Tenant/Influencers')->where('influencers.0.name', 'Lerato M'));
    $this->actingAs($this->owner)->post($this->app('/glow-salon/influencers/'.$i->id.'/ask'), ['message' => 'Please promote our braids!', 'percent' => 12])->assertSessionHas('status');
    $this->actingAs($this->owner)->post($this->app('/glow-salon/influencers/'.$i->id.'/ask'), ['message' => 'Again please, again!'])->assertSessionHasErrors('message');
    $r = InfluencerRequest::query()->firstOrFail();
    expect($r->rate_bp)->toBe(1200)->and($r->status)->toBe('sent');

    $this->actingAs($creator)->get($this->my.'/creator')->assertInertia(fn (Assert $p) => $p->component('Marketing::Creator/Home')->where('requests.0.business', 'Glow Salon'));
    $this->actingAs($creator)->post($this->my.'/creator/requests/'.$r->id.'/accept')->assertSessionHas('status');
    expect($r->refresh()->status)->toBe('accepted')->and($r->member_code)->not->toBeNull();
    $partner = ($this->in)(fn () => ReferralMember::query()->where('code', $r->member_code)->firstOrFail());
    // Affiliates and influencers share a kind (Sprint 68).
    expect($partner->kind)->toBe('affiliate')->and($partner->status)->toBe('active')->and($partner->rate_bp)->toBe(1200);

    // Free allows two businesses at once: a third request can't be accepted.
    $other = $this->createTenant('zee-braids', name: 'Zee Braids');
    $third = $this->createTenant('nails-co', name: 'Nails Co');
    foreach ([$other, $third] as $t) {
        InfluencerRequest::query()->create(['influencer_id' => $i->id, 'tenant_id' => $t->id, 'business_name' => $t->id, 'message' => 'Hi', 'status' => 'accepted']);
    }
    $fourth = InfluencerRequest::query()->create(['influencer_id' => $i->id, 'tenant_id' => $other->id, 'business_name' => 'Zee', 'message' => 'Hi', 'status' => 'sent']);
    $this->actingAs($creator)->post($this->my.'/creator/requests/'.$fourth->id.'/accept')->assertSessionHasErrors('plan');

    $this->actingAs($this->owner)->post($this->app('/glow-salon/influencers/requests/'.$r->id.'/withdraw'))->assertSessionHas('status');
    expect($r->refresh()->status)->toBe('ended')->and(($this->in)(fn () => $partner->refresh()->status))->toBe('removed');
});

it('hides the business screen while the directory is closed', function () {
    app(Directories::class)->set('influencers', false, null);
    $this->actingAs($this->owner)->get($this->app('/glow-salon/influencers'))->assertNotFound();
});

it('takes a card payment for a plan, switches it on when confirmed (once), and falls back to Free when it ends unpaid', function () {
    Mail::fake();
    $fake = new FakeWurkPayments;
    app()->instance(PlatformPayments::class, $fake);
    $i = app(Influencers::class)->create('Lerato M', null, 'lerato@example.com', null);
    $creator = $this->person(['email' => 'lerato@example.com', 'phone' => null]);
    $i->update(['identity_id' => $creator->id]);

    $this->actingAs($creator)->post($this->my.'/creator/pay', ['plan' => 'creator', 'months' => 3, 'method' => 'paystack'])->assertRedirectContains('checkout.example');
    $payment = InfluencerPayment::query()->firstOrFail();
    expect($payment->amount_cents)->toBe(29700)->and($fake->started[0]['amount'])->toBe(29700);

    // Not paid yet: nothing changes.
    $this->actingAs($creator)->get($this->my.'/creator/paid?reference='.$payment->reference)->assertRedirect('/creator');
    expect($i->refresh()->plan)->toBe('free');

    // A wrong amount never switches a plan on.
    $fake->results[$payment->reference] = ['paid' => true, 'amount_cents' => 100];
    app(InfluencerBilling::class)->confirm($payment->reference);
    expect($payment->refresh()->status)->toBe('failed')->and($i->refresh()->plan)->toBe('free');

    $this->actingAs($creator)->post($this->my.'/creator/pay', ['plan' => 'creator', 'months' => 1, 'method' => 'paystack']);
    $second = InfluencerPayment::query()->where('status', 'pending')->firstOrFail();
    $fake->results[$second->reference] = ['paid' => true, 'amount_cents' => 9900];
    event(new PlatformPaymentReceived($second->reference)); // the provider's notice, even if they never came back
    event(new PlatformPaymentReceived($second->reference));
    $i->refresh();
    expect($i->plan)->toBe('creator')->and($i->verified)->toBeTrue()->and($i->plan_until->isSameDay(now()->addMonth()))->toBeTrue()
        ->and(InfluencerPayment::query()->where('status', 'paid')->count())->toBe(1)
        ->and(app(Influencers::class)->plan($i)->businesses)->toBe(5);

    // Three days before the end: one reminder. After the end: back to Free.
    $this->travelTo($i->plan_until->copy()->subDays(2));
    $this->artisan('influencers:renewals')->assertSuccessful();
    $this->artisan('influencers:renewals')->assertSuccessful();
    Mail::assertSent(InfluencerPlanMail::class, 1);
    $this->travelTo($i->plan_until->copy()->addHour());
    expect(app(Influencers::class)->plan($i->refresh())->key)->toBe('free'); // already, before the daily run
    $this->artisan('influencers:renewals')->assertSuccessful();
    expect($i->refresh()->plan)->toBe('free')->and($i->plan_until)->toBeNull();
    Mail::assertSent(InfluencerPlanMail::class, fn (InfluencerPlanMail $m) => $m->kind === 'ended');
});

it('adds twelve marked sample influencers once and removes them', function () {
    $this->artisan('influencers:samples --if-empty')->assertSuccessful();
    expect(Influencer::query()->where('sample', true)->where('status', 'live')->count())->toBe(12)
        ->and(Influencer::query()->whereNotNull('photo')->count())->toBe(0)
        ->and(Influencer::query()->whereNotNull('phone')->orWhereNotNull('email')->count())->toBe(0);
    app(SampleInfluencers::class)->remove();
    $this->artisan('influencers:samples --if-empty')->assertSuccessful();
    expect(Influencer::query()->count())->toBe(0); // never again once removed

    app(SampleInfluencers::class)->add();
    app(Directories::class)->set('influencers', true, null);
    $slug = Influencer::query()->value('slug');
    $this->get($this->root.'/influencers/'.$slug)->assertOk()->assertHeader('X-Robots-Tag', 'noindex');
});

it('lets HQ edit plans, but Free always stays free and offered', function () {
    $this->actingAs($this->admin)->put($this->admin('/influencers/plans/creator'), ['name' => 'Creator', 'monthly_cents' => 12900, 'businesses' => 6, 'samples' => 12,
        'verified' => true, 'featured' => false, 'can_apply' => true, 'team' => false, 'active' => true])->assertSessionHas('status');
    $this->actingAs($this->admin)->put($this->admin('/influencers/plans/free'), ['name' => 'Free', 'monthly_cents' => 5000, 'businesses' => 2, 'samples' => 3,
        'verified' => false, 'featured' => false, 'can_apply' => false, 'team' => false, 'active' => false])->assertSessionHas('status');
    expect(DB::table('influencer_plans')->where('key', 'creator')->value('monthly_cents'))->toBe(12900)
        ->and(DB::table('influencer_plans')->where('key', 'free')->value('monthly_cents'))->toBe(0)
        ->and((bool) DB::table('influencer_plans')->where('key', 'free')->value('active'))->toBeTrue();
});

/* Sprint 77: paid collaborations — brief, price, paid to WURK up front, delivered, approved, paid out less WURK's fee. */

it('runs a paid collaboration from brief to payout, with WURK holding the money until the business approves', function () {
    Mail::fake();
    app(Directories::class)->set('influencers', true, null);
    $fake = new FakeWurkPayments;
    app()->instance(PlatformPayments::class, $fake);
    $i = app(Influencers::class)->create('Lerato M', null, 'lerato@example.com', null);
    completeProfile($i);
    app(Influencers::class)->approve($i, null);
    $creator = $this->person(['email' => 'lerato@example.com', 'phone' => '+27825550199']);
    $i->update(['identity_id' => $creator->id]);
    $biz = $this->app('/glow-salon/influencers');
    $due = now()->addDays(10)->toDateString();

    // The business sends a brief; the creator suggests another price; the business agrees and pays.
    $this->actingAs($this->owner)->post("{$biz}/{$i->id}/collaborate", ['title' => 'December specials', 'deliverables' => '1 Instagram reel', 'due_on' => $due,
        'brief' => 'Show our knotless braids and the December prices to mums in Soweto.', 'price' => 50])->assertSessionHasErrors('price'); // R100 at least
    $this->actingAs($this->owner)->post("{$biz}/{$i->id}/collaborate", ['title' => 'December specials', 'deliverables' => '1 Instagram reel', 'due_on' => $due,
        'brief' => 'Show our knotless braids and the December prices to mums in Soweto.', 'price' => 1500])->assertSessionHas('status');
    $c = Collaboration::query()->sole();
    expect($c->status)->toBe('proposed')->and($c->price_cents)->toBe(150000)->and($c->fee_bp)->toBe(1000);
    Mail::assertSent(CollaborationMail::class, fn ($m) => $m->hasTo('lerato@example.com'));

    $this->actingAs($creator)->get($this->my.'/creator')->assertInertia(fn (Assert $p) => $p->where('collaborations.0.title', 'December specials')->where('collaborations.0.payout_cents', 135000));
    $this->actingAs($creator)->post($this->my."/creator/collaborations/{$c->id}/counter", ['price' => 1800, 'note' => 'Reels take a full day.'])->assertSessionHas('status');
    $this->actingAs($creator)->post($this->my."/creator/collaborations/{$c->id}/deliver", ['links' => ['https://instagram.com/p/x']])->assertNotFound(); // not paid yet
    $this->actingAs($this->owner)->post("{$biz}/collaborations/{$c->id}/take-counter")->assertSessionHas('status');
    expect($c->refresh()->price_cents)->toBe(180000)->and($c->status)->toBe('accepted');
    $this->actingAs($this->owner)->post("{$biz}/collaborations/{$c->id}/pay", ['provider' => 'paystack'])->assertRedirectContains('checkout.example');
    $ref = $c->refresh()->reference;
    expect($ref)->toStartWith('COL-')->and($fake->started[0]['amount'])->toBe(180000);

    // A short payment is never accepted; the right one starts the work (from the provider's notice).
    $fake->results[$ref] = ['paid' => true, 'amount_cents' => 100];
    event(new PlatformPaymentReceived($ref));
    expect($c->refresh()->status)->toBe('accepted');
    $fake->results[$ref] = ['paid' => true, 'amount_cents' => 180000];
    event(new PlatformPaymentReceived($ref));
    expect($c->refresh()->status)->toBe('funded');
    $this->actingAs($this->owner)->get("{$biz}/collaborations/paid?reference={$ref}")->assertRedirect()->assertSessionHas('status', fn ($s) => str_contains($s, 'has started'));

    // Delivered; changes asked once; delivered again; approved; HQ pays it out less the fee.
    $this->actingAs($creator)->post($this->my."/creator/collaborations/{$c->id}/deliver", ['links' => ['ftp://nope']])->assertSessionHasErrors('links.0');
    $this->actingAs($creator)->post($this->my."/creator/collaborations/{$c->id}/deliver", ['links' => ['https://instagram.com/p/x']])->assertSessionHas('status');
    $this->actingAs($this->owner)->post("{$biz}/collaborations/{$c->id}/changes", ['what' => 'Please show the price list in the first 3 seconds.'])->assertSessionHas('status');
    $this->actingAs($creator)->post($this->my."/creator/collaborations/{$c->id}/deliver", ['links' => ['https://instagram.com/p/y']])->assertSessionHas('status');
    $this->actingAs($this->owner)->post("{$biz}/collaborations/{$c->id}/changes", ['what' => 'And once more, a different song.'])->assertSessionHasErrors('changes');
    $this->actingAs($this->owner)->get($biz)->assertInertia(fn (Assert $p) => $p->where('collaborations.0.status', 'delivered')
        ->where('collaborations.0.link', fn ($l) => str_contains((string) $l, 'utm_source=creator-')));
    $this->actingAs($this->owner)->post("{$biz}/collaborations/{$c->id}/approve")->assertSessionHas('status');
    expect($c->refresh()->status)->toBe('approved');

    $this->actingAs($this->admin)->get($this->admin('/influencers'))->assertInertia(fn (Assert $p) => $p->where('collaborations.0.status', 'approved')
        ->where('collaborations.0.payout_cents', 162000)->where('collaborations.0.fee_cents', 18000)->where('collaborations.0.has_bank', true));
    $support = $this->staffWithRole('support', 'support@wurk.co.za');
    $this->actingAs($support)->post($this->admin("/influencers/collaborations/{$c->id}/paid-out"), ['reference' => 'X'])->assertForbidden(); // money: creators.pay only
    $this->actingAs($this->admin)->post($this->admin("/influencers/collaborations/{$c->id}/paid-out"), ['reference' => 'FNB 778812'])->assertSessionHas('status');
    expect($c->refresh()->status)->toBe('paid_out');
    $this->actingAs($creator)->get($this->my.'/creator')->assertInertia(fn (Assert $p) => $p->where('earned', 162000));
});

it('approves delivered work after 7 days without an answer, and lets HQ settle a problem', function () {
    Mail::fake();
    app(Directories::class)->set('influencers', true, null);
    $i = app(Influencers::class)->create('Lerato M', null, 'lerato@example.com', null);
    completeProfile($i);
    app(Influencers::class)->approve($i, null);
    $make = fn (string $status, array $more = []) => Collaboration::query()->create(['influencer_id' => $i->id, 'tenant_id' => $this->glow->id, 'business_name' => 'Glow Salon',
        'title' => 'Reel', 'deliverables' => '1 reel', 'brief' => 'Our braids.', 'due_on' => now()->addDays(3), 'price_cents' => 100000, 'fee_bp' => 1000, 'status' => $status, ...$more]);
    $late = $make('delivered', ['delivered_at' => now()->subDays(8)]);
    $recent = $make('delivered', ['delivered_at' => now()->subDays(2)]);
    $this->artisan('creators:approve-overdue')->assertSuccessful();
    expect($late->refresh()->status)->toBe('approved')->and($recent->refresh()->status)->toBe('delivered');

    $this->actingAs($this->owner)->post($this->app("/glow-salon/influencers/collaborations/{$recent->id}/problem"), ['what' => 'The video shows another salon’s name.'])->assertSessionHas('status');
    expect($recent->refresh()->status)->toBe('disputed');
    $this->actingAs($this->admin)->post($this->admin("/influencers/collaborations/{$recent->id}/settle"), ['outcome' => 'refund'])->assertSessionHas('status');
    expect($recent->refresh()->status)->toBe('refunded');

    // Another business's collaboration is never theirs to touch.
    $other = $this->createTenant('kasi-cuts', name: 'Kasi Cuts');
    $theirs = Collaboration::query()->create([...$late->only(['influencer_id', 'title', 'deliverables', 'brief', 'due_on', 'price_cents', 'fee_bp']), 'tenant_id' => $other->id,
        'business_name' => 'Kasi Cuts', 'status' => 'delivered', 'delivered_at' => now()]);
    $this->actingAs($this->owner)->post($this->app("/glow-salon/influencers/collaborations/{$theirs->id}/approve"))->assertNotFound();
});
