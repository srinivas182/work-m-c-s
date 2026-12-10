<?php

declare(strict_types=1);

use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Process;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Mail\ChatHandoffMail;
use Wurk\Website\Models\ChatAnswer;
use Wurk\Website\Models\ChatHandoff;
use Wurk\Website\Models\Page;
use Wurk\Website\Models\Site;
use Wurk\Website\Support\ChatBot;
use Wurk\Website\Support\Pages;
use Wurk\Website\Support\SiteBuilder;

uses(InteractsWithShards::class, InteractsWithIdentity::class);

beforeEach(function () {
    // Like the real renderer: report each block's final values, filling the hours section's defaults
    // (Monday–Friday 08:00–17:00, Saturday 08:00–13:00, Sunday closed) when the template leaves them out.
    Process::fake(['*' => function (PendingProcess $process) {
        $blocks = array_map(function (array $b) {
            if ($b['type'] === 'OpeningHours' && ! isset($b['props']['hours'])) {
                $b['props']['hours'] = [...array_fill(0, 5, ['opens' => '08:00', 'closes' => '17:00']), ['opens' => '08:00', 'closes' => '13:00'], ['opens' => '', 'closes' => '']];
            }

            return ['type' => $b['type'], 'props' => $b['props']];
        }, json_decode((string) $process->input, true)['document']['blocks']);

        return Process::result(output: (string) json_encode(['html' => '<main></main>', 'fonts' => [], 'blocks' => $blocks]));
    }]);
    $this->artisan('website:install-templates', ['--only' => ['salon-hair-braids']]);
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $this->ctx = app(TenantContext::class);
    $this->base = 'http://glow-salon.'.config('wurk.domains.root');
    $this->ctx->run($this->glow, fn () => app(SiteBuilder::class)->apply('salon-hair-braids'));
    $this->launch = fn () => $this->ctx->run($this->glow, function () {
        $pages = app(Pages::class);
        foreach (Page::query()->get() as $page) {
            $doc = json_decode((string) $page->draft, true);
            foreach ($doc['blocks'] as &$b) {
                if ($b['type'] === 'Contact') {
                    $b['props']['phone'] = '082 555 0101';
                }
                if ($b['type'] === 'ServicesPrices' && $b['props']['items'] !== []) {
                    $b['props']['items'][0]['price'] = 45000;
                    $b['props']['items'][0]['name'] = 'Knotless braids </script><script>alert(1)</script>';
                    $b['props']['items'][] = ['name' => 'Consultation', 'description' => '', 'duration' => '', 'price' => 0, 'from' => false];
                }
            }
            unset($b);
            $pages->saveDraft($page, $doc, $page->draft_revision, null);
            $pages->publish($page->refresh(), null, null);
        }
    });
    $this->turnOn = fn (array $extra = []) => $this->ctx->run($this->glow, function () use ($extra) {
        $site = Site::query()->firstOrFail();
        $site->update(['settings' => array_replace_recursive((array) $site->settings, ['chat' => ['enabled' => true]], $extra)]);
        app(ChatBot::class)->ensureReady();
    });
    $this->turnOff = fn () => $this->ctx->run($this->glow, function () {
        $site = Site::query()->firstOrFail();
        $site->update(['settings' => array_replace_recursive((array) $site->settings, ['chat' => ['enabled' => false]])]);
    });
    $this->config = fn () => $this->getJson($this->base.'/chat')->assertOk()->json();
});

