<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Agents\Models\Agent;
use Wurk\Agents\Models\AgentPost;
use Wurk\Agents\Support\AgentLibrary;
use Wurk\Agents\Support\AgentRoster;
use Wurk\Identity\Models\Identity;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Tenancy\Models\Tenant;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 134b/c "Share & Earn": the post library (8 tabs, industries, drawn pictures, reply prompts), sign-ups per post,
   Local spotlight with the owner's OK, and the hub's Who joined, Network levels, Leaderboard and Overview. */

beforeEach(function () {
    Mail::fake();
    $this->useFakeOtpChannel();
    $this->createShards(1);
    $this->package = app(PackageCatalog::class)->create([
        'key' => 'starter', 'name' => 'Starter', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 29900, 'yearly_price_cents' => 299000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 3,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 100, 'referral_max_levels' => 7,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website'],
    ], null);
    $this->ayanda = app(AgentRoster::class)->create('ayanda@example.com', 'Ayanda Grace', 'Mokoena', null, null);
    $this->root = 'http://'.config('wurk.domains.root');
    $this->signUp = function (string $contact, string $handle) {
        $app = fn (string $path) => 'http://'.config('wurk.domains.app').$path;
        $this->post($app('/signup/details'), ['first_name' => 'Thandi', 'last_name' => 'Mokoena', 'email' => $contact, 'phone_code' => '+27', 'phone' => signupPhone($contact), 'country' => 'ZA', 'password' => 'sunny days in durban'])->assertSessionHasNoErrors();
        $this->post($app('/signup/verify'), signupCodes($contact))->assertSessionHasNoErrors();
        $this->post($app('/signup/business'), ['business_name' => 'Glow Salon', 'handle' => $handle])->assertSessionHasNoErrors();
        $this->post($app('/signup/complete'), ['package_id' => $this->package->id, 'period' => 'monthly'])->assertRedirect();

        return Tenant::query()->where('handle', $handle)->sole()->id;
    };
    $this->asAyanda = fn () => $this->actingAs(Identity::query()->findOrFail($this->ayanda->identity_id));
});

it('ships a library of 90 hook posts in 7 tabs, adds them once, and never brings back one HQ deleted', function () {
    $posts = AgentLibrary::posts();
    expect($posts)->toHaveCount(90)
        ->and(array_count_values(array_column($posts, 'tab')))->toBe(['agents' => 10, 'business' => 12, 'industry' => 30, 'questions' => 10, 'tips' => 10, 'myths' => 8, 'moments' => 10])
        ->and(array_unique(array_column($posts, 'k')))->toHaveCount(90);
    $groups = AgentLibrary::industries()['groups'];
    $words = AgentLibrary::industries()['words'];
    expect($groups)->toHaveCount(10)->and($words)->toHaveCount(26);
    foreach ($posts as $p) {
        // every post is a hook: a link in the caption and a reply it asks for
        expect($p['cap'])->toContain('{link}')->and($p['reply'])->not->toBe('')
            ->and(in_array($p['lay'], AgentLibrary::LAYOUTS, true))->toBeTrue()->and(in_array($p['th'], AgentLibrary::THEMES, true))->toBeTrue();
        if (isset($p['ph'])) {
            expect(file_exists(public_path("images/share/{$p['ph']}.jpg")))->toBeTrue("photo {$p['ph']} for {$p['k']}");
        }
        if ($p['tab'] === 'industry') {
            expect($groups)->toHaveKey($p['group']);
            foreach ($p['ind'] as $i) {
                expect($words)->toHaveKey($i);
            }
        }
    }

    $this->artisan('agents:library')->expectsOutputToContain('90 new posts added')->assertSuccessful();
    $this->artisan('agents:library')->expectsOutputToContain('up to date')->assertSuccessful();
    expect(AgentPost::query()->count())->toBe(90)->and(AgentPost::query()->where('tab', 'agents')->where('audience', 'agents')->count())->toBe(10);

    $hq = $this->staffWithRole('super-admin', 'admin@wurk.co.za');
    $gone = AgentPost::query()->where('seed_key', 'q-book-haircut')->sole();
    $this->actingAs($hq)->delete($this->admin("/agents/posts/{$gone->id}"))->assertSessionHas('status', 'Post deleted.');
    $this->artisan('agents:library')->assertSuccessful();
    expect(AgentPost::query()->where('seed_key', 'q-book-haircut')->exists())->toBeFalse();

    // HQ can move a library post to another tab and change its reply prompt, without a picture.
    $tip = AgentPost::query()->where('seed_key', 'tip-reviews')->sole();
    $this->actingAs($hq)->post($this->admin("/agents/posts/{$tip->id}"), ['title' => $tip->title, 'caption' => $tip->caption, 'tab' => 'business', 'reply' => 'Comment STARS', 'published' => true])->assertSessionHas('status', 'Saved.');
    expect($tip->refresh()->tab)->toBe('business')->and($tip->reply)->toBe('Comment STARS')->and($tip->design['layout'])->toBe('list');
    $this->actingAs($hq)->get($this->admin('/agents/posts'))->assertInertia(fn (Assert $p) => $p->has('posts', 89)->where('posts.0.library', true)->has('groups', 10));
});

