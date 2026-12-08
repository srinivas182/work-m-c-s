<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Ai\Contracts\Ai;
use Wurk\Ai\Contracts\AiUnavailable;
use Wurk\Ai\Contracts\Transcript;
use Wurk\Credits\Contracts\CreditWallet;
use Wurk\Ideas\Mail\IdeaMail;
use Wurk\Ideas\Models\Idea;
use Wurk\Ideas\Models\IdeaReward;
use Wurk\Ideas\Models\IdeaTheme;
use Wurk\Ideas\Sales\NoteMissingFeatureTool;
use Wurk\Ideas\Support\IdeaBoard;
use Wurk\Ideas\Support\ShippedIdeas;
use Wurk\Platform\Contracts\BusinessFacts;
use Wurk\Security\Contracts\PlatformSettings;
use Wurk\Tenancy\Contracts\TenantContext;

/*
 * Sprint 102: Ideas for WURK. Owners say what their business needs (saved with their industry and template); HQ groups
 * them into numbered ideas, ships them ("Ships IDEA-…" in a release, or by hand), and thanks the owners: an email,
 * a pop-up for everyone in the back office, and credits. Repeats are answered automatically.
 */

uses(InteractsWithShards::class, InteractsWithIdentity::class);

/** Ask WURK that answers with what the test wants, or isn't available. */
function fakeAi(?string $answer): void
{
    app()->instance(Ai::class, new class($answer) implements Ai
    {
        public function __construct(private ?string $answer) {}

        public function run(string $task, string $system, string $prompt, int $maxTokens = 4000, ?string $tenantId = null): string
        {
            return $this->answer ?? throw new AiUnavailable('off');
        }

        public function see(string $task, string $system, string $prompt, string $image, string $mime, int $maxTokens = 1000, ?string $tenantId = null): string
        {
            throw new AiUnavailable('off');
        }

        public function image(string $prompt, ?string $tenantId = null): string
        {
            throw new AiUnavailable('off');
        }

        public function transcribe(string $audio, string $mime, ?float $seconds = null, ?string $tenantId = null): Transcript
        {
            throw new AiUnavailable('off');
        }
    });
}

beforeEach(function () {
    Mail::fake();
    fakeAi(null);
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $this->owner = $this->person();
    $this->member($this->owner, $this->glow);
    $this->stylist = $this->person(['email' => 'lebo@glow.co.za', 'first_name' => 'Lebo', 'phone' => '+27820000001']);
    $this->member($this->stylist, $this->glow);
    app(TenantContext::class)->run($this->glow, function () {
        app(Team::class)->add($this->owner->id, 'Thandi', 'owner');
        app(Team::class)->add($this->stylist->id, 'Lebo', 'staff');
    });
    // A salon whose website was set up from the hair & braids template.
    app()->instance(BusinessFacts::class, new class implements BusinessFacts
    {
        public function collect(): array
        {
            return [];
        }

        public function category(): ?string
        {
            return 'salon-beauty';
        }

        public function template(): ?string
        {
            return 'salon-hair-braids';
        }
    });
    $this->hq = $this->staffWithRole('super-admin', 'ops@wurk.co.za');
    $this->page = $this->app('/glow-salon/ideas');
    $this->send = fn (array $data = []) => $this->actingAs($this->owner)->post($this->page, [
        'need' => 'Let clients pay a deposit to secure their booking',
        'why' => 'No-shows cost us a lot on Saturdays',
        'area' => 'bookings',
        'answers' => ['deposits' => 'No, but I would like to', 'walk_ins' => 'Mostly bookings', 'made_up' => 'x'],
        'may_name' => true,
        ...$data,
    ]);
});

it('saves an owner’s idea with their industry and template, thanks them at once, and shows where it stands', function () {
    $this->actingAs($this->owner)->get($this->page)->assertInertia(fn (Assert $p) => $p->component('Ideas::Ideas')
        ->where('questions.deposits.label', 'Do you take a deposit to secure a booking?')->where('rewards.first', 100));

    ($this->send)()->assertSessionHas('status', 'Thank you! Your idea is with the WURK team.');

    $idea = Idea::query()->sole();
    expect($idea->tenant_id)->toBe($this->glow->id)
        ->and($idea->category_key)->toBe('salon-beauty')->and($idea->template_key)->toBe('salon-hair-braids')
        ->and($idea->answers)->toBe(['deposits' => 'No, but I would like to', 'walk_ins' => 'Mostly bookings']) // only the offered questions
        ->and($idea->may_name)->toBeTrue();
    Mail::assertQueued(IdeaMail::class, fn (IdeaMail $m) => $m->hasTo('thandi@glow.co.za') && $m->subjectLine === 'Thank you for your idea');

    $this->actingAs($this->owner)->get($this->page)->assertInertia(fn (Assert $p) => $p->where('ideas.0.status', 'received'));
});

