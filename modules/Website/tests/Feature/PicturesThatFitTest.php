<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Support\ArticleSamples;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Ai\Contracts\Ai;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;
use Wurk\Website\Ai\PostWriter;
use Wurk\Website\Assistant\SiteEdits;
use Wurk\Website\Jobs\DescribePhoto;
use Wurk\Website\Models\Page;
use Wurk\Website\Models\SiteAsset;
use Wurk\Website\Support\ContentDocument;
use Wurk\Website\Support\Pages;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 82: pictures that fit — own photos first (described), design photos only for decoration, real work only the owner's real photos; posts get a cover. */

beforeEach(function () {
    Queue::fake();
    Storage::fake((string) config('wurk.site_assets_disk'));
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $package = app(PackageCatalog::class)->create(['key' => 'grow', 'name' => 'Grow', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 26000, 'yearly_price_cents' => 260000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 0, 'multi_branch' => false, 'max_branches' => 1,
        'custom_domain' => true, 'monthly_credits' => 0, 'referral_max_levels' => 7, 'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null,
        'modules' => ['website', 'ai-assistant', 'ai-posts']], null);
    app(Catalog::class)->subscribe($this->glow->id, $package->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $this->owner = $this->person();
    $this->member($this->owner, $this->glow);
    $this->in = fn (callable $fn) => app(TenantContext::class)->run($this->glow, $fn);
    ($this->in)(fn () => app(Team::class)->add($this->owner->id, 'Owner', 'owner'));
    ($this->in)(function () {
        app(Pages::class)->ensureSite();
        foreach ([['braids', 'Long box braids on a young woman, side view', false], ['banner', 'Soft pink flowers, decorative', true]] as [$name, $about, $ai]) {
            SiteAsset::query()->create(['name' => $name.'.jpg', 'description' => $about, 'width' => 1200, 'height' => 800, 'bytes' => 1000,
                'variants' => [400 => 'sites/x/'.$name.'-400.webp', 1200 => 'sites/x/'.$name.'-1200.webp'], 'ai_generated' => $ai, 'kind' => 'photo']);
            $this->travel(1)->seconds(); // newest first: the banner is p1, the braids p2
        }
    });
    $this->replies = [];
    $this->prompts = [];
    $ai = Mockery::mock(Ai::class);
    $ai->shouldReceive('run')->andReturnUsing(function (string $task, string $system, string $prompt) {
        $this->prompts[] = $prompt;

        return $this->replies !== [] ? (string) array_shift($this->replies) : ArticleSamples::json('Braids that last');
    });
    $ai->shouldReceive('see')->andReturn('Cornrows in a neat zigzag pattern.');
    app()->instance(Ai::class, $ai);
});

function picturesPage(): array
{
    return ['prices' => ['title' => 'Prices', 'page_id' => null, 'revision' => 0, 'doc' => ContentDocument::starter(['Header',
        ['ServicesPrices', ['heading' => 'Prices', 'image' => '', 'items' => [['name' => 'Braids', 'price' => 30000]]]], 'Footer'])]];
}

it('puts the owner’s own photo where it fits, says which, and never lets a stand-in into real work', function () {
    $pages = picturesPage();
    $prices = $pages['prices']['doc']['blocks'][1]['id'];
    $this->replies = [json_encode(['ops' => [
        ['op' => 'photo', 'section' => $prices, 'path' => 'image', 'photo' => 'p2'],
        ['op' => 'add_section', 'type' => 'Team', 'settings' => ['heading' => 'Our team', 'people' => [['name' => 'Lindi', 'photo' => '']]], 'photos' => ['people.0.photo' => 'p1']], // AI-made in real work: refused
        ['op' => 'add_section', 'type' => 'Hero', 'settings' => ['heading' => 'December specials'], 'photos' => ['images.0.src' => 'p1']], // decoration: fine
        ['op' => 'set', 'section' => $prices, 'path' => 'image', 'value' => 'https://elsewhere.example/x.jpg'], // addresses: never
    ]])];
    $r = ($this->in)(fn () => app(SiteEdits::class)->propose($pages, 'put my braids photo on the prices and add a team section and a banner', 'k1'));

    expect($this->prompts[0])->toContain('p2: Long box braids on a young woman, side view (the owner\'s own photo)')
        ->toContain('p1: Soft pink flowers, decorative (the owner\'s, AI-made: decoration only)')
        ->toContain('"image":"(empty photo place)"')->not->toContain('sites/x/')
        ->and($r['changes'])->toBe([
            'Services Prices “Prices” — photo: “Long box braids on a young woman, side view” (your photo)',
            'Adds a new section: Team “Our team”',
            'Adds a new section: Hero “December specials”, with photo: “Soft pink flowers, decorative” (your AI image)',
            '📷 Add your own photo to Team “Our team” — it shows your real work, so only your photos go there',
        ]);
    $blocks = ($this->in)(fn () => app(SiteEdits::class)->proposal('k1'))['pages']['prices']['doc']['blocks'];
    expect($blocks[1]['props']['image'])->toEndWith('sites/x/braids-1200.webp')
        ->and($blocks[2]['props']['people'][0])->not->toHaveKey('photo')
        ->and($blocks[3]['version'])->toBe(2)->and($blocks[3]['props']['images'][0]['alt'])->toBe('Soft pink flowers, decorative');
});

it('describes a photo when it’s uploaded, and at once when added from Ask WURK', function () {
    $this->actingAs($this->owner)->post($this->app('/glow-salon/website/photos'), ['photo' => UploadedFile::fake()->image('cornrows.jpg', 800, 600)], ['Accept' => 'application/json'])->assertCreated();
    Queue::assertPushed(DescribePhoto::class);
    $asset = ($this->in)(fn () => SiteAsset::query()->where('name', 'cornrows.jpg')->first());
    (new DescribePhoto($this->glow->id, $asset->id))->handle(app(TenantDirectory::class), app(TenantContext::class));
    expect(($this->in)(fn () => SiteAsset::query()->whereKey($asset->id)->value('description')))->toBe('Cornrows in a neat zigzag pattern.');

    $this->actingAs($this->owner)->post($this->app('/glow-salon/website/photos'), ['photo' => UploadedFile::fake()->image('more.jpg', 800, 600), 'describe' => '1'], ['Accept' => 'application/json'])
        ->assertCreated()->assertJsonPath('alt', 'Cornrows in a neat zigzag pattern.');
});

it('gives a new post a cover photo that fits', function () {
    $this->replies = [ArticleSamples::json('Braids that last'), 'p2'];
    $page = ($this->in)(fn () => app(PostWriter::class)->write('how to make braids last', null));
    $blocks = json_decode($page->draft, true)['blocks'];
    expect($blocks[0]['type'])->toBe('Header')->and($blocks[1]['type'])->toBe('Hero')->and($blocks[1]['version'])->toBe(2)
        ->and($blocks[1]['props']['images'][0]['src'])->toEndWith('sites/x/braids-1200.webp')
        ->and($blocks[1]['props']['heading'])->toBe($page->title);
    expect(($this->in)(fn () => Page::query()->where('kind', 'post')->count()))->toBe(1);
});

it('knows each section’s current version, the same as the editor', function () {
    $versions = [];
    foreach (glob(base_path('modules/Website/resources/js/site/blocks/*.tsx')) as $file) {
        if (preg_match('/^\s{2}version: (\d+),/m', (string) file_get_contents($file), $m) === 1 && (int) $m[1] > 1) {
            $versions[basename($file, '.tsx')] = (int) $m[1];
        }
    }
    ksort($versions);
    $php = SiteEdits::VERSIONS;
    ksort($php);
    expect($php)->toBe($versions);
});