it('gives each agent the library with their own link in every caption and picture, by tab and industry', function () {
    $this->artisan('agents:library')->assertSuccessful();
    $agentPost = AgentPost::query()->where('seed_key', 'agent-salon-sleeps')->sole();
    $burger = AgentPost::query()->where('seed_key', 'ind-burger-site')->sole();
    ($this->asAyanda)()->get($this->app('/agent/kit'))->assertInertia(fn (Assert $p) => $p->component('Agents::Agent/Kit')
        ->has('posts', 90)->has('groups', 10)->has('words', 26)
        ->where('posts.0.tab', 'agents')->where('posts.0.reply', 'Comment ME')->where('posts.0.design.layout', 'photo')->where('posts.0.design.photo', 'braids')
        ->where('posts.0.link', route('agents.recruit', ['code' => $this->ayanda->code]).'?p='.$agentPost->id) // agents posts grow the team
        ->where('posts.0.caption', fn (string $c) => str_ends_with($c, route('agents.recruit', ['code' => $this->ayanda->code]).'?p='.$agentPost->id))
        ->where('posts.'.(collect(AgentLibrary::posts())->search(fn ($x) => $x['k'] === 'ind-burger-site')).'.group', 'food')
        ->where('mine', []));
    $this->get("{$this->root}/a/{$this->ayanda->code}?p={$burger->id}")->assertRedirect('/');
    ($this->asAyanda)()->get($this->app('/agent/kit'))->assertInertia(fn (Assert $p) => $p->where('clicks', 1));
});