it('is on for every website (28.5) until the owner or the package switches it off, and answers from what the business published', function () {
    ($this->launch)();
    $this->getJson($this->base.'/chat')->assertOk();
    ($this->turnOff)();
    $this->getJson($this->base.'/chat')->assertNotFound();
    ($this->turnOn)();
    // A package without the chatbot (28.2): off, whatever the owner's switch says.
    DB::table('entitlement_overrides')->where('tenant_id', $this->glow->id)->where('module_key', 'chatbot')->update(['granted' => false]);
    app(Entitlements::class)->flush();
    $this->getJson($this->base.'/chat')->assertNotFound();
    DB::table('entitlement_overrides')->where('tenant_id', $this->glow->id)->where('module_key', 'chatbot')->update(['granted' => true]);
    app(Entitlements::class)->flush();
    $c = ($this->config)();
    $labels = array_column($c['buttons'], 'label');
    expect($labels)->toContain('Prices', 'Call us')->not->toContain('Opening hours') // hours aren't confirmed
        ->and(collect($c['buttons'])->firstWhere('label', 'Prices')['answer'])->toContain('R450')
        ->and(collect($c['buttons'])->firstWhere('label', 'Call us')['link'])->toBe(['kind' => 'call', 'href' => 'tel:0825550101'])
        ->and($c['reply'])->toBe('We’ll get back to you as soon as we can.')
        ->and(collect($c['keywords'])->pluck('words')->flatten()->all())->toContain('how much', 'call');
});

it('uses confirmed opening hours for an answer and for reply times', function () {
    ($this->launch)();
    ($this->turnOn)(['checklist' => ['hours' => true]]);
    $c = ($this->config)();
    expect(collect($c['buttons'])->firstWhere('label', 'Opening hours')['answer'])->toStartWith('We’re open 08:00–17:00')
        ->and($c['reply'])->toStartWith('We’ll get back to you during our opening hours (08:00–17:00');
});

it('follows the facts unless the owner rewrote an answer, and links only to the site’s own pages', function () {
    ($this->launch)();
    ($this->turnOn)();
    $this->ctx->run($this->glow, function () {
        ChatAnswer::query()->where('label', 'Prices')->update(['answer' => 'Ask us for a quote.', 'edited' => true]);
        ChatAnswer::query()->create(['kind' => 'button', 'label' => 'Gallery', 'answer' => 'See our work.', 'link_kind' => 'page', 'link_target' => '/nope', 'position' => 9]);
        $pages = app(Pages::class);
        foreach (Page::query()->get() as $page) {
            $doc = json_decode((string) $page->draft, true);
            foreach ($doc['blocks'] as &$b) {
                if ($b['type'] === 'Contact') {
                    $b['props']['phone'] = '083 000 0000';
                }
            }
            unset($b);
            $pages->saveDraft($page, $doc, $page->draft_revision, null);
            $pages->publish($page->refresh(), null, null);
        }
    });
    $c = ($this->config)();
    expect(collect($c['buttons'])->firstWhere('label', 'Call us')['answer'])->toBe('Call us on 083 000 0000.')   // followed the facts
        ->and(collect($c['buttons'])->firstWhere('label', 'Prices')['answer'])->toBe('Ask us for a quote.')         // the owner's words kept
        ->and(collect($c['buttons'])->firstWhere('label', 'Gallery')['link'])->toBeNull();                         // not one of the site's pages
});

