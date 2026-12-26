<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Campaigns\Mail\CampaignMail;
use Wurk\Credits\Contracts\CreditWallet;
use Wurk\Crm\Contracts\Audiences;
use Wurk\Crm\Contracts\ContactBook;
use Wurk\Messaging\Contracts\Messenger;
use Wurk\Messaging\Contracts\SendResult;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Tenancy\Contracts\TenantContext;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

beforeEach(function () {
    Mail::fake();
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $this->ctx = app(TenantContext::class);
    $p = app(PackageCatalog::class)->create([
        'key' => 'growth', 'name' => 'Growth', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 59900, 'yearly_price_cents' => 599000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 5,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 0, 'referral_max_levels' => 7,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'marketing', 'chatbot', 'loyalty', 'reviews', 'money', 'shifts', 'customer-portal', 'reports'],
    ], null);
    app(Catalog::class)->subscribe($this->glow->id, $p->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $this->sms = new class implements Messenger
    {
        public array $sent = [];

        public function sms(string $to, string $text, string $purpose): SendResult
        {
            $this->sent[] = [$to, $text];

            return SendResult::sent('test');
        }

        public function whatsappTemplate(string $to, string $template, array $parameters, string $purpose, string $language = 'en'): SendResult
        {
            return SendResult::sent('test');
        }

        public function channelActive(string $channel): bool
        {
            return true;
        }
    };
    app()->instance(Messenger::class, $this->sms);
    [$this->thandi, $this->sipho, $this->lerato] = $this->ctx->run($this->glow, function () {
        $book = app(ContactBook::class);
        $thandi = $book->remember('Thandi Mokoena', '082 000 0001', 'thandi@example.com', 'order', 'o1', null, 'Order', 'checkout');
        $sipho = $book->remember('Sipho Ndlovu', null, 'sipho@example.com', 'order', 'o2', null, 'Order', 'checkout');
        $lerato = $book->remember('Lerato Dube', '082 000 0003', 'lerato@example.com', 'order', 'o3', null, 'Order'); // no consent
        DB::connection($this->ctx->connectionName())->table('contact_links')->where('contact_id', $sipho)->update(['occurred_at' => now()->subDays(90)]);

        return [$thandi, $sipho, $lerato];
    });
    $this->owner = $this->person(['phone' => '+27831000000', 'email' => 'owner@glow.co.za']);
    $this->staff = $this->person(['phone' => '+27831000002', 'email' => 'staff@glow.co.za']);
    foreach (['owner' => 'owner', 'staff' => 'staff'] as $who => $role) {
        $this->member($this->$who, $this->glow);
        $this->ctx->run($this->glow, fn () => app(Team::class)->add($this->$who->id, ucfirst($who), $role));
    }
    $this->base = $this->app('/glow-salon/campaigns');
    $this->site = 'http://glow-salon.'.config('wurk.domains.root');
    $this->make = fn (array $over = []) => $this->actingAs($this->owner)->post($this->base.'/new', [...['name' => 'Win back', 'channel' => 'email', 'segment' => 'inactive',
        'subject' => 'We miss you, {first_name}', 'body' => "Hi {first_name}, come back: https://example.com/book\nSee you!"], ...$over]);
    $this->latest = fn () => $this->ctx->run($this->glow, fn () => (string) DB::connection($this->ctx->connectionName())->table('campaigns')->orderByDesc('created_at')->value('id'));
});

it('reaches only customers who agreed, by audience, with an estimate first', function () {
    $est = fn (string $q) => $this->actingAs($this->owner)->getJson($this->base.'/estimate?'.$q)->json();
    expect($est('channel=email&segment=all')['recipients'])->toBe(2)            // Lerato never
        ->and($est('channel=email&segment=inactive')['recipients'])->toBe(1)      // Sipho
        ->and($est('channel=email&segment=recent')['recipients'])->toBe(1)        // Thandi
        ->and($est('channel=sms&segment=all'))->toMatchArray(['recipients' => 1, 'enough' => false]); // Thandi's phone; no credits yet
    $this->actingAs($this->staff)->get($this->base)->assertNotFound();
});

