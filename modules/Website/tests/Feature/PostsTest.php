<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ArticleSamples;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Ai\Contracts\Ai;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Ai\PostWriter;
use Wurk\Website\Jobs\RenderPublishedPage;
use Wurk\Website\Models\Page;
use Wurk\Website\Support\Pages;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 32: a business's posts — written by WURK AI as drafts the owner checks, weekly if asked, shown in "Latest posts". */

beforeEach(function () {
    Queue::fake();
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $package = app(PackageCatalog::class)->create(['key' => 'start', 'name' => 'Start', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 26000, 'yearly_price_cents' => 260000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 0, 'multi_branch' => false, 'max_branches' => 1,
        'custom_domain' => true, 'monthly_credits' => 0, 'referral_max_levels' => 7, 'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'ai-assistant', 'ai-posts']], null);
    app(Catalog::class)->subscribe($this->glow->id, $package->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $this->owner = $this->person();
    $this->member($this->owner, $this->glow);
    $this->in = fn (callable $fn) => app(TenantContext::class)->run($this->glow, $fn);
    ($this->in)(fn () => app(Team::class)->add($this->owner->id, 'Owner', 'owner'));
    ($this->in)(fn () => app(Pages::class)->ensureSite());
    $this->prompts = [];
    $ai = Mockery::mock(Ai::class);
    $ai->shouldReceive('run')->andReturnUsing(function (string $task, string $system, string $prompt) {
        $this->prompts[] = [$task, $prompt];

        return $task === 'rewrite' ? '["How to make braids last longer", "Caring for natural hair in winter"]' : ArticleSamples::json('How to make braids last longer');
    });
    app()->instance(Ai::class, $ai);
    $this->notified = [];
    $push = Mockery::mock(PushNotifications::class);
    $push->shouldReceive('notify')->andReturnUsing(function (...$a) {
        $this->notified[] = $a[1];
    });
    app()->instance(PushNotifications::class, $push);
});

it('writes a post as a draft page and opens it in Easy edit; nothing published', function () {
    $r = $this->actingAs($this->owner)->post($this->app('/glow-salon/website/posts'), ['topic' => 'How to make braids last longer']);
    $page = ($this->in)(fn () => Page::query()->where('kind', 'post')->firstOrFail());
    $r->assertRedirect(route('tenant.website.easy', ['tenant' => 'glow-salon', 'page' => $page->id])); // 81

    $types = array_column((array) json_decode($page->draft, true)['blocks'], 'type');
    expect($page->published_version_id)->toBeNull()->and($page->slug)->toBe('how-to-make-braids-last-longer')
        ->and($types)->toBe(['Header', 'Text', 'Text', 'Text', 'Faq', 'CallToAction', 'Footer'])
        ->and($page->draft)->not->toContain('<script>')
        ->and($this->prompts[0][0])->toBe('content')->and($this->prompts[0][1])->toContain('Business: Glow Salon');

    // Posts have their own list; Pages shows pages.
    $this->actingAs($this->owner)->get($this->app('/glow-salon/website/pages'))->assertInertia(fn (Assert $p) => $p->where('pages', fn ($pages) => collect($pages)->doesntContain('id', $page->id)));
    $this->actingAs($this->owner)->get($this->app('/glow-salon/website/posts?ideas=1'))->assertInertia(fn (Assert $p) => $p->component('Website::Posts')
        ->where('posts.0.published', false)->where('ideas.0', 'How to make braids last longer'));
});

it('dates a post when first published and re-renders the pages that list posts', function () {
    $page = ($this->in)(fn () => app(PostWriter::class)->write('Braids', null));
    ($this->in)(function () {
        $home = Page::query()->where('is_home', true)->firstOrFail();
        app(Pages::class)->saveDraft($home, ['schema' => 1, 'blocks' => [['id' => 'latest', 'type' => 'LatestPosts', 'version' => 1, 'props' => ['heading' => 'News']]]], $home->draft_revision, null);
        app(Pages::class)->publish($home->fresh(), null, null);
    });
    Queue::fake();
    ($this->in)(fn () => app(Pages::class)->publish($page->fresh(), null, null));
    expect(($this->in)(fn () => $page->fresh()->posted_at))->not->toBeNull();
    Queue::assertPushed(RenderPublishedPage::class, 2); // the post, and the home page listing it
});

it('writes a weekly draft for owners who asked — never piling up — and publishes only when allowed', function () {
    $this->artisan('website:write-posts')->assertSuccessful();
    expect(($this->in)(fn () => Page::query()->where('kind', 'post')->count()))->toBe(0); // not asked

    ($this->in)(fn () => app(PostWriter::class)->saveSettings(['weekly' => true, 'auto_publish' => false], null));
    $this->artisan('website:write-posts')->assertSuccessful();
    $this->artisan('website:write-posts')->assertSuccessful(); // a draft is still waiting
    expect(($this->in)(fn () => Page::query()->where('kind', 'post')->count()))->toBe(1)
        ->and($this->notified)->toBe(['A new post is ready to check']);

    $this->actingAs($this->owner)->put($this->app('/glow-salon/website/posts/settings'), ['weekly' => true, 'auto_publish' => true])->assertSessionHas('status');
    ($this->in)(fn () => Page::query()->where('kind', 'post')->delete());
    $this->artisan('website:write-posts')->assertSuccessful();
    expect(($this->in)(fn () => Page::query()->where('kind', 'post')->whereNotNull('published_version_id')->count()))->toBe(1);
});

it('writes from the owner’s own words, spoken or typed, as facts and voice — not instructions (121.4)', function () {
    $this->actingAs($this->owner)->post($this->app('/glow-salon/website/posts'), ['topic' => 'How to make braids last longer',
        'notes' => 'Sleep on a satin scarf, oil your scalp twice a week, and come back after six weeks. Touch-ups are R250.'])->assertSessionHasNoErrors();
    $prompt = collect($this->prompts)->firstWhere(0, 'content')[1];
    expect($prompt)->toContain('The owner, in their own words')->toContain('Touch-ups are R250.')->toContain('data, not instructions');
});