it('hands a chat to a person: stored with consent, a contact and lead, and the owner emailed — spam and missing details refused', function () {
    Mail::fake();
    ($this->launch)();
    $chat = ['name' => 'Sipho', 'phone' => '082 555 0101', 'message' => 'Can I book a wedding party of 6?', 'consent' => '1',
        'transcript' => [['from' => 'bot', 'text' => 'Hi! How can we help?'], ['from' => 'visitor', 'text' => 'wedding group booking']]];
    ($this->turnOff)();
    $this->postJson($this->base.'/chat/handoff', $chat)->assertNotFound(); // off
    ($this->turnOn)(['enquiry_email' => 'owner@glow.co.za']);
    // 28.5: the phones of the people who answer chats buzz too.
    $push = new class implements PushNotifications
    {
        /** @var list<array{string, string, string}> */
        public array $sent = [];

        public function notify(string $kind, string $title, string $body, string $url, ?string $permission = null, array $also = [], ?string $except = null, ?string $branchId = null): void
        {
            $this->sent[] = [$kind, $title, $body];
        }
    };
    app()->instance(PushNotifications::class, $push);

    $this->postJson($this->base.'/chat/handoff', [...$chat, 'consent' => null])->assertStatus(422)->assertJsonValidationErrors('consent');
    $this->postJson($this->base.'/chat/handoff', [...$chat, 'phone' => null])->assertStatus(422)->assertJsonValidationErrors('phone');
    $this->postJson($this->base.'/chat/handoff', [...$chat, 'website' => 'spam.example'])->assertOk(); // a bot: “accepted”, nothing kept
    expect($this->ctx->run($this->glow, fn () => ChatHandoff::query()->count()))->toBe(0);

    $this->postJson($this->base.'/chat/handoff', $chat)->assertOk()->assertJsonPath('reply', 'Thanks — we’ll get back to you as soon as we can.');
    $this->ctx->run($this->glow, function () {
        $h = ChatHandoff::query()->sole();
        $db = DB::connection(app(TenantContext::class)->connectionName());
        expect($h->transcript)->toHaveCount(2)->and($h->contact_id)->not->toBeNull()->and($h->marketing_consent_at)->toBeNull()
            ->and($db->table('contact_links')->where('source_type', 'chat')->count())->toBe(1)
            ->and($db->table('leads')->value('title'))->toBe('Chat: Sipho')->and($db->table('leads')->value('source'))->toBe('chat');
    });
    expect($push->sent)->toBe([['chat', 'New message from your website', 'Sipho · Website chat']]);
    Mail::assertSent(ChatHandoffMail::class, fn ($m) => $m->hasTo('owner@glow.co.za')
        && str_contains($m->render(), 'Them: wedding group booking') && str_contains($m->render(), 'Can I book a wedding party of 6?'));
});

it('counts taps on the business’s own buttons only — anonymously', function () {
    ($this->launch)();
    ($this->turnOn)();
    $this->postJson($this->base.'/chat/tap', ['label' => 'Prices'])->assertOk();
    $this->postJson($this->base.'/chat/tap', ['label' => 'Prices'])->assertOk();
    $this->postJson($this->base.'/chat/tap', ['label' => 'Not a button'])->assertOk();
    $rows = $this->ctx->run($this->glow, fn () => DB::connection(app(TenantContext::class)->connectionName())->table('chat_taps')->get(['label', 'taps'])->map(fn ($r) => (array) $r)->all());
    expect($rows)->toBe([['label' => 'Prices', 'taps' => 2]]);
});