it('sends a personalised email with tracked links, an open image and an opt-out — which withdraws consent', function () {
    ($this->make)()->assertSessionHas('status');
    $id = ($this->latest)();
    $this->actingAs($this->owner)->post($this->base."/{$id}/test")->assertSessionHas('status', 'Test sent to owner@glow.co.za.');
    $this->actingAs($this->owner)->post($this->base."/{$id}/send", ['when' => 'now'])->assertSessionHas('status', 'Sending to 1 customer — it goes out in the background; this page shows how far it’s got.');
    Mail::assertSent(CampaignMail::class, fn (CampaignMail $m) => $m->hasTo('owner@glow.co.za') && str_starts_with($m->subjectLine, '[Test] We miss you, ') && ! str_contains($m->subjectLine, '{first_name}'));
    $mail = null;
    Mail::assertSent(CampaignMail::class, function (CampaignMail $m) use (&$mail) {
        if ($m->hasTo('sipho@example.com')) {
            $mail = $m;
        }

        return $m->hasTo('sipho@example.com') && $m->subjectLine === 'We miss you, Sipho' && str_starts_with($m->text, 'Hi Sipho, come back: '.$this->site.'/c/');
    });
    Mail::assertNotSent(CampaignMail::class, fn (CampaignMail $m) => $m->hasTo('thandi@example.com') || $m->hasTo('lerato@example.com'));
    preg_match('#'.preg_quote($this->site, '#').'/c/[a-z0-9]{32}/l\?u=[^\s]+#', $mail->text, $link);
    $this->get($link[0])->assertRedirect('https://example.com/book');
    $this->get(preg_replace('/s=[a-f0-9]+/', 's=000', $link[0]))->assertRedirect('https://glow-salon.'.config('wurk.domains.root').'/'); // tampered: home
    $this->get($mail->openUrl)->assertOk()->assertHeader('Content-Type', 'image/gif');
    $this->ctx->run($this->glow, function () {
        $m = DB::connection($this->ctx->connectionName())->table('campaign_messages')->sole();
        expect($m->status)->toBe('sent')->and($m->clicked_at)->not->toBeNull()->and($m->opened_at)->not->toBeNull();
    });
    $this->post($mail->stopUrl)->assertOk()->assertSee('You’re unsubscribed');
    expect($this->ctx->run($this->glow, fn () => app(Audiences::class)->hasConsent($this->sipho)))->toBeFalse();
    $this->actingAs($this->owner)->get($this->base)->assertInertia(fn (Assert $p) => $p->where('campaigns.0', fn ($c) => $c['sent'] === 1 && $c['opened'] === 1 && $c['clicked'] === 1));
    $this->actingAs($this->owner)->post($this->base."/{$id}/send", ['when' => 'now'])->assertSessionHasErrors(['send' => 'This campaign has already been sent.']);
});

it('refuses SMS the credits won’t cover, sends it once topped up, and sends scheduled campaigns when due', function () {
    ($this->make)(['channel' => 'sms', 'segment' => 'all', 'subject' => null, 'body' => 'Hi {first_name}, 10% off this week!']);
    $id = ($this->latest)();
    $this->actingAs($this->owner)->post($this->base."/{$id}/send", ['when' => 'now'])->assertSessionHasErrors('send');
    expect($this->sms->sent)->toBe([]);
    $this->ctx->run($this->glow, fn () => app(CreditWallet::class)->grant('purchase', 50000, 'test-topup', 'Test top-up'));
    $this->actingAs($this->owner)->post($this->base."/{$id}/send", ['when' => 'now'])->assertSessionHas('status', 'Sending to 1 customer — it goes out in the background; this page shows how far it’s got.');
    $this->actingAs($this->owner)->post($this->base."/{$id}/send", ['when' => 'later', 'at' => now()->addHour()->format('Y-m-d\TH:i')])
        ->assertSessionHasErrors(['send' => 'This campaign has already been sent.']); // can't reschedule a sent one
    expect($this->sms->sent[0][0])->toBe('+27820000001')->and($this->sms->sent[0][1])->toStartWith('Hi Thandi, 10% off this week! Stop: '.$this->site.'/c/');

    ($this->make)(['name' => 'Later']);
    $later = $this->ctx->run($this->glow, fn () => (string) DB::connection($this->ctx->connectionName())->table('campaigns')->where('name', 'Later')->value('id')); // (same second as the SMS one)
    $this->actingAs($this->owner)->post($this->base."/{$later}/send", ['when' => 'later', 'at' => now()->addHour()->format('Y-m-d\TH:i')])->assertSessionHas('status', 'Scheduled.');
    $this->artisan('campaigns:send-due');
    Mail::assertNotSent(CampaignMail::class);
    $this->travel(2)->hours();
    $this->artisan('campaigns:send-due');
    Mail::assertSent(CampaignMail::class, fn (CampaignMail $m) => $m->hasTo('sipho@example.com'));
});

it('opens the saved campaign after "Save and preview" (Sprint 112: it went to …/new/{id}, a 404)', function () {
    $response = ($this->make)();
    $id = ($this->latest)();
    $response->assertRedirect($this->base.'/'.$id);
    $this->actingAs($this->owner)->get($this->base.'/'.$id)->assertOk();
});

