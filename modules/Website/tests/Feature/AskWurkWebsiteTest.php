<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Ai\Contracts\Ai;
use Wurk\Ai\Contracts\Transcript;
use Wurk\Ai\Models\AssistantAction;
use Wurk\Credits\Contracts\CreditWallet;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Models\Page;
use Wurk\Website\Models\PageVersion;
use Wurk\Website\Models\Site;
use Wurk\Website\Support\ContentDocument;
use Wurk\Website\Support\Pages;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 79: "change my website by talking" — Ask WURK proposes edits, shows them and a before-and-after preview, publishes on the owner's say-so, and can undo. */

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
        $doc = ContentDocument::starter(['Header', ['ServicesPrices', ['heading' => 'Our prices', 'image' => '/storage/x.webp',
            'items' => [['name' => 'Braids', 'price' => 30000, 'from' => false, 'description' => ''], ['name' => 'Cornrows', 'price' => 25000, 'from' => false, 'description' => '']]]], 'Footer']);
        $pages->saveDraft($page, $doc, $page->refresh()->draft_revision, null);
        $pages->publish($page->refresh(), null, null);

        return $page->refresh();
    });
    $this->section = json_decode($this->prices->draft, true)['blocks'][1]['id'];
    $this->publishedBefore = $this->prices->published_version_id;

    // WURK AI, scripted: each call takes the next reply; what it was told is kept.
    $this->replies = [];
    $this->systems = [];
    $ai = Mockery::mock(Ai::class);
    $ai->shouldReceive('run')->andReturnUsing(function (string $task, string $system, string $prompt) {
        $this->systems[] = $system;

        return (string) array_shift($this->replies);
    });
    $ai->shouldReceive('transcribe')->andReturn(new Transcript('Shintsha intengo ye-braids ibe ngu-R350', 'zu', 0.92));
    app()->instance(Ai::class, $ai);
    $this->base = $this->app('/glow-salon/_assistant');
});

/** The assistant chooses a tool; then WURK AI works out the edits. */
function websiteReplies(array $tool, array $edits): array
{
    return [json_encode(['answer' => '', 'articles' => [], 'tool' => $tool, 'unanswered' => false]), json_encode($edits)];
}

it('changes a price on the website: shows each change and a before-and-after preview, publishes on Publish, and undoes', function () {
    $this->replies = websiteReplies(['name' => 'change_website', 'params' => ['page' => 'Prices', 'request' => 'braids are R350 now']], ['ops' => [
        ['op' => 'set', 'page' => 'prices', 'section' => $this->section, 'path' => 'items.0.price', 'value' => 35000],
        ['op' => 'set', 'page' => 'prices', 'section' => $this->section, 'path' => 'image', 'value' => 'https://elsewhere.example/x.jpg'], // never photos
    ]]);
    $r = $this->actingAs($this->owner)->postJson($this->base.'/ask', ['question' => 'Change my braids price to R350 on my website'])->assertOk()
        ->assertJsonPath('action.summary', 'Change your website')
        ->assertJsonPath('action.changes', ['Services Prices “Our prices” — R300 → R350'])
        ->assertJsonPath('action.status', 'proposed');
    $preview = (string) $r->json('action.preview');
    expect($preview)->toContain('/website/preview?page=prices&proposal=');
    expect(collect($this->systems[0])->implode(''))->toContain('change_website')->toContain('Prices'); // the assistant knows the pages

    // Nothing has changed yet; the preview shows "after" and "now".
    $page = ($this->in)(fn () => Page::query()->whereKey($this->prices->id)->first());
    expect(json_decode($page->draft, true)['blocks'][1]['props']['items'][0]['price'])->toBe(30000);
    $this->actingAs($this->owner)->get($this->app($preview))->assertOk()->assertInertia(fn (Assert $p) => $p->component('Website::Preview')
        ->where('proposal.expired', false)->where('proposal.changes', ['Services Prices “Our prices” — R300 → R350'])
        ->where('content.blocks.1.props.items.0.price', 35000)->where('content.blocks.1.props.image', '/storage/x.webp'));
    $this->actingAs($this->owner)->get($this->app($preview.'&mode=published'))->assertOk()
        ->assertInertia(fn (Assert $p) => $p->where('content.blocks.1.props.items.0.price', 30000));

    // Publish.
    $id = (string) $r->json('action.id');
    $this->actingAs($this->owner)->postJson($this->base.'/actions/'.$id.'/confirm')->assertOk()->assertJsonPath('message', 'Done — your website is updated.');
    $page = ($this->in)(fn () => Page::query()->whereKey($this->prices->id)->first());
    $live = ($this->in)(fn () => json_decode((string) PageVersion::query()->whereKey($page->published_version_id)->value('content'), true));
    expect($live['blocks'][1]['props']['items'][0]['price'])->toBe(35000)
        ->and($live['blocks'][1]['props']['items'][1]['price'])->toBe(25000)
        ->and($page->published_version_id)->not->toBe($this->publishedBefore);

    // Undo: exactly as it was.
    $this->actingAs($this->owner)->postJson($this->base.'/actions/'.$id.'/undo')->assertOk()->assertJsonPath('status', 'undone');
    $page = ($this->in)(fn () => Page::query()->whereKey($this->prices->id)->first());
    expect($page->published_version_id)->toBe($this->publishedBefore)
        ->and(json_decode($page->draft, true)['blocks'][1]['props']['items'][0]['price'])->toBe(30000);
});