it('asks for a real sentence, and keeps to ten ideas a day', function () {
    ($this->send)(['need' => 'deposit'])->assertSessionHasErrors('need');
    Idea::query()->insert(array_map(fn ($i) => ['id' => (string) Str::ulid(), 'tenant_id' => $this->glow->id, 'need' => "Idea {$i}", 'area' => 'other', 'state' => 'open', 'created_at' => now(), 'updated_at' => now()], range(1, 10)));
    ($this->send)()->assertSessionHasErrors(['need' => 'That’s plenty for today — thank you! Send more tomorrow.']);
});

it('lets HQ group ideas into a numbered idea, tells owners as it moves, and thanks everyone when it goes live', function () {
    ($this->send)();
    $idea = Idea::query()->sole();
    $this->actingAs($this->hq)->post($this->admin('/ideas/group'), ['ideas' => [$idea->id], 'title' => 'Take a deposit to secure a booking'])->assertSessionHasNoErrors();
    $theme = IdeaTheme::query()->sole();
    expect($theme->code)->toMatch('/^IDEA-[A-Z2-9]{6}$/')->and($theme->category_key)->toBe('salon-beauty');

    $this->actingAs($this->hq)->put($this->admin("/ideas/themes/{$theme->id}"), ['title' => $theme->title, 'status' => 'planned'])->assertSessionHasNoErrors();
    Mail::assertQueued(IdeaMail::class, fn (IdeaMail $m) => str_starts_with($m->subjectLine, 'Planned:'));

    // Both the owner and the stylist see the pop-up once; each dismisses it for themselves.
    $notices = fn ($who) => $this->actingAs($who)->get($this->app('/glow-salon/ideas'))->assertInertia(fn (Assert $p) => $p)->viewData('page')['props']['notices']['items'];
    expect($notices($this->owner))->toHaveCount(1)->and($notices($this->stylist))->toHaveCount(1);
    $this->actingAs($this->owner)->post($this->app("/glow-salon/ideas/notices/{$notices($this->owner)[0]['id']}/read"))->assertRedirect();
    expect($notices($this->owner))->toBe([])->and($notices($this->stylist))->toHaveCount(1);

    $build = app(IdeaBoard::class)->buildRequest($theme);
    expect($build)->toContain("## WURK idea {$theme->code}", 'Salon & beauty', 'salon-hair-braids (1)', 'No-shows cost us', 'Do you take a deposit to secure a booking?: No, but I would like to 1', "Ships {$theme->code}");
});

it('marks an idea live when a release says "Ships IDEA-…", once, and queues the thank-you credits — first asker more', function () {
    ($this->send)();
    $other = $this->createTenant('braid-bar', name: 'Braid Bar');
    $theme = app(IdeaBoard::class)->createTheme('Take a deposit to secure a booking', null, 'salon-beauty', 'bookings', [Idea::query()->sole()->id], null);
    $later = Idea::query()->create(['tenant_id' => $other->id, 'category_key' => 'salon-beauty', 'area' => 'bookings', 'need' => 'Deposits for bookings please', 'theme_id' => $theme->id]);
    $later->forceFill(['created_at' => now()->addMinute()])->save();

    $log = "abc123\x1fSprint 103: deposits at booking\n\nShips {$theme->code}\x1e";
    expect(ShippedIdeas::parse($log))->toBe([$theme->code => 'abc123']);
    $first = app(ShippedIdeas::class)->apply(ShippedIdeas::parse($log), 'v1.2.0');
    $again = app(ShippedIdeas::class)->apply(ShippedIdeas::parse($log), 'v1.2.1');

    expect($first['shipped'])->toBe([$theme->code])->and($again['done_before'])->toBe([$theme->code])
        ->and($theme->refresh()->status)->toBe('live')->and($theme->live_in)->toBe('v1.2.0');
    $rewards = IdeaReward::query()->orderBy('credits', 'desc')->get();
    expect($rewards->pluck('tenant_id')->all())->toBe([$this->glow->id, $other->id])
        ->and($rewards->pluck('credits')->all())->toBe([100, 20])->and($rewards->pluck('status')->unique()->all())->toBe(['owed']);
    Mail::assertQueued(IdeaMail::class, fn (IdeaMail $m) => str_starts_with($m->subjectLine, 'You asked, we built it'));
});