it('lets the owner choose who: by visits, time away and birthday month — still only those who agreed (119.1)', function () {
    $this->ctx->run($this->glow, fn () => app(ContactBook::class)->setBirthday($this->thandi, 3, 14));
    $filters = $this->actingAs($this->owner)->get($this->base.'/new')->inertiaProps('filters');
    expect(array_column($filters, 'key'))->toContain('visits', 'not_seen', 'spent', 'birthday_month')
        ->not->toContain('service', 'product'); // no bookings or shop in this package
    $est = fn (array $rules) => $this->actingAs($this->owner)->getJson($this->base.'/estimate?'.http_build_query(['channel' => 'email', 'segment' => 'custom', 'rules' => $rules]))->json();
    expect($est([['key' => 'not_seen', 'value' => '60']])['recipients'])->toBe(1) // Sipho
        ->and($est([['key' => 'birthday_month', 'value' => '3']])['recipients'])->toBe(1) // Thandi
        ->and($est([['key' => 'birthday_month', 'value' => '3'], ['key' => 'not_seen', 'value' => '60']])['recipients'])->toBe(0) // both: nobody
        ->and($est([['key' => 'visits', 'value' => '1']])['recipients'])->toBe(2); // Lerato visited too, but never agreed

    $this->actingAs($this->owner)->getJson($this->base.'/estimate?channel=email&segment=custom')->assertJsonValidationErrors(['rules' => 'Add at least one rule for who it goes to.']);
    ($this->make)(['segment' => 'custom', 'rules' => [['key' => 'not_seen', 'value' => '60']]])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->get($this->base.'/'.($this->latest)())->assertInertia(fn (Assert $p) => $p->where('estimate.recipients', 1));
});

it('keeps “Choose who” rules under a name to use again (119.2)', function () {
    $this->actingAs($this->owner)->post($this->base.'/audiences', ['name' => 'Not back in 2 months', 'rules' => [['key' => 'not_seen', 'value' => '60']]])
        ->assertSessionHas('status', 'Saved as “Not back in 2 months” — pick it next time under Who.');
    $this->actingAs($this->owner)->post($this->base.'/audiences', ['name' => 'Bad', 'rules' => [['key' => 'nope', 'value' => '1']]])->assertSessionHasErrors('rules.0.key');
    $saved = $this->actingAs($this->owner)->get($this->base.'/new')->inertiaProps('saved');
    expect($saved)->toHaveCount(1)->and($saved[0])->toMatchArray(['name' => 'Not back in 2 months', 'rules' => [['key' => 'not_seen', 'value' => '60']]]);
    $this->actingAs($this->owner)->delete($this->base.'/audiences/'.$saved[0]['id'])->assertSessionHas('status', 'Saved audience removed.');
    expect($this->actingAs($this->owner)->get($this->base.'/new')->inertiaProps('saved'))->toBe([]);
});

it('runs a journey each morning to the customers it fits — once in its quiet period, never to those who didn’t agree (119.3)', function () {
    $journeys = collect($this->actingAs($this->owner)->get($this->base)->inertiaProps('journeys'))->keyBy('key');
    expect($journeys['win_back'])->toMatchArray(['fits' => true, 'on' => false, 'days' => 60])
        ->and($journeys['due_back']['fits'])->toBeFalse(); // no bookings in this package

    $this->actingAs($this->owner)->put($this->base.'/journeys/win_back', ['on' => true, 'channel' => 'email', 'subject' => 'We miss you, {first_name}', 'body' => 'Come back soon!', 'days' => 60])
        ->assertSessionHas('status', 'Win back is on — it sends each morning to the customers it fits.');
    $this->artisan('campaigns:journeys')->expectsOutputToContain('Journeys reached 1 customers.')->assertSuccessful(); // Sipho: away 90 days, agreed
    Mail::assertSent(CampaignMail::class, fn (CampaignMail $m) => $m->hasTo('sipho@example.com'));
    $this->artisan('campaigns:journeys')->expectsOutputToContain('Journeys reached 0 customers.'); // not again so soon
    $this->ctx->run($this->glow, fn () => expect(DB::connection($this->ctx->connectionName())->table('campaigns')->where('segment', 'list')->count())->toBe(1));

    // 119.4: Sipho comes back a few days later — the journey's campaign shows it.
    $this->travel(3)->days();
    $this->ctx->run($this->glow, fn () => app(ContactBook::class)->remember('Sipho Ndlovu', null, 'sipho@example.com', 'order', 'o9', null, 'Order'));
    $this->actingAs($this->owner)->get($this->base)->assertInertia(fn (Assert $p) => $p
        ->where('campaigns', fn ($c) => collect($c)->contains(fn ($x) => ($x['brought']['back'] ?? 0) === 1)));

    $this->actingAs($this->owner)->put($this->base.'/journeys/nope', ['on' => true, 'channel' => 'email', 'subject' => 'x', 'body' => 'x'])->assertNotFound();
    $this->actingAs($this->owner)->put($this->base.'/journeys/win_back', ['on' => false, 'channel' => 'email', 'subject' => 'x', 'body' => 'x'])->assertSessionHas('status', 'Win back is off.');
});

