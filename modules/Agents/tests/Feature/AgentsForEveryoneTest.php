<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\FakeOtpChannel;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Agents\Mail\AgentApprovedMail;
use Wurk\Agents\Mail\AgentTeamJoinedMail;
use Wurk\Agents\Models\Agent;
use Wurk\Agents\Models\AgentPost;
use Wurk\Agents\Support\AgentRoster;
use Wurk\Identity\Models\Identity;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Models\Tenant;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

beforeEach(function () {
    $this->useFakeOtpChannel();
    $this->createShards(1);
    $this->package = app(PackageCatalog::class)->create([
        'key' => 'starter', 'name' => 'Starter', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 29900, 'yearly_price_cents' => 299000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 3,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 100, 'referral_max_levels' => 7,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'chatbot', 'loyalty', 'reviews', 'money', 'shifts', 'customer-portal', 'reports'],
    ], null);
    $this->ayanda = app(AgentRoster::class)->create('ayanda@example.com', 'Ayanda', 'Agent', null, null);
    $this->bongi = app(AgentRoster::class)->create('bongi@example.com', 'Bongi', 'Agent', null, null);
    $this->root = 'http://'.config('wurk.domains.root');
    // The real signup wizard (as in the Onboarding tests).
    $this->signUp = function (string $contact, string $handle) {
        $app = fn (string $path) => 'http://'.config('wurk.domains.app').$path;
        $this->post($app('/signup/details'), ['first_name' => 'Thandi', 'last_name' => 'Mokoena', 'email' => $contact, 'phone_code' => '+27', 'phone' => signupPhone($contact), 'country' => 'ZA', 'password' => 'sunny days in durban'])->assertSessionHasNoErrors();
        $this->post($app('/signup/verify'), signupCodes($contact))->assertSessionHasNoErrors();
        $this->post($app('/signup/business'), ['business_name' => 'Glow Salon', 'handle' => $handle])->assertSessionHasNoErrors();
        $this->post($app('/signup/complete'), ['package_id' => $this->package->id, 'period' => 'monthly'])->assertRedirect();

        return Tenant::query()->where('handle', $handle)->sole()->id;
    };
});

/* Sprint 132 "Agents for everyone": owners are agents, anyone can join, teams, 10 levels, the post library. */

it('makes every new business owner an agent, under the agent whose link brought them, and tells that agent', function () {
    Mail::fake();
    $this->withUnencryptedCookie('wurk_agent', $this->ayanda->code);
    $tenant = ($this->signUp)('thandi@glow.co.za', 'glow-salon');
    $owner = (string) DB::table('identities')->where('email', 'thandi@glow.co.za')->value('id');
    $agent = Agent::query()->where('identity_id', $owner)->sole();
    expect($agent->sponsor_id)->toBe($this->ayanda->id)->and($agent->source)->toBe('owner')->and($agent->status)->toBe('active')
        ->and(DB::table('agent_businesses')->where('tenant_id', $tenant)->value('agent_id'))->toBe($this->ayanda->id);
    Mail::assertQueued(AgentTeamJoinedMail::class, fn (AgentTeamJoinedMail $m) => $m->hasTo('ayanda@example.com') && $m->newcomer === 'Thandi Mokoena');

    // "Earn with WURK" in the owner's menu opens their agent area.
    $this->actingAs(Identity::query()->findOrFail($owner));
    $nav = collect($this->get($this->app('/glow-salon'))->viewData('page')['props']['navigation']);
    expect($nav->firstWhere('label', 'Earn with WURK')['href'] ?? null)->toBe('/agent');
    $this->get($this->app('/agent'))->assertOk();
});

it('enrols the owners of businesses already on WURK, once', function () {
    $biz = $this->createTenant('kasi-threads', name: 'Kasi Threads');
    $p = $this->person();
    $this->member($p, $biz);
    app(TenantContext::class)->run($biz, fn () => app(Team::class)->add($p->id, 'Lerato', 'owner'));
    Agent::query()->where('identity_id', $p->id)->delete(); // as before Sprint 132
    $this->artisan('agents:enrol-owners')->expectsOutputToContain('1 business owners are now agents.')->assertSuccessful();
    $this->artisan('agents:enrol-owners')->expectsOutputToContain('0 business owners are now agents.');
    expect(Agent::query()->where('identity_id', $p->id)->value('source'))->toBe('owner');
});