it('pays the thank-you credits when HQ presses Pay, within the monthly limit, with a pop-up for the business', function () {
    config(['wurk.ideas.monthly_cap' => 110]);
    ($this->send)();
    $theme = app(IdeaBoard::class)->createTheme('Deposits', null, 'salon-beauty', 'bookings', [Idea::query()->sole()->id], null);
    app(IdeaBoard::class)->ship($theme, null, null);
    $reward = IdeaReward::query()->sole();

    $this->actingAs($this->hq)->post($this->admin("/ideas/rewards/{$reward->id}/pay"))->assertSessionHasNoErrors();
    $balance = app(TenantContext::class)->run($this->glow, fn () => app(CreditWallet::class)->balance()['balance_milli']);
    expect($reward->refresh()->status)->toBe('paid')->and($balance)->toBeGreaterThanOrEqual(100_000);

    $second = app(IdeaBoard::class)->createTheme('Sell gift vouchers', null, 'salon-beauty', 'shop', [Idea::query()->create(['tenant_id' => $this->glow->id, 'area' => 'shop', 'need' => 'Gift vouchers for birthdays'])->id], null);
    app(IdeaBoard::class)->ship($second, null, null);
    $this->actingAs($this->hq)->post($this->admin('/ideas/rewards/'.IdeaReward::query()->where('theme_id', $second->id)->sole()->id.'/pay'))->assertSessionHasErrors('reward'); // 100 + 100 > 110

    $this->actingAs($this->owner)->get($this->page)->assertInertia(fn (Assert $p) => $p->where('rewards.earned', 100)
        ->where('notices.items', fn ($items) => collect($items)->contains('kind', 'rewarded')));
});

it('answers a repeat of something already built, with how it works, and asks for more if it doesn’t cover it', function () {
    $theme = app(IdeaBoard::class)->createTheme('Take a deposit to secure a booking', 'Clients pay part of the price when they book.', 'salon-beauty', 'bookings', [], null);
    app(IdeaBoard::class)->update($theme, $theme->title, $theme->summary, 'live', null, 'Bookings → Settings → Deposits: choose an amount per service.');
    fakeAi('{"code": "'.$theme->code.'", "sure": true}');

    ($this->send)();
    $idea = Idea::query()->latest()->first();
    expect($idea->theme_id)->toBe($theme->id)->and($idea->matched_by)->toBe('ai')->and($idea->state)->toBe('answered')
        ->and($idea->reply)->toContain('already in WURK', 'Bookings → Settings → Deposits', 'tell us more');
    Mail::assertQueued(IdeaMail::class, fn (IdeaMail $m) => str_starts_with($m->subjectLine, 'Already in WURK'));
    expect(IdeaReward::query()->count())->toBe(0); // a repeat of something built earns nothing

    // "Tell us more" reaches HQ as its own idea; HQ can undo a wrong match.
    ($this->send)(['need' => 'Deposits, but refunded automatically when I cancel', 'follow_up_of' => $idea->id]);
    expect(Idea::query()->whereNotNull('follow_up_of')->sole()->theme_id)->toBeNull();
    $this->actingAs($this->hq)->post($this->admin("/ideas/{$idea->id}/unmatch"))->assertSessionHasNoErrors();
    expect($idea->refresh()->theme_id)->toBeNull()->and($idea->state)->toBe('open');
});

it('adds a repeat to a planned idea as another vote, and leaves unsure ones for HQ', function () {
    $theme = app(IdeaBoard::class)->createTheme('Take a deposit to secure a booking', null, 'salon-beauty', 'bookings', [], null);
    app(IdeaBoard::class)->update($theme, $theme->title, null, 'planned', null);
    // Ask WURK is off: only a close word match counts.
    ($this->send)(['need' => 'Take a deposit when clients secure a booking']);
    ($this->send)(['need' => 'I want a loyalty card for regulars']);

    expect(Idea::query()->where('theme_id', $theme->id)->count())->toBe(1)
        ->and(Idea::query()->whereNull('theme_id')->sole()->need)->toBe('I want a loyalty card for regulars')
        ->and(Idea::query()->where('theme_id', $theme->id)->sole()->reply)->toContain('it’s planned');
});