it('asks customers to stay in touch on the business’s own address — an explicit yes, recorded (120.2)', function () {
    $this->actingAs($this->owner)->get($this->base)->assertInertia(fn (Assert $p) => $p->where('consent.agreed', 2)->where('consent.total', 3)
        ->where('consent.link', fn ($l) => str_ends_with((string) $l, '/stay-in-touch')));
    $page = $this->site.'/stay-in-touch';
    $this->get($page)->assertOk()->assertSee('Stay in touch with Glow Salon');
    $this->post($page, ['name' => 'Ayanda', 'phone' => '082 000 0009'])->assertStatus(422)->assertSee('Tick the box to say yes to specials and news.');
    $this->post($page, ['name' => 'Ayanda', 'phone' => '082 000 0009', 'agree' => '1'])->assertOk()->assertSee('Thank you');
    $this->post($page, ['name' => 'Bot', 'email' => 'bot@spam.test', 'agree' => '1', 'website' => 'http://spam'])->assertOk(); // quietly ignored
    $this->actingAs($this->owner)->get($this->base)->assertInertia(fn (Assert $p) => $p->where('consent.agreed', 3)->where('consent.total', 4));
});

it('gives the new-campaign page every prop it draws (125.1: branches had slipped into a comment and the page crashed)', function () {
    $this->actingAs($this->owner)->get($this->base.'/new')->assertInertia(fn (Assert $p) => $p->component('Campaigns::Compose')
        ->has('segments')->has('filters')->has('saved')->has('branches')->where('draft', null));
});

it('holds a new business’s first big campaign for WURK’s check — rejected, it goes back to drafts; approved, it sends (130)', function () {
    config(['wurk.campaigns.review_over' => 2]);
    ($this->make)(['segment' => 'all']);
    $id = ($this->latest)();
    $status = fn () => $this->ctx->run($this->glow, fn () => DB::connection($this->ctx->connectionName())->table('campaigns')->where('id', $id)->value('status'));
    $send = fn () => $this->actingAs($this->owner)->post($this->base."/{$id}/send", ['when' => 'now']);

    $send()->assertSessionHas('status', fn (string $s) => str_starts_with($s, 'This is your first big campaign, so WURK checks it'));
    expect($status())->toBe('review');
    Mail::assertNotSent(CampaignMail::class, fn (CampaignMail $m) => $m->hasTo('thandi@example.com'));
    $flag = DB::table('trust_flags')->where('kind', 'campaign_review')->sole();
    expect($flag->summary)->toContain('Glow Salon: email to 2 customers')->and($flag->subject_id)->toBe($id);
    $send()->assertSessionHas('status', fn (string $s) => str_starts_with($s, 'This is your first big campaign')); // pressing again changes nothing
    expect(DB::table('trust_flags')->count())->toBe(1);

    $hq = $this->staffWithRole('super-admin', 'admin@wurk.co.za');
    $this->actingAs($hq)->get($this->admin('/trust'))->assertInertia(fn (Assert $p) => $p->component('Security::Trust')->where('open', 1)
        ->where('flags.0.business.name', 'Glow Salon')->where('flags.0.details.message', fn (string $m) => str_contains($m, 'Subject: We miss you')));
    $this->actingAs($hq)->post($this->admin('/trust/'.$flag->id), ['decision' => 'rejected'])->assertSessionHas('status', 'Rejected — the campaign is back in the business’s drafts and won’t send.');
    expect($status())->toBe('draft');

    $send()->assertSessionHas('status', fn (string $s) => str_starts_with($s, 'This is your first big campaign'));
    $again = DB::table('trust_flags')->where('status', 'open')->sole();
    $this->actingAs($this->owner)->post($this->admin('/trust/'.$again->id), ['decision' => 'approved'])->assertForbidden(); // not WURK staff
    $this->actingAs($hq)->post($this->admin('/trust/'.$again->id), ['decision' => 'approved'])->assertSessionHas('status', 'Approved — the campaign is sending now.');
    expect($status())->toBe('sent');
    Mail::assertSent(CampaignMail::class, fn (CampaignMail $m) => $m->hasTo('thandi@example.com'));

    ($this->make)(['segment' => 'all', 'name' => 'Spring']); // it has sent a big one before: straight out
    $spring = $this->ctx->run($this->glow, fn () => (string) DB::connection($this->ctx->connectionName())->table('campaigns')->where('name', 'Spring')->value('id'));
    $this->actingAs($this->owner)->post($this->base.'/'.$spring.'/send', ['when' => 'now'])->assertSessionHasNoErrors()->assertSessionHas('status', fn (?string $s) => str_starts_with((string) $s, 'Sending to 2'));
});
