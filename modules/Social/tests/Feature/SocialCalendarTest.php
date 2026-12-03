<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Ai\Contracts\Ai;
use Wurk\Messaging\Support\ProviderSettings;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Platform\Contracts\SitePhotos;
use Wurk\Social\Models\SocialAccount;
use Wurk\Social\Models\SocialPost;
use Wurk\Social\Support\Calendar;
use Wurk\Tenancy\Contracts\TenantContext;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 33: the social media calendar — planned by WURK AI, approved by the owner, published on time to Facebook and Instagram. */

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-04-20 08:00', 'Africa/Johannesburg'));
    app(ProviderSettings::class)->save('social.meta', 'meta', ['app_id' => 'app1', 'app_secret' => 'shh'], [], true, null);
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $package = app(PackageCatalog::class)->create(['key' => 'grow', 'name' => 'Grow', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 2,
        'monthly_price_cents' => 60783, 'yearly_price_cents' => 607826, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 0, 'multi_branch' => false, 'max_branches' => 1,
        'custom_domain' => true, 'monthly_credits' => 0, 'referral_max_levels' => 7, 'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'marketing', 'ai-posts', 'social']], null);
    app(Catalog::class)->subscribe($this->glow->id, $package->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $this->owner = $this->person();
    $this->member($this->owner, $this->glow);
    $this->in = fn (callable $fn) => app(TenantContext::class)->run($this->glow, $fn);
    ($this->in)(fn () => app(Team::class)->add($this->owner->id, 'Owner', 'owner'));
    app()->instance(SitePhotos::class, new class implements SitePhotos
    {
        public function list(int $limit = 60): array
        {
            return [['url' => 'https://cdn.wurk.test/braids.jpg', 'alt' => 'Knotless braids'], ['url' => 'https://cdn.wurk.test/chair.jpg', 'alt' => 'Our chair']];
        }
    });
    $this->aiAnswer = json_encode([
        ['day' => 9, 'time' => '09:30', 'kind' => 'post', 'caption' => 'Spoil Mom this Mother’s Day 💐 Book her a wash and blow. #MothersDay', 'photo' => 1, 'image_idea' => ''],
        ['day' => 12, 'time' => '12:00', 'kind' => 'post', 'caption' => 'Tip: <b>sleep</b> on a silk scarf to keep braids neat.', 'photo' => null, 'image_idea' => 'A silk scarf on a pillow'],
        ['day' => 15, 'time' => '18:00', 'kind' => 'reel', 'caption' => 'Shots: before, during, after a knotless set.', 'photo' => 0, 'image_idea' => ''],
        ['day' => 40, 'time' => '09:00', 'kind' => 'post', 'caption' => 'Bad day', 'photo' => null],
        ['day' => 3, 'time' => '09:00', 'kind' => 'post', 'caption' => '', 'photo' => null],
        ['day' => 20, 'time' => '10:00', 'kind' => 'post', 'caption' => 'Photo number that doesn’t exist', 'photo' => 9],
    ]);
    $ai = Mockery::mock(Ai::class);
    $ai->shouldReceive('run')->andReturnUsing(function (string $task, string $system, string $prompt) {
        $this->prompt = $prompt;

        return 'Here: '.$this->aiAnswer;
    });
    app()->instance(Ai::class, $ai);
    $this->notified = [];
    $push = Mockery::mock(PushNotifications::class);
    $push->shouldReceive('notify')->andReturnUsing(function (...$a) {
        $this->notified[] = $a[1];
    });
    app()->instance(PushNotifications::class, $push);
});

it('knows South Africa’s calendar', function () {
    expect(Calendar::occasions(CarbonImmutable::parse('2027-05-01')))->toMatchArray([1 => 'Workers’ Day', 9 => 'Mother’s Day'])
        ->and(Calendar::occasions(CarbonImmutable::parse('2027-09-01'))[24])->toBe('Heritage Day');
});

it('plans a month from the business’s photos and the calendar: drafts to check, never a broken or past post', function () {
    $this->actingAs($this->owner)->post($this->app('/glow-salon/social/plan-month'), ['month' => '2027-05'])->assertSessionHas('status');
    expect($this->prompt)->toContain('Mother’s Day')->toContain('0: Knotless braids');

    $posts = ($this->in)(fn () => SocialPost::query()->orderBy('scheduled_at')->get()->map(fn (SocialPost $p) => (object) [...$p->only(['id', 'image_url', 'channels', 'caption', 'image_idea', 'kind', 'status']),
        'at' => $p->scheduled_at->copy()->timezone('Africa/Johannesburg')->format('Y-m-d H:i')]));
    expect($posts)->toHaveCount(4)
        ->and($posts[0]->at)->toBe('2027-05-09 09:30')
        ->and($posts[0]->image_url)->toBe('https://cdn.wurk.test/chair.jpg')->and($posts[0]->channels)->toBe(['facebook', 'instagram'])
        ->and($posts[1]->channels)->toBe(['facebook'])->and($posts[1]->caption)->not->toContain('<b>')->and($posts[1]->image_idea)->toBe('A silk scarf on a pillow')
        ->and($posts[2]->kind)->toBe('reel')
        ->and($posts->pluck('status')->unique()->all())->toBe(['draft']);

    // Planning again replaces drafts, keeps approved posts; trusted plans arrive approved (reel ideas stay with the owner).
    ($this->in)(fn () => SocialPost::query()->whereKey($posts[0]->id)->update(['status' => 'approved']));
    ($this->in)(fn () => app(Calendar::class)->savePlan(['tone' => 'fun', 'goals' => '', 'per_week' => 3, 'auto_approve' => true], null));
    $this->actingAs($this->owner)->post($this->app('/glow-salon/social/plan-month'), ['month' => '2027-05']);
    $again = ($this->in)(fn () => SocialPost::query()->get());
    expect($again)->toHaveCount(5)->and($again->where('kind', 'reel')->first()->status)->toBe('draft')
        ->and($again->where('kind', 'post')->pluck('status')->unique()->values()->all())->toBe(['approved']);
});

it('lets the owner change, approve, hold back and delete posts — Instagram only with a photo', function () {
    $post = ($this->in)(fn () => SocialPost::query()->create(['scheduled_at' => now()->addDays(3), 'channels' => ['facebook'], 'caption' => 'Hello', 'status' => 'draft']));
    $url = $this->app('/glow-salon/social/posts/'.$post->id);
    $this->actingAs($this->owner)->put($url, ['caption' => 'Hi', 'at' => now()->addDays(3)->toIso8601String(), 'image_url' => null, 'channels' => ['facebook', 'instagram']])
        ->assertSessionHasErrors('channels');
    $this->actingAs($this->owner)->put($url, ['caption' => 'Hi', 'at' => now()->subHour()->toIso8601String(), 'image_url' => null, 'channels' => ['facebook']])
        ->assertSessionHasErrors('at');
    $this->actingAs($this->owner)->put($url, ['caption' => 'Hi <i>there</i>', 'at' => now()->addDays(2)->toIso8601String(), 'image_url' => 'https://cdn.wurk.test/braids.jpg', 'channels' => ['facebook', 'instagram']])
        ->assertSessionHas('status');
    $this->actingAs($this->owner)->post($url.'/approve')->assertSessionHas('status');
    expect(($this->in)(fn () => $post->fresh()))->status->toBe('approved')->caption->toBe('Hi there');
    $this->actingAs($this->owner)->post($url.'/unapprove');
    expect(($this->in)(fn () => $post->fresh()->status))->toBe('draft');
    $this->actingAs($this->owner)->delete($url);
    expect(($this->in)(fn () => SocialPost::query()->count()))->toBe(0);
});

it('connects the owner’s own Facebook Page and its Instagram, through a state only this session can use', function () {
    Http::fake(fn (HttpRequest $r) => match (true) {
        str_contains($r->url(), 'oauth/access_token') => Http::response(['access_token' => 'user-token']),
        str_contains($r->url(), 'me/accounts') => Http::response(['data' => [['id' => '111', 'name' => 'Glow Salon', 'access_token' => 'page-token',
            'instagram_business_account' => ['id' => '999', 'username' => 'glowsalon']]]]),
        default => Http::response([], 500),
    });
    $go = $this->actingAs($this->owner)->get($this->app('/glow-salon/social/connect'));
    expect($go->headers->get('Location'))->toContain('facebook.com/v23.0/dialog/oauth')->toContain('instagram_content_publish');
    parse_str((string) parse_url((string) $go->headers->get('Location'), PHP_URL_QUERY), $q);
    $this->actingAs($this->owner)->get($this->app('/oauth/social/callback?code=c&state='.urlencode((string) $q['state'])))->assertRedirect('/glow-salon/social');

    $r = $this->actingAs($this->owner)->get($this->app('/glow-salon/social'));
    $r->assertInertia(fn (Assert $p) => $p->component('Social::Calendar')
        ->where('choosePages.0', ['id' => '111', 'name' => 'Glow Salon', 'instagram' => 'glowsalon']));
    $this->actingAs($this->owner)->post($this->app('/glow-salon/social/choose'), ['page' => '111'])->assertSessionHas('status');
    $a = ($this->in)(fn () => SocialAccount::query()->findOrFail($this->glow->id));
    expect($a->page_token)->toBe('page-token')->and($a->getRawOriginal('page_token'))->not->toBe('page-token')->and($a->ig_user_id)->toBe('999');

    $forged = Crypt::encryptString((string) json_encode(['tenant' => $this->glow->id, 'nonce' => 'x', 'exp' => now()->addMinute()->getTimestamp()]));
    $this->actingAs($this->owner)->get($this->app('/oauth/social/callback?code=c&state='.urlencode($forged)))->assertForbidden();
});

it('publishes approved posts when due to Facebook and Instagram, and tells the owner when one fails', function () {
    $calls = [];
    Http::fake(function (HttpRequest $r) use (&$calls) {
        $calls[] = [$r->url(), $r->data()];

        return match (true) {
            str_contains($r->url(), '111/photos') => Http::response(['id' => 'p1', 'post_id' => '111_p1']),
            str_contains($r->url(), '111/feed') => Http::response(['error' => ['message' => 'Page token expired']], 400),
            str_contains($r->url(), '999/media_publish') => Http::response(['id' => 'ig1']),
            str_contains($r->url(), '999/media') => Http::response(['id' => 'container1']),
            default => Http::response([], 500),
        };
    });
    ($this->in)(function () {
        SocialAccount::query()->create(['tenant_id' => $this->glow->id, 'page_id' => '111', 'page_name' => 'Glow', 'page_token' => 'pt', 'ig_user_id' => '999', 'ig_username' => 'glowsalon']);
        SocialPost::query()->create(['scheduled_at' => now()->subMinute(), 'channels' => ['facebook', 'instagram'], 'caption' => 'Braids!', 'image_url' => 'https://cdn.wurk.test/braids.jpg', 'status' => 'approved']);
        SocialPost::query()->create(['scheduled_at' => now()->subMinute(), 'channels' => ['facebook'], 'caption' => 'Text only', 'status' => 'approved']);
        SocialPost::query()->create(['scheduled_at' => now()->addHour(), 'channels' => ['facebook'], 'caption' => 'Later', 'status' => 'approved']);
        SocialPost::query()->create(['scheduled_at' => now()->subMinute(), 'channels' => ['facebook'], 'caption' => 'Not approved', 'status' => 'draft']);
    });

    $this->artisan('social:publish')->expectsOutputToContain('Published 1, failed 1')->assertSuccessful();
    $posts = ($this->in)(fn () => SocialPost::query()->get()->keyBy('caption'));
    expect($posts['Braids!']->status)->toBe('published')->and($posts['Braids!']->results)->toBe(['facebook' => ['id' => '111_p1'], 'instagram' => ['id' => 'ig1']])
        ->and($posts['Text only']->status)->toBe('failed')->and($posts['Text only']->results['facebook']['error'])->toBe('Page token expired')
        ->and($posts['Later']->status)->toBe('approved')->and($posts['Not approved']->status)->toBe('draft')
        ->and($this->notified)->toBe(['A social post didn’t go out']);
    expect(collect($calls)->first(fn ($c) => str_contains($c[0], '999/media') && ! str_contains($c[0], 'publish'))[1])
        ->toMatchArray(['image_url' => 'https://cdn.wurk.test/braids.jpg', 'caption' => 'Braids!']);
});

it('is part of the marketing features: hidden without them', function () {
    $other = $this->createTenant('plain-co', name: 'Plain Co');
    $owner = $this->person(['email' => 'plain@co.za', 'phone' => '+27820000001']);
    $this->member($owner, $other);
    app(TenantContext::class)->run($other, fn () => app(Team::class)->add($owner->id, 'Owner', 'owner'));
    $start = app(PackageCatalog::class)->create(['key' => 'start', 'name' => 'Start', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 26000, 'yearly_price_cents' => 260000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 0, 'multi_branch' => false, 'max_branches' => 1,
        'custom_domain' => true, 'monthly_credits' => 0, 'referral_max_levels' => 7, 'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'ai-posts']], null);
    app(Catalog::class)->subscribe($other->id, $start->id, 'monthly', allowTrial: false);
    app(Catalog::class)->markPaid($other->id, now(), now()->addMonth());
    app(Entitlements::class)->flush();
    $this->actingAs($owner)->get($this->app('/plain-co/social'))->assertForbidden();
});