it('counts the businesses and team members each post brought, and lists them under Who joined', function () {
    $this->artisan('agents:library')->assertSuccessful();
    $post = AgentPost::query()->where('seed_key', 'biz-24-7')->sole();
    $recruit = AgentPost::query()->where('seed_key', 'agent-ten-levels')->sole();

    // A business owner follows the post's link and signs up.
    $click = $this->get("{$this->root}/a/{$this->ayanda->code}?p={$post->id}");
    $click->assertCookie('wurk_agent_post', $post->id, false);
    $this->withUnencryptedCookie('wurk_agent', $this->ayanda->code)->withUnencryptedCookie('wurk_agent_post', $post->id);
    $tenant = ($this->signUp)('thandi@glow.co.za', 'glow-salon');
    expect(DB::table('agent_businesses')->where('tenant_id', $tenant)->value('post_id'))->toBe($post->id);
    auth()->logout();

    // Someone joins the team from the recruit post.
    $this->get("{$this->root}/a/{$this->ayanda->code}/join?p={$recruit->id}")
        ->assertRedirect('https://'.config('wurk.domains.app').'/agent/join?ref='.$this->ayanda->code.'&p='.$recruit->id);
    $this->get($this->app('/agent/join?ref='.$this->ayanda->code.'&p='.$recruit->id))->assertOk();
    $this->actingAs($this->person(['first_name' => 'Sizwe', 'last_name' => 'Dube', 'email' => 'sizwe@example.com', 'phone' => '+27820000001']))->post($this->app('/agent/join'))->assertRedirect('/agent');
    $new = Agent::query()->where('sponsor_id', $this->ayanda->id)->where('source', 'joined')->sole();
    expect($new->via_post_id)->toBe($recruit->id);

    ($this->asAyanda)()->get($this->app('/agent/joined'))->assertInertia(fn (Assert $p) => $p->component('Agents::Agent/Joined')
        ->where('rows', fn ($rows) => collect($rows)->contains(fn ($r) => $r['kind'] === 'business' && $r['name'] === 'Glow Salon' && $r['post'] === $post->title)
            && collect($rows)->contains(fn ($r) => $r['kind'] === 'agent' && $r['post'] === $recruit->title)));
    ($this->asAyanda)()->get($this->app('/agent/kit'))->assertInertia(fn (Assert $p) => $p
        ->where('posts', fn ($posts) => collect($posts)->firstWhere('id', $post->id)['joined'] === 1 && collect($posts)->firstWhere('id', $recruit->id)['joined'] === 1));

    // The overview: sharing figures and today's post; the leaderboard: Ayanda first, name shortened.
    ($this->asAyanda)()->get($this->app('/agent'))->assertInertia(fn (Assert $p) => $p->where('sharing.businesses', 1)->where('sharing.team', 2)->where('sharing.clicks', 2)
        ->where('today.whatsapp', fn (string $w) => str_starts_with($w, 'https://wa.me/?text=')));
    ($this->asAyanda)()->get($this->app('/agent/leaderboard'))->assertInertia(fn (Assert $p) => $p->component('Agents::Agent/Leaderboard')
        ->where('top.0.name', 'Ayanda M.')->where('top.0.businesses', 1)->where('top.0.team', 2)->where('top.0.me', true)->where('me.rank', 1));
    ($this->asAyanda)()->get($this->app('/agent/team'))->assertInertia(fn (Assert $p) => $p->where('levels.0.level', 0)->where('levels.0.businesses', 1)
        ->where('levels.1.level', 1)->where('levels.1.people', 2)); // the owner who signed up and the new agent
    $hq = $this->staffWithRole('super-admin', 'admin@wurk.co.za');
    $this->actingAs($hq)->get($this->admin('/agents/posts'))->assertInertia(fn (Assert $p) => $p
        ->where('posts', fn ($posts) => collect($posts)->firstWhere('id', $post->id)['joined'] === 1));
});

it('puts a business in Local spotlight only when its owner says yes', function () {
    $this->withUnencryptedCookie('wurk_agent', $this->ayanda->code);
    $tenant = ($this->signUp)('thandi@glow.co.za', 'glow-salon');
    $owner = Identity::query()->where('email', 'thandi@glow.co.za')->sole();
    $spot = fn () => collect(($this->asAyanda)()->get($this->app('/agent/kit'))->viewData('page')['props']['posts'])->where('tab', 'spotlight')->values();
    expect($spot())->toHaveCount(0);

    // Someone who doesn't own it can't say yes for it.
    ($this->asAyanda)()->post($this->app('/agent/spotlight'), ['tenant' => $tenant, 'allowed' => true])->assertForbidden();

    $this->actingAs($owner)->get($this->app('/agent/kit'))->assertInertia(fn (Assert $p) => $p->where('mine.0.name', 'Glow Salon')->where('mine.0.allowed', false));
    $this->actingAs($owner)->post($this->app('/agent/spotlight'), ['tenant' => $tenant, 'allowed' => true])
        ->assertSessionHas('status', 'Your business is in Local spotlight — agents can share it now.');
    $posts = $spot();
    expect($posts)->toHaveCount(1)->and($posts[0]['design']['layout'])->toBe('spotlight')->and($posts[0]['design']['site'])->toBe('glow-salon.'.config('wurk.domains.root'))
        ->and($posts[0]['caption'])->toContain('Glow Salon')->toContain('https://glow-salon.'.config('wurk.domains.root'));

    $this->actingAs($owner)->post($this->app('/agent/spotlight'), ['tenant' => $tenant, 'allowed' => false])->assertSessionHas('status', 'Your business is out of Local spotlight.');
    expect($spot())->toHaveCount(0);
});
