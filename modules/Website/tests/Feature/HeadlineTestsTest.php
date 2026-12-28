<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Queue;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Models\HeadlineTest;
use Wurk\Website\Models\Page;
use Wurk\Website\Models\PageVersion;
use Wurk\Website\Models\Site;
use Wurk\Website\Support\ContentDocument;
use Wurk\Website\Support\HeadlineHooks;
use Wurk\Website\Support\HeadlineTests;
use Wurk\Website\Support\Pages;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 137: "Pick a hook" and "Test two headlines" — half the visitors each, the winner goes live by itself. */

beforeEach(function () {
    Queue::fake();
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $package = app(PackageCatalog::class)->create(['key' => 'start', 'name' => 'Start', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 26000, 'yearly_price_cents' => 260000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 0, 'multi_branch' => false, 'max_branches' => 1,
        'custom_domain' => true, 'monthly_credits' => 0, 'referral_max_levels' => 7, 'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website']], null);
    app(Catalog::class)->subscribe($this->glow->id, $package->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $this->owner = $this->person();
    $this->member($this->owner, $this->glow);
    $this->in = fn (callable $fn) => app(TenantContext::class)->run($this->glow, $fn);
    ($this->in)(fn () => app(Team::class)->add($this->owner->id, 'Owner', 'owner'));
    $this->home = ($this->in)(function () {
        $pages = app(Pages::class);
        $pages->ensureSite();
        Site::query()->first()->update(['template_key' => 'salon-luxury']);
        $home = Page::query()->where('is_home', true)->first();
        $pages->saveDraft($home, ContentDocument::starter(['Header',
            ['Hero', ['heading' => 'Leave looking like you.', 'text' => 'Senior stylists in Rosebank.', 'primaryLabel' => 'Book now']], 'Footer']), $home->draft_revision, null);
        $pages->publish($home->refresh(), null, null);

        return $home->refresh();
    });
    $this->heroId = collect(json_decode($this->home->draft, true)['blocks'])->firstWhere('type', 'Hero')['id'];
    $this->b = ['heading' => 'Colour you’ll love — or we fix it free.', 'text' => "Come back within 7 days if it isn't right.", 'primaryLabel' => 'Book an appointment'];
});

function visitor(string $ip, string $ua = 'Mozilla/5.0 (iPhone)'): Request
{
    return Request::create('/', 'GET', server: ['REMOTE_ADDR' => $ip, 'HTTP_USER_AGENT' => $ua]);
}

it('offers hooks for the business’s industry, each with its selling angle', function () {
    $salon = app(HeadlineHooks::class)->for('salon-luxury');
    expect($salon)->toHaveCount(7)
        ->and($salon[0])->toHaveKeys(['angle', 'heading', 'text', 'primaryLabel'])
        ->and(collect($salon)->pluck('angle')->unique()->count())->toBeGreaterThanOrEqual(5)
        ->and(app(HeadlineHooks::class)->for('mechanics-workshop')[0]['heading'])->toContain('fixed price')
        ->and(app(HeadlineHooks::class)->for('something-new'))->toHaveCount(5);

    // Every hook in the library is short enough for a hero and has no exclamation marks.
    foreach (HeadlineHooks::library() as $group) {
        foreach ($group['hooks'] as [$angle, $heading, $text, $button]) {
            expect(mb_strlen($heading))->toBeLessThanOrEqual(80)->and(mb_strlen($button))->toBeLessThanOrEqual(30)
                ->and($heading.$text)->not->toContain('!')
                ->and($angle)->toBeIn(['outcome', 'speed', 'guarantee', 'price', 'local', 'urgency', 'trust']);
        }
    }

    $this->actingAs($this->owner)->getJson($this->app('/glow-salon/website/headlines'))->assertOk()
        ->assertJsonPath('hooks.0.angle', 'guarantee')->assertJsonPath('test', null);
});

it('tests two headlines: the published words against the new hook, half the visitors each, the same person always the same', function () {
    $r = $this->actingAs($this->owner)->postJson($this->app('/glow-salon/website/headlines'), ['block' => $this->heroId, ...$this->b])->assertOk()
        ->assertJsonPath('test.status', 'running')->assertJsonPath('test.a.heading', 'Leave looking like you.')->assertJsonPath('test.b.heading', $this->b['heading']);
    $test = HeadlineTest::query()->findOrFail($r->json('test.id'));

    // A second one can't start; the same words aren't a test.
    $this->actingAs($this->owner)->postJson($this->app('/glow-salon/website/headlines'), ['block' => $this->heroId, ...$this->b])->assertUnprocessable();

    ($this->in)(function () use ($test) {
        $tests = app(HeadlineTests::class);
        expect($tests->running()?->id)->toBe($test->id);
        $halves = collect(range(1, 200))->map(fn ($i) => $tests->bucket(visitor('41.0.'.intdiv($i, 250).'.'.($i % 250)), $test))->countBy();
        expect($halves['a'])->toBeGreaterThan(70)->and($halves['b'])->toBeGreaterThan(70)
            ->and($tests->bucket(visitor('41.1.2.3'), $test))->toBe($tests->bucket(visitor('41.1.2.3'), $test));

        // Version B's words replace A's in the page's HTML — only the hero's own text.
        $html = '<h1 class="s-display">Leave looking like you.</h1><p>Senior stylists in Rosebank.</p><a href="/book">Book now</a><footer>Leave looking like you.</footer>';
        $swapped = HeadlineTests::swap($html, $test, 'b');
        expect($swapped)->toContain('<h1 class="s-display">Colour you’ll love — or we fix it free.</h1>')
            ->toContain('<p>Come back within 7 days if it isn&#x27;t right.</p>')->toContain('>Book an appointment</a>')
            ->toContain('<footer>Leave looking like you.</footer>')
            ->and(HeadlineTests::swap($html, $test, 'a'))->toBe($html)
            ->and(HeadlineTests::swap('<h1>Tom &amp; Jerry&#x27;s</h1>', new HeadlineTest(['a' => ['heading' => "Tom & Jerry's", 'text' => '', 'primaryLabel' => ''], 'b' => ['heading' => 'New', 'text' => '', 'primaryLabel' => '']]), 'b'))->toBe('<h1>New</h1>');

        // Visits by people and leads are counted for the half each visitor is in; bots aren't.
        $person = visitor('41.9.9.9');
        $half = $tests->bucket($person, $test);
        $tests->recordView($person, $test, $half);
        $tests->recordView(visitor('41.9.9.9', 'Googlebot/2.1'), $test, $half);
        $tests->recordLead($person);
        expect($test->refresh()->{'views_'.$half})->toBe(1)->and($test->{'leads_'.$half})->toBe(1);
    });
});