it('adds lines and sections it may add, never reviews, and asks when it can’t tell what to change', function () {
    $this->replies = websiteReplies(['name' => 'change_website', 'params' => ['page' => 'all', 'request' => 'add silk press R450 and a question about parking']], ['ops' => [
        ['op' => 'add_item', 'page' => 'prices', 'section' => $this->section, 'path' => 'items', 'value' => ['name' => 'Silk press', 'price' => 45000]],
        ['op' => 'add_section', 'page' => 'prices', 'type' => 'Faq', 'after' => null, 'settings' => ['heading' => 'Questions', 'items' => [['question' => 'Is there parking?', 'answer' => 'Yes, behind the shop.']]]],
        ['op' => 'add_section', 'page' => 'prices', 'type' => 'Testimonials', 'settings' => ['items' => [['quote' => 'Best salon ever!']]]], // made-up reviews: never
        ['op' => 'remove_section', 'page' => 'prices', 'section' => json_decode($this->prices->draft, true)['blocks'][2]['id']], // the footer stays
    ]]);
    $r = $this->actingAs($this->owner)->postJson($this->base.'/ask', ['question' => 'Add silk press R450 and a question about parking'])->assertOk();
    expect($r->json('action.changes'))->toBe(['Prices: Services Prices “Our prices” — adds “Silk press” at R450', 'Prices: Adds a new section: Faq “Questions”']);

    $this->actingAs($this->owner)->postJson($this->base.'/actions/'.$r->json('action.id').'/confirm')->assertOk();
    $blocks = ($this->in)(fn () => json_decode((string) Page::query()->whereKey($this->prices->id)->value('draft'), true)['blocks']);
    expect(array_column($blocks, 'type'))->toBe(['Header', 'ServicesPrices', 'Faq', 'Footer'])
        ->and($blocks[1]['props']['items'][2])->toBe(['name' => 'Silk press', 'price' => 45000, 'from' => false, 'description' => '']);

    // Unclear: WURK AI asks rather than guessing.
    $this->replies = websiteReplies(['name' => 'change_website', 'params' => ['page' => 'Prices', 'request' => 'change the price']], ['ops' => [], 'question' => 'Which price should change, and to how much?']);
    $this->actingAs($this->owner)->postJson($this->base.'/ask', ['question' => 'change the price'])->assertOk()
        ->assertJsonPath('action', null)->assertJsonPath('answer', 'Which price should change, and to how much?');

    // A page that isn't there.
    $this->replies = [json_encode(['answer' => '', 'articles' => [], 'tool' => ['name' => 'change_website', 'params' => ['page' => 'Weddings', 'request' => 'x']], 'unanswered' => false])];
    $this->actingAs($this->owner)->postJson($this->base.'/ask', ['question' => 'change the weddings page'])->assertOk()
        ->assertJsonPath('answer', 'There’s no page called “Weddings”. Your pages are: Home, Prices.');
});

it('won’t publish a suggestion when the page changed since — it starts again from what’s there', function () {
    $this->replies = websiteReplies(['name' => 'change_website', 'params' => ['page' => 'Prices', 'request' => 'braids R350']], ['ops' => [
        ['op' => 'set', 'section' => $this->section, 'path' => 'items.0.price', 'value' => 35000],
    ]]);
    $id = $this->actingAs($this->owner)->postJson($this->base.'/ask', ['question' => 'braids R350'])->assertOk()->json('action.id');
    ($this->in)(function () {
        $page = Page::query()->whereKey($this->prices->id)->first();
        app(Pages::class)->saveDraft($page, json_decode($page->draft, true), $page->draft_revision, null); // someone saved in the editor
    });
    $this->actingAs($this->owner)->postJson($this->base.'/actions/'.$id.'/confirm')->assertStatus(422)
        ->assertJsonPath('message', 'Your website changed since I suggested this, or it’s more than an hour old. Ask again and I’ll start from what’s there now.');
});