it('lets anyone join from an agent’s recruit link with an email and a mobile, waiting for HQ’s approval', function () {
    Mail::fake();
    $this->get("{$this->root}/a/{$this->ayanda->code}/join")->assertRedirect('https://'.config('wurk.domains.app').'/agent/join?ref='.$this->ayanda->code);
    $this->get($this->app('/agent/join?ref='.$this->ayanda->code))->assertInertia(fn (Assert $p) => $p->component('Agents::Join')
        ->where('sponsor.name', 'Ayanda Agent')->where('step', 'details')->where('approval', true)->where('signedIn', false));

    $this->post($this->app('/agent/join/details'), ['first_name' => 'Sizwe', 'last_name' => 'Dube', 'email' => 'ayanda@example.com', 'phone_code' => '+27', 'phone' => '0821110000', 'password' => 'sunny days in durban'])
        ->assertSessionHasErrors(['email' => 'You already have a WURK account with this email. Sign in, then join in one tap.']);
    $this->post($this->app('/agent/join/details'), ['first_name' => 'Sizwe', 'last_name' => 'Dube', 'email' => 'sizwe@example.com', 'phone_code' => '+27', 'phone' => '082 111 0000', 'password' => 'sunny days in durban'])->assertSessionHasNoErrors();
    $this->post($this->app('/agent/join/verify'), ['code' => FakeOtpChannel::$codes['sizwe@example.com'], 'phone_code' => '000000'])->assertSessionHasErrors('phone_code');
    $this->post($this->app('/agent/join/verify'), ['phone_code' => FakeOtpChannel::$codes['+27821110000']])->assertRedirect();

    $sizwe = Identity::query()->where('email', 'sizwe@example.com')->sole();
    $this->assertAuthenticatedAs($sizwe);
    expect($sizwe->phone)->toBe('+27821110000')->and($sizwe->phone_verified_at)->not->toBeNull();
    $agent = Agent::query()->where('identity_id', $sizwe->id)->sole();
    expect($agent->sponsor_id)->toBe($this->ayanda->id)->and($agent->status)->toBe('pending')->and($agent->source)->toBe('joined');
    $this->get("{$this->root}/a/{$agent->code}")->assertRedirect('/'); // a pending agent's link credits nobody yet
    $this->get($this->app('/agent'))->assertInertia(fn (Assert $p) => $p->where('status', 'pending'));

    // HQ approves: the link works and they're emailed.
    $hq = $this->staffWithRole('super-admin', 'admin@wurk.co.za');
    $this->actingAs($hq)->get($this->admin('/agents'))->assertInertia(fn (Assert $p) => $p->where('pending', 1));
    $this->actingAs($hq)->post($this->admin("/agents/{$agent->id}/approve"))->assertSessionHas('status', 'Approved — their link works now, and they’ve been emailed.');
    expect($agent->refresh()->status)->toBe('active');
    Mail::assertQueued(AgentApprovedMail::class, fn ($m) => $m->hasTo('sizwe@example.com'));

    // Ayanda's team tree shows Sizwe under her.
    $this->actingAs(Identity::query()->findOrFail($this->ayanda->identity_id))->get($this->app('/agent/team'))
        ->assertInertia(fn (Assert $p) => $p->where('self', $this->ayanda->id)->where('team.0.name', 'Sizwe Dube')->where('team.0.sponsor_id', $this->ayanda->id));
});

it('lets someone already on WURK join in one tap, straight away when HQ switches approval off', function () {
    $hq = $this->staffWithRole('super-admin', 'admin@wurk.co.za');
    $this->actingAs($hq)->put($this->admin('/agents-joining'), ['approve' => false])->assertSessionHas('status', 'New agents can start straight away.');
    $p = $this->person();
    $this->actingAs($p)->get($this->app('/agent/join'))->assertInertia(fn (Assert $page) => $page->where('signedIn', true)->where('approval', false));
    $this->actingAs($p)->post($this->app('/agent/join'))->assertRedirect('/agent');
    expect(Agent::query()->where('identity_id', $p->id)->value('status'))->toBe('active');
    $this->actingAs($p)->get($this->app('/agent/join'))->assertRedirect('/agent'); // already an agent
});

it('gives HQ a post library that every agent shares with their own link, and counts the clicks', function () {
    Storage::fake('public');
    $hq = $this->staffWithRole('super-admin', 'admin@wurk.co.za');
    $this->actingAs($hq)->post($this->admin('/agents/posts'), ['title' => 'Get online', 'caption' => 'Your business online in a day: {link}', 'audience' => 'businesses', 'published' => true])
        ->assertSessionHasErrors(['image' => 'Add an image — posts with a picture get far more clicks.']);
    $this->actingAs($hq)->post($this->admin('/agents/posts'), ['title' => 'Get online', 'caption' => 'Your business online in a day: {link}', 'audience' => 'businesses', 'published' => true,
        'image' => UploadedFile::fake()->image('post.jpg', 1080, 1080)])->assertSessionHas('status', 'Post added — agents can share it now.');
    $post = AgentPost::query()->sole();
    Storage::disk('public')->assertExists((string) $post->image_path);

    $link = route('agents.link', ['code' => $this->ayanda->code]).'?p='.$post->id;
    $this->get("{$this->root}/a/{$this->ayanda->code}?p={$post->id}");
    $this->get("{$this->root}/a/{$this->ayanda->code}?p={$post->id}");
    $this->actingAs(Identity::query()->findOrFail($this->ayanda->identity_id))->get($this->app('/agent/kit'))
        ->assertInertia(fn (Assert $p) => $p->where('posts.0.caption', 'Your business online in a day: '.$link)->where('posts.0.clicks', 2)->where('clicks', 2)
            ->where('posts.0.share.whatsapp', 'https://wa.me/?text='.rawurlencode('Your business online in a day: '.$link))
            ->where('recruit', route('agents.recruit', ['code' => $this->ayanda->code])));
    $this->actingAs($hq)->get($this->admin('/agents/posts'))->assertInertia(fn (Assert $p) => $p->where('posts.0.clicks', 2));
    $this->actingAs($hq)->delete($this->admin("/agents/posts/{$post->id}"))->assertSessionHas('status', 'Post deleted.');
    expect(DB::table('agent_post_clicks')->whereNotNull('post_id')->count())->toBe(0);
});

it('pays commission up to 10 levels above the business’s agent', function () {
    $admin = $this->staffWithRole('super-admin', 'admin@wurk.co.za');
    $this->actingAs($admin)->put($this->admin('/agents/commission'), ['level_bp' => array_fill(0, 11, 100)])->assertSessionHasNoErrors();
    $this->actingAs($admin)->get($this->admin('/agents/commission'))->assertInertia(fn (Assert $p) => $p->where('maxLevels', 10)->where('levelBp', array_fill(0, 11, 100)));
});
