<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Ai\Contracts\Ai;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Assistant\SiteEdits;
use Wurk\Website\Models\Page;
use Wurk\Website\Models\ScheduledPublish;
use Wurk\Website\Support\ContentDocument;
use Wurk\Website\Support\Pages;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 83: "review my page" — a link or a name, a goal, ideas with why; tick which; publish now, later, or edit first. */

beforeEach(function () {
    Queue::fake();
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $package = app(PackageCatalog::class)->create(['key' => 'start', 'name' => 'Start', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 26000, 'yearly_price_cents' => 260000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 0, 'multi_branch' => false, 'max_branches' => 1,
        'custom_domain' => true, 'monthly_credits' => 0, 'referral_max_levels' => 7, 'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'ai-assistant']], null);
    app(Catalog::class)->subscribe($this->glow->id, $package->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $this->owner = $this->person();
    $this->member($this->owner, $this->glow);
    $this->in = fn (callable $fn) => app(TenantContext::class)->run($this->glow, $fn);
    ($this->in)(fn () => app(Team::class)->add($this->owner->id, 'Owner', 'owner'));
    $this->prices = ($this->in)(function () {
        $pages = app(Pages::class);
        $pages->ensureSite();
        $page = $pages->create('Prices', 'prices', null);
        $pages->saveDraft($page, ContentDocument::starter(['Header', ['Text', ['heading' => 'Our prices', 'text' => 'We do braids.']],
            ['ServicesPrices', ['heading' => 'Prices', 'items' => [['name' => 'Braids', 'price' => 30000]]]], 'Footer']), $page->refresh()->draft_revision, null);
        $pages->publish($page->refresh(), null, null);

        return $page->refresh();
    });
    $this->blocks = json_decode($this->prices->draft, true)['blocks'];
    $this->publishedBefore = $this->prices->published_version_id;
    $this->replies = [];
    $ai = Mockery::mock(Ai::class);
    $ai->shouldReceive('run')->andReturnUsing(fn () => (string) array_shift($this->replies));
    app()->instance(Ai::class, $ai);
    $this->base = $this->app('/glow-salon/_assistant');
});

function reviewReplies(array $blocks, string $page): array
{
    return [
        json_encode(['answer' => '', 'articles' => [], 'tool' => ['name' => 'review_page', 'params' => ['page' => $page, 'goal' => 'December specials']], 'unanswered' => false]),
        json_encode(['suggestions' => [
            ['why' => 'Most visitors don’t scroll — put the special at the top', 'ops' => [['op' => 'set', 'section' => $blocks[1]['id'], 'path' => 'heading', 'value' => 'December special: braids R280']]],
            ['why' => 'Say how to book next to the price', 'ops' => [['op' => 'set', 'section' => $blocks[1]['id'], 'path' => 'text', 'value' => 'We do braids. Book on WhatsApp.']]],
            ['why' => 'Nothing valid here', 'ops' => [['op' => 'set', 'section' => 'nope', 'path' => 'heading', 'value' => 'x']]], // dropped
        ]]),
    ];
}

it('reviews a page from a link, for a goal: ideas with why, ticked ones only, kept as a draft to finish — and undone', function () {
    $this->replies = reviewReplies($this->blocks, 'https://glow-salon.wurk.test/prices');
    $r = $this->actingAs($this->owner)->postJson($this->base.'/ask', ['question' => 'Check https://glow-salon.wurk.test/prices for December specials'])->assertOk()
        ->assertJsonPath('action.summary', 'Ideas for “Prices”: December specials')
        ->assertJsonPath('action.offer', ['choosable' => 2, 'modes' => true])
        ->assertJsonPath('action.changes', [
            'Most visitors don’t scroll — put the special at the top → Text “Our prices” — “Our prices” → “December special: braids R280”',
            'Say how to book next to the price → Text “Our prices” — “We do braids.” → “We do braids. Book on WhatsApp.”',
        ]);
    $preview = (string) $r->json('action.preview');

    // The preview of only the second idea.
    $this->actingAs($this->owner)->get($this->app($preview.'&only=1'))->assertOk()->assertInertia(fn (Assert $p) => $p
        ->where('content.blocks.1.props.heading', 'Our prices')->where('content.blocks.1.props.text', 'We do braids. Book on WhatsApp.')->where('proposal.only', [1]));

    // Edit first: only that idea, as a draft — nothing published.
    $id = (string) $r->json('action.id');
    $this->actingAs($this->owner)->postJson($this->base.'/actions/'.$id.'/confirm', ['mode' => 'draft', 'only' => [1]])->assertOk()
        ->assertJsonPath('message', 'Saved as a draft — finish it in Easy edit, then publish.')
        ->assertJsonPath('action.link', '/glow-salon/website/easy/'.$this->prices->id);
    $page = ($this->in)(fn () => Page::query()->whereKey($this->prices->id)->first());
    expect(json_decode($page->draft, true)['blocks'][1]['props'])->toMatchArray(['heading' => 'Our prices', 'text' => 'We do braids. Book on WhatsApp.'])
        ->and($page->published_version_id)->toBe($this->publishedBefore);

    $this->actingAs($this->owner)->postJson($this->base.'/actions/'.$id.'/undo')->assertOk();
    expect(json_decode(($this->in)(fn () => Page::query()->whereKey($this->prices->id)->value('draft')), true)['blocks'][1]['props']['text'])->toBe('We do braids.');
});

it('publishes a website change later, at the time chosen — and undo cancels the time', function () {
    $this->replies = [
        json_encode(['answer' => '', 'articles' => [], 'tool' => ['name' => 'change_website', 'params' => ['page' => 'Prices', 'request' => 'braids R350']], 'unanswered' => false]),
        json_encode(['ops' => [['op' => 'set', 'section' => $this->blocks[2]['id'], 'path' => 'items.0.price', 'value' => 35000]]]),
    ];
    $r = $this->actingAs($this->owner)->postJson($this->base.'/ask', ['question' => 'braids R350 from Friday'])->assertOk()->assertJsonPath('action.offer.modes', true);
    $at = now('Africa/Johannesburg')->addDays(2)->setTime(8, 0);
    $this->actingAs($this->owner)->postJson($this->base.'/actions/'.$r->json('action.id').'/confirm', ['mode' => 'later', 'at' => $at->format('Y-m-d\TH:i')])->assertOk()
        ->assertJsonPath('message', 'Done — the change goes live by itself on '.$at->format('l j F, H:i').'.');
    expect(ScheduledPublish::query()->where('page_id', $this->prices->id)->exists())->toBeTrue()
        ->and(($this->in)(fn () => Page::query()->whereKey($this->prices->id)->value('published_version_id')))->toBe($this->publishedBefore);

    $this->actingAs($this->owner)->postJson($this->base.'/actions/'.$r->json('action.id').'/undo')->assertOk();
    expect(ScheduledPublish::query()->count())->toBe(0);
    $this->actingAs($this->owner)->postJson($this->base.'/actions/'.$r->json('action.id').'/confirm', ['mode' => 'later'])->assertStatus(422); // a time is needed (and it's done anyway)
});

it('finds a page by any link to it, the Shop Local profile, or a post’s name', function () {
    ($this->in)(function () {
        $post = app(Pages::class)->create('Braids that last', 'braids-that-last', null);
        $post->update(['kind' => 'post']);
    });
    $find = fn (string $q) => ($this->in)(fn () => collect(app(SiteEdits::class)->pagesFor($q))->pluck('slug')->all());
    expect($find('https://glowsalon.co.za/prices?utm=x'))->toBe(['prices'])
        ->and($find('glow-salon.wurk.test/'))->toBe(['home'])
        ->and($find('https://wurkafrica.com/b/glow-salon'))->toBe(['home'])
        ->and($find('/prices'))->toBe(['prices'])
        ->and($find('Braids that last'))->toBe(['braids-that-last'])
        ->and(($this->in)(fn () => app(SiteEdits::class)->pagesFor('https://glowsalon.co.za/nowhere')))->toBeNull();
});