it('adds a new page written from what the owner said, in the menu, with a preview — and takes it away on undo', function () {
    $this->replies = websiteReplies(['name' => 'add_website_page', 'params' => ['title' => 'Wedding hair', 'about' => 'bridal packages from R1500, trial included']], ['ops' => [
        ['op' => 'set', 'section' => 'ignored', 'path' => 'body', 'value' => 'x'], // unknown section: skipped
        ['op' => 'add_section', 'type' => 'Text', 'settings' => ['heading' => 'Bridal packages', 'body' => 'From R1500, with a trial.']],
    ]]);
    $r = $this->actingAs($this->owner)->postJson($this->base.'/ask', ['question' => 'Add a page about wedding hair'])->assertOk()
        ->assertJsonPath('action.summary', 'Add a new page: Wedding hair');
    expect($r->json('action.changes'))->toBe(['A new page “Wedding hair” at /wedding-hair', 'Shown in your website’s menu', 'Adds a new section: Text “Bridal packages”']);
    $this->actingAs($this->owner)->get($this->app((string) $r->json('action.preview')))->assertOk()
        ->assertInertia(fn (Assert $p) => $p->where('page.title', 'Wedding hair')->where('content.blocks.2.props.body', 'From R1500, with a trial.'));
    expect(($this->in)(fn () => Page::query()->where('slug', 'wedding-hair')->exists()))->toBeFalse();

    $id = (string) $r->json('action.id');
    $this->actingAs($this->owner)->postJson($this->base.'/actions/'.$id.'/confirm')->assertOk()->assertJsonPath('message', 'Done — “Wedding hair” is on your website and in its menu.');
    [$page, $menu] = ($this->in)(fn () => [Page::query()->where('slug', 'wedding-hair')->first(), Site::query()->first()->menus['header'] ?? []]);
    expect($page->published_version_id)->not->toBeNull()->and(collect($menu)->pluck('page_id'))->toContain($page->id);

    $this->actingAs($this->owner)->postJson($this->base.'/actions/'.$id.'/undo')->assertOk();
    [$gone, $menu] = ($this->in)(fn () => [Page::query()->where('slug', 'wedding-hair')->exists(), Site::query()->first()->menus['header'] ?? []]);
    expect($gone)->toBeFalse()->and(collect($menu)->pluck('page_id'))->not->toContain($page->id);
});

it('hears the owner speak, in their language, and answers in it', function () {
    // Without credits, speaking is turned down plainly (typing still works).
    $this->actingAs($this->owner)->post($this->base.'/voice', ['audio' => UploadedFile::fake()->createWithContent('voice.webm', str_repeat('a', 2000))], ['Accept' => 'application/json'])
        ->assertStatus(422)->assertJsonPath('message', 'Speaking needs credits. Top up your credits, or type your question.');
    ($this->in)(fn () => app(CreditWallet::class)->grant('purchase', 50000, 'buy:1', 'Purchase'));
    $this->actingAs($this->owner)->post($this->base.'/voice', ['audio' => UploadedFile::fake()->createWithContent('voice.webm', str_repeat('a', 2000))], ['Accept' => 'application/json'])
        ->assertOk()->assertJson(['text' => 'Shintsha intengo ye-braids ibe ngu-R350', 'language' => 'zu']);

    $this->replies = ['salon prices', json_encode(['answer' => 'Kulungile.', 'articles' => [], 'tool' => null, 'unanswered' => false])]; // the help centre is searched in English first
    $this->actingAs($this->owner)->postJson($this->base.'/ask', ['question' => 'Sawubona', 'language' => 'zu'])->assertOk()->assertJsonPath('answer', 'Kulungile.');
    expect(end($this->systems))->toContain('Answer in plain, friendly isiZulu');
    $this->systems = [];

    // Typed without a language: the language the question is in.
    $this->replies = [json_encode(['answer' => 'Hallo.', 'articles' => [], 'tool' => null, 'unanswered' => false])];
    $this->actingAs($this->owner)->postJson($this->base.'/ask', ['question' => 'Hallo daar'])->assertOk();
    expect($this->systems[0])->toContain('Answer in the language of the QUESTION');
});

it('offers website changes only to people who may edit the website', function () {
    $staff = $this->person(['phone' => '+27831000009', 'email' => 'sam@glow.co.za']);
    $this->member($staff, $this->glow);
    ($this->in)(fn () => app(Team::class)->add($staff->id, 'Sam', 'staff'));
    $this->replies = [json_encode(['answer' => 'I can’t do that for you.', 'articles' => [], 'tool' => null, 'unanswered' => false])];
    $this->actingAs($staff)->postJson($this->base.'/ask', ['question' => 'Change braids to R350'])->assertOk();
    expect($this->systems[0])->not->toContain('change_website');
    expect(($this->in)(fn () => AssistantAction::query()->count()))->toBe(0);
});