it('decides by itself: a clear winner after 14 days goes live and the owner is told; no winner after 28 keeps the words', function () {
    $test = ($this->in)(fn () => app(HeadlineTests::class)->start($this->heroId, $this->b, null));

    // Too early, even with a big lead.
    $test->update(['views_a' => 400, 'views_b' => 400, 'leads_a' => 8, 'leads_b' => 28, 'started_at' => now()->subDays(10)]);
    $this->artisan('website:headline-tests')->assertSuccessful();
    expect($test->refresh()->status)->toBe('running');

    // After 14 days: B clearly better — published with B's words.
    $test->update(['started_at' => now()->subDays(15)]);
    $this->artisan('website:headline-tests')->expectsOutputToContain('1 headline test(s) decided')->assertSuccessful();
    expect($test->refresh()->status)->toBe('won_b')->and($test->applied)->toBeTrue()
        ->and(HeadlineTests::message($test, 'won_b')[1])->toContain('250% more');
    ($this->in)(function () {
        $home = Page::query()->where('is_home', true)->first();
        $hero = collect(json_decode((string) PageVersion::query()->whereKey($home->published_version_id)->value('content'), true)['blocks'])->firstWhere('type', 'Hero');
        expect($hero['props']['heading'])->toBe('Colour you’ll love — or we fix it free.')->and($hero['props']['primaryLabel'])->toBe('Book an appointment')
            ->and(app(HeadlineTests::class)->running())->toBeNull();
    });

    // Close numbers: nothing until 28 days, then the published words stay.
    $again = ($this->in)(fn () => app(HeadlineTests::class)->start($this->heroId, ['heading' => 'Book your chair in 30 seconds.'], null));
    $again->update(['views_a' => 300, 'views_b' => 300, 'leads_a' => 12, 'leads_b' => 14, 'started_at' => now()->subDays(20)]);
    $this->artisan('website:headline-tests')->assertSuccessful();
    expect($again->refresh()->status)->toBe('running');
    $again->update(['started_at' => now()->subDays(29)]);
    $this->artisan('website:headline-tests')->assertSuccessful();
    expect($again->refresh()->status)->toBe('no_winner')->and($again->applied)->toBeFalse()
        ->and(HeadlineTests::z(12, 300, 14, 300))->toBeLessThan(1.96)->and(HeadlineTests::z(8, 400, 28, 400))->toBeGreaterThan(1.96);
});

it('never publishes half-done changes: a winner waits when the owner has unpublished edits', function () {
    $test = ($this->in)(fn () => app(HeadlineTests::class)->start($this->heroId, $this->b, null));
    ($this->in)(function () {
        $home = Page::query()->where('is_home', true)->first();
        $doc = json_decode($home->draft, true);
        $doc['blocks'][1]['props']['text'] = 'Half-written new sentence';
        app(Pages::class)->saveDraft($home, $doc, $home->draft_revision, null);
    });
    $this->actingAs($this->owner)->postJson($this->app('/glow-salon/website/headlines/'.$test->id.'/keep'), ['version' => 'b'])->assertOk()
        ->assertJsonPath('test.status', 'won_b')->assertJsonPath('test.applied', false);
    ($this->in)(fn () => expect(Page::query()->where('is_home', true)->first()->draft)->toContain('Half-written new sentence'));
});

it('lets the owner stop a test, and only people who may publish start one', function () {
    $test = ($this->in)(fn () => app(HeadlineTests::class)->start($this->heroId, $this->b, null));
    $this->actingAs($this->owner)->postJson($this->app('/glow-salon/website/headlines/'.$test->id.'/stop'))->assertOk()->assertJsonPath('test.status', 'stopped');
    ($this->in)(fn () => expect(app(HeadlineTests::class)->running())->toBeNull());

    $editor = $this->person(['phone' => '+27831000019', 'email' => 'sam@glow.co.za']);
    $this->member($editor, $this->glow);
    ($this->in)(fn () => app(Team::class)->add($editor->id, 'Editor', 'staff'));
    expect($this->actingAs($editor)->postJson($this->app('/glow-salon/website/headlines'), ['block' => $this->heroId, ...$this->b])->status())->toBeIn([403, 404]);
    expect(HeadlineTest::query()->where('status', 'running')->count())->toBe(0);
});