it('lets Ask WURK group the waiting ideas per industry', function () {
    ($this->send)(['need' => 'Deposits on bookings please']);
    ($this->send)(['need' => 'Charge a booking fee upfront']);
    $ids = Idea::query()->pluck('id')->all();
    fakeAi('[{"code": null, "title": "Take a deposit to secure a booking", "summary": "Clients pay part upfront.", "ideas": ["'.implode('","', $ids).'"]}]');

    $this->actingAs($this->hq)->post($this->admin('/ideas/auto-group'))->assertSessionHas('status');
    expect(IdeaTheme::query()->sole()->title)->toBe('Take a deposit to secure a booking')->and(Idea::query()->whereNull('theme_id')->count())->toBe(0);
});

it('names a business in the announcement only when the owner allowed it', function () {
    ($this->send)(['may_name' => true]);
    $other = $this->createTenant('braid-bar', name: 'Braid Bar');
    Idea::query()->create(['tenant_id' => $other->id, 'area' => 'bookings', 'need' => 'Deposits', 'may_name' => false]);
    $theme = app(IdeaBoard::class)->createTheme('Deposits at booking', null, 'salon-beauty', 'bookings', Idea::query()->pluck('id')->all(), null);

    expect(app(IdeaBoard::class)->announcement($theme))->toContain('salon & beauty businesses', 'suggested by Glow Salon and 1 more')->not->toContain('Braid Bar');
});

it('exports the filtered ideas with their build requests, never as spreadsheet formulas, for HQ only', function () {
    ($this->send)();
    app(IdeaBoard::class)->createTheme('=HYPERLINK("x")', null, 'salon-beauty', 'bookings', [Idea::query()->sole()->id], null);

    $csv = $this->actingAs($this->hq)->get($this->admin('/ideas/export?industry=salon-beauty&format=csv'))->assertOk()->streamedContent();
    expect($csv)->toContain('Build request', "'=HYPERLINK", 'Ships IDEA-');
    $md = $this->actingAs($this->hq)->get($this->admin('/ideas/export?format=md'))->assertOk()->streamedContent();
    expect($md)->toStartWith('# WURK owners’ ideas');

    $this->actingAs($this->staffWithRole('finance', 'money@wurk.co.za'))->get($this->admin('/ideas'))->assertForbidden();
});

it('emails HQ the week’s ideas on Mondays, and nothing when there are none', function () {
    app(PlatformSettings::class)->set('ideas.recipients', ['ops@wurk.co.za'], null);
    $this->artisan('ideas:weekly')->expectsOutput('Nothing to send.')->assertSuccessful();
    ($this->send)();
    $this->artisan('ideas:weekly')->assertSuccessful();
    Mail::assertSent(IdeaMail::class, fn (IdeaMail $m) => $m->hasTo('ops@wurk.co.za') && $m->subjectLine === 'Owners’ ideas this week: 1 new'
        && str_contains(implode("\n", $m->lines), '1 Salon & beauty'));
});

it('notes what a prospect asked WURK’s website chat for and WURK doesn’t do, without who they are', function () {
    $tool = app(NoteMissingFeatureTool::class);
    $out = $tool->run(['need' => 'Job cards: assign jobs to mechanics and update customers as the car moves along', 'industry' => 'car-mechanics', 'area' => 'other'], ['conversation' => 'c1']);

    $idea = Idea::query()->sole();
    expect($out['noted'])->toBeTrue()->and($idea->tenant_id)->toBeNull()->and($idea->source)->toBe('prospect')->and($idea->category_key)->toBe('car-mechanics');
    $tool->run(['need' => 'Another thing they asked for here'], ['conversation' => 'c1']);
    $tool->run(['need' => 'And a third thing they asked for'], ['conversation' => 'c1']);
    expect($tool->run(['need' => 'A fourth thing from the same chat'], ['conversation' => 'c1'])['noted'])->toBeFalse(); // three per chat

    $theme = app(IdeaBoard::class)->createTheme('Job cards for workshops', null, 'car-mechanics', 'other', [$idea->id], null);
    expect(app(IdeaBoard::class)->buildRequest($theme))->toContain('and 1 prospect in the website chat');
    app(IdeaBoard::class)->ship($theme, null, null);
    expect(IdeaReward::query()->count())->toBe(0); // nobody to pay
    $this->actingAs($this->hq)->get($this->admin('/ideas'))->assertInertia(fn (Assert $p) => $p->where('ideas', fn ($ideas) => collect($ideas)->contains('business', 'Prospect (website chat)')));
});