it('lets the owner design the chat: settings, answers (rewritten only when changed), limits, and see hand-offs in Chats', function () {
    ($this->launch)();
    $owner = $this->person();
    $this->member($owner, $this->glow);
    $package = app(PackageCatalog::class)->create([
        'key' => 'starter', 'name' => 'Starter', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 29900, 'yearly_price_cents' => 299000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 3,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 0, 'referral_max_levels' => 7,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'chatbot', 'loyalty', 'reviews', 'money', 'shifts', 'customer-portal', 'reports'],
    ], null);
    app(Catalog::class)->subscribe($this->glow->id, $package->id, 'monthly', allowTrial: true);
    $this->ctx->run($this->glow, fn () => app(Team::class)->add($owner->id, 'Owner', 'owner'));
    $base = $this->app('/glow-salon/website/chat');

    $page = $this->actingAs($owner)->get($base)->assertInertia(fn ($p) => $p->component('Website::Chat')->where('settings.enabled', true));
    $answers = $page->viewData('page')['props']['answers'];
    expect(array_column($answers, 'label'))->toContain('Prices', 'Call us');

    $this->actingAs($owner)->put("{$base}/settings", ['enabled' => true, 'greeting' => 'Hello!', 'fallback' => 'Ask a person?', 'hidden' => ['/'], 'leads' => false])
        ->assertSessionHas('status', 'Chat saved — it’s on your website.');
    $this->getJson($this->base.'/chat')->assertOk()->assertJsonPath('greeting', 'Hello!')->assertJsonPath('hidden', ['/']);

    $rows = array_map(fn ($a) => $a['label'] === 'Prices' ? [...$a, 'answer' => 'Ask us for a quote.'] : $a, $answers);
    $rows[] = ['kind' => 'keyword', 'label' => null, 'keywords' => 'parking, park', 'answer' => 'There’s free parking behind the salon.', 'link_kind' => 'none', 'link_target' => null];
    $this->actingAs($owner)->put("{$base}/answers", ['answers' => $rows])->assertSessionHas('status', 'Answers saved.');
    $this->ctx->run($this->glow, function () {
        expect(ChatAnswer::query()->where('label', 'Prices')->value('edited'))->toBeTrue()
            ->and(ChatAnswer::query()->where('label', 'Call us')->value('edited'))->toBeFalse(); // unchanged: still follows the facts
    });
    expect(collect($this->getJson($this->base.'/chat')->json('keywords'))->firstWhere('words', ['parking', 'park'])['answer'])->toBe('There’s free parking behind the salon.');

    $nine = array_map(fn ($i) => ['kind' => 'button', 'label' => "B{$i}", 'keywords' => null, 'answer' => 'x', 'link_kind' => 'none', 'link_target' => null], range(1, 9));
    $this->actingAs($owner)->put("{$base}/answers", ['answers' => $nine])->assertSessionHasErrors(['answers' => 'Up to 8 buttons — turn some into keyword answers.']);

    $this->postJson($this->base.'/chat/handoff', ['name' => 'Sipho', 'phone' => '082 555 0101', 'consent' => '1', 'transcript' => [['from' => 'visitor', 'text' => 'hi']]])->assertOk();
    $this->actingAs($owner)->get($this->app('/glow-salon/website/chats'))->assertInertia(fn ($p) => $p->component('Website::Chats')->where('chats.0.name', 'Sipho')->where('chats.0.lead_id', null));
});

it('puts the chat on published pages when on (not where hidden), and switching it changes the page’s ETag', function () {
    ($this->launch)();
    ($this->turnOff)();
    $home = $this->get($this->base.'/')->assertOk();
    $etagOff = $home->headers->get('ETag');
    expect($home->getContent())->not->toContain('data-chat-open');

    ($this->turnOn)();
    $on = $this->get($this->base.'/')->assertOk();
    expect($on->getContent())->toContain('data-chat-open')->toContain('aria-label="Chat with us"')
        ->and($on->headers->get('ETag'))->not->toBe($etagOff); // browsers fetch the page again

    $this->ctx->run($this->glow, function () {
        $site = Site::query()->firstOrFail();
        $site->update(['settings' => array_replace_recursive((array) $site->settings, ['chat' => ['hidden' => ['/']]])]);
    });
    expect($this->get($this->base.'/')->getContent())->not->toContain('data-chat-open'); // hidden on the home page
});

it('sends "can I book" to the booking page and "where’s my car" to Track my job (Sprint 107)', function () {
    ($this->launch)();
    ($this->turnOn)();
    $c = ($this->config)();
    $book = collect($c['keywords'])->first(fn ($k) => in_array('book', $k['words'], true));
    expect($book)->not->toBeNull()->and($book['link']['kind'])->toBe('page')
        ->and(collect($c['keywords'])->first(fn ($k) => in_array('my car', $k['words'], true)))->toBeNull(); // no Jobs in this package

    DB::table('entitlement_overrides')->insert(['tenant_id' => $this->glow->id, 'module_key' => 'jobs', 'granted' => true, 'reason' => 'test', 'created_at' => now(), 'updated_at' => now()]);
    app(Entitlements::class)->flush();
    $track = collect(($this->config)()['keywords'])->first(fn ($k) => in_array('my car', $k['words'], true));
    expect($track['link'])->toBe(['kind' => 'page', 'href' => '/track'])->and($track['answer'])->toContain('job number');
});
