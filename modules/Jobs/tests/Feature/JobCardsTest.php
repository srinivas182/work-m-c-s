<?php

declare(strict_types=1);

use Wurk\Jobs\Models\JobEvent;
use Wurk\Jobs\Models\JobSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Ai\Contracts\Ai;
use Wurk\Ai\Contracts\Transcript;
use Wurk\Credits\Contracts\CreditWallet;
use Wurk\Help\Contracts\HelpSearch;
use Wurk\Jobs\Events\JobsSwitchedOn;
use Wurk\Jobs\Models\Job;
use Wurk\Jobs\Models\JobItem;
use Wurk\Jobs\Receptionist\JobStatusTool;
use Wurk\Jobs\Receptionist\RequestJobTool;
use Wurk\Jobs\Support\Jobs;
use Wurk\Jobs\Support\JobSettingsStore;
use Wurk\Jobs\Support\JobTeam;
use Wurk\Messaging\Contracts\Messenger;
use Wurk\Messaging\Contracts\SendResult;
use Wurk\Money\Models\Invoice;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\BusinessFacts;
use Wurk\Platform\Contracts\JobRequests;
use Wurk\Platform\Contracts\ReceptionistRefused;
use Wurk\Tenancy\Contracts\TenantContext;

/*
 * Sprint 103: job cards. A request (back office, or the AI receptionist in the chat), a quote the customer approves line
 * by line on a link with no login, assigning, stages the customer is told about, a conversation both ways, an invoice.
 */

uses(InteractsWithIdentity::class, InteractsWithShards::class);

function workshopFacts(string $category): void
{
    app()->instance(BusinessFacts::class, new class($category) implements BusinessFacts
    {
        public function __construct(private string $category) {}

        public function collect(): array
        {
            return [];
        }

        public function category(): ?string
        {
            return $this->category;
        }

        public function template(): ?string
        {
            return null;
        }
    });
}

beforeEach(function () {
    Mail::fake();
    workshopFacts('car-mechanics');
    $this->createShards(1);
    $this->shop = $this->createTenant('zulu-motors', name: 'Zulu Motors');
    $this->owner = $this->person(['email' => 'owner@zulu.co.za', 'phone' => '+27821110000', 'first_name' => 'Bongani']);
    $this->member($this->owner, $this->shop);
    $this->sipho = $this->person(['email' => 'sipho@zulu.co.za', 'phone' => '+27821110001', 'first_name' => 'Sipho']);
    $this->member($this->sipho, $this->shop);
    $this->thabo = $this->person(['email' => 'thabo@zulu.co.za', 'phone' => '+27821110002', 'first_name' => 'Thabo']);
    $this->member($this->thabo, $this->shop);
    $pkg = app(PackageCatalog::class)->create([
        'key' => 'start', 'name' => 'Start', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 26000, 'yearly_price_cents' => 260000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 5,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 0, 'referral_max_levels' => 1,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'crm', 'chatbot', 'money', 'jobs'],
    ], null);
    app(Catalog::class)->subscribe($this->shop->id, $pkg->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $this->in = fn (callable $f) => app(TenantContext::class)->run($this->shop, $f);
    ($this->in)(function () {
        app(Team::class)->add($this->owner->id, 'Bongani', 'owner');
        app(Team::class)->add($this->sipho->id, 'Sipho', 'staff');
        app(Team::class)->add($this->thabo->id, 'Thabo', 'staff');
        app(CreditWallet::class)->grant('purchase', 100000, 'buy:1', 'Purchase');
    });
    $this->messenger = new class implements Messenger
    {
        /** @var list<array{0: string, 1: string}> */
        public array $sms = [];

        public function sms(string $to, string $text, string $purpose): SendResult
        {
            $this->sms[] = [$to, $text];

            return SendResult::sent('s1');
        }

        public function whatsappTemplate(string $to, string $template, array $parameters, string $purpose, string $language = 'en'): SendResult
        {
            return SendResult::failed('none');
        }

        public function channelActive(string $channel): bool
        {
            return $channel === 'sms';
        }
    };
    $this->app->instance(Messenger::class, $this->messenger);
    $this->jobsPage = $this->app('/zulu-motors/jobs');
    $this->newJob = fn (array $data = []) => $this->actingAs($this->owner)->post($this->jobsPage, [
        'customer_name' => 'Lerato Dube', 'customer_phone' => '082 555 1234', 'kind' => 'bring_in',
        'subject' => 'VW Polo 2016', 'registration' => 'CA 123-456', 'problem' => 'Brakes squeal when stopping', ...$data,
    ]);
});

it('opens a job from the back office, tells the customer with their link, and shows it on the board', function () {
    ($this->newJob)()->assertRedirect()->assertSessionHas('status');
    $job = ($this->in)(fn () => Job::query()->sole());
    expect($job->label())->toBe('JOB-0001')->and($job->customer_phone)->toBe('+27825551234')->and($job->details)->toBe(['registration' => 'CA 123-456'])
        ->and($job->stage)->toBe('received')->and($job->contact_id)->not->toBeNull();
    expect($this->messenger->sms)->toHaveCount(1)->and($this->messenger->sms[0][1])->toContain('Zulu Motors', 'JOB-0001', '/job/'.$job->id);

    $this->actingAs($this->owner)->get($this->jobsPage)->assertInertia(fn (Assert $p) => $p->component('Jobs::Board')
        ->where('enabled', true)->where('jobs.0.label', 'JOB-0001')->where('stages.5.label', 'Ready for collection'));
});

it('lets the customer approve part of the quote on their link, with no login, and starts the work', function () {
    ($this->newJob)();
    [$job, $link, $brakes, $discs] = ($this->in)(function () {
        $job = Job::query()->sole();
        $jobs = app(Jobs::class);
        $brakes = $jobs->addItem($job, ['description' => 'Front brake pads', 'kind' => 'part', 'unit_cents' => 85000]);
        $discs = $jobs->addItem($job, ['description' => 'Skim discs', 'kind' => 'labour', 'quantity' => 1.5, 'unit_cents' => 40000]);

        return [$job, $jobs->link($job), $brakes, $discs];
    });
    $this->actingAs($this->owner)->post($this->jobsPage."/{$job->id}/quote")->assertSessionHas('status');
    expect(end($this->messenger->sms)[1])->toContain('R1 450.00');

    auth()->logout();
    $page = $this->get($link)->assertOk()->assertSee('Front brake pads')->assertSee('R600.00')->assertSee('Approve');
    $approveUrl = html_entity_decode((string) Str::between($page->getContent(), 'action="', '" class="card"'));
    $this->post($approveUrl, ['approve' => [$brakes->id]])->assertOk()->assertSee('approved');

    ($this->in)(function () use ($job, $brakes, $discs) {
        expect($job->refresh()->quote_status)->toBe('partly')->and($job->stage)->toBe('in_progress')
            ->and(JobItem::query()->find($brakes->id)->status)->toBe('approved')->and(JobItem::query()->find($discs->id)->status)->toBe('declined')
            ->and(app(Jobs::class)->due($job))->toBe(85000);
    });
    expect($this->get(str_replace('zulu-motors.', 'zulu-motorz.', $link))->status())->toBeIn([403, 404]); // the link only works as sent
});

it('assigns a job: staff see only their own; the customer hears at the stages that matter, and can message', function () {
    ($this->newJob)();
    $job = ($this->in)(fn () => Job::query()->sole());
    $this->actingAs($this->owner)->post($this->jobsPage."/{$job->id}/assign", ['assigned_to' => $this->sipho->id])->assertRedirect();

    $this->actingAs($this->sipho)->get($this->jobsPage)->assertInertia(fn (Assert $p) => $p->where('mine', true)->has('jobs', 1));
    $this->actingAs($this->thabo)->get($this->jobsPage)->assertInertia(fn (Assert $p) => $p->has('jobs', 0));
    $this->actingAs($this->thabo)->get($this->jobsPage."/{$job->id}")->assertForbidden();

    $sent = count($this->messenger->sms);
    $this->actingAs($this->sipho)->post($this->jobsPage."/{$job->id}/stage", ['stage' => 'checking'])->assertRedirect(); // not a "tell" stage for workshops
    expect($this->messenger->sms)->toHaveCount($sent);
    $this->actingAs($this->sipho)->post($this->jobsPage."/{$job->id}/stage", ['stage' => 'parts', 'note' => 'Pads arrive tomorrow'])->assertRedirect();
    expect(end($this->messenger->sms)[1])->toContain('Waiting for parts');

    $link = ($this->in)(fn () => app(Jobs::class)->link($job));
    auth()->logout();
    $page = $this->get($link)->assertSee('Waiting for parts')->assertSee('Pads arrive tomorrow');
    $this->post(html_entity_decode((string) Str::between($page->getContent(), '<form method="post" action="', '">'."\n".'    <label for="text"')), ['text' => 'Can I fetch it Friday?'])->assertOk()->assertSee('Can I fetch it Friday?');
    $this->actingAs($this->sipho)->get($this->jobsPage."/{$job->id}")->assertInertia(fn (Assert $p) => $p->where('events', fn ($events) => collect($events)->contains(fn ($e) => $e['from_customer'] && $e['body'] === 'Can I fetch it Friday?')));
});

it('turns the approved work into an invoice the customer can pay from their job page', function () {
    ($this->newJob)();
    $job = ($this->in)(function () {
        $job = Job::query()->sole();
        app(Jobs::class)->addItem($job, ['description' => 'Service', 'unit_cents' => 120000]);
        app(Jobs::class)->addItem($job, ['description' => 'Labour', 'quantity' => 1.5, 'unit_cents' => 50000]);

        return $job;
    });
    $this->actingAs($this->owner)->post($this->jobsPage."/{$job->id}/invoice", ['send' => true])->assertSessionHas('status');

    ($this->in)(function () use ($job) {
        $invoice = Invoice::query()->sole();
        expect($job->refresh()->invoice_id)->toBe($invoice->id)->and($invoice->total_cents)->toBe(195000)
            ->and($invoice->lines[1]['description'])->toBe('Labour (1.5 × R500.00)');
    });
    $this->actingAs($this->owner)->post($this->jobsPage."/{$job->id}/invoice")->assertSessionHasErrors('invoice');
});

it('lets the business’s AI receptionist open a job and tell customers where theirs is', function () {
    [$opened, $status] = ($this->in)(function () {
        $opened = app(RequestJobTool::class)->run(['name' => 'Lerato Dube', 'phone' => '0825551234', 'subject' => 'Toyota Corolla', 'problem' => 'Service due', 'agreed_to_be_contacted' => true],
            ['conversation' => 'c1', 'channel' => 'web', 'customer' => []]);
        $status = app(JobStatusTool::class)->run(['job_number' => 'job-0001', 'check' => '1234'], ['conversation' => 'c1', 'channel' => 'web', 'customer' => []]); // last 4 digits
        $onWhatsApp = app(JobStatusTool::class)->run([], ['conversation' => 'c3', 'channel' => 'whatsapp', 'customer' => ['phone' => '+27825551234', 'verified' => true]]);
        expect($onWhatsApp['jobs'][0]['job'])->toBe('JOB-0001');

        return [$opened, $status];
    });
    expect($opened['job'])->toBe('JOB-0001')->and($opened['card']['action']['url'])->toContain('/job/')
        ->and($status['jobs'][0]['stage'])->toBe('Booked in')
        ->and(($this->in)(fn () => Job::query()->sole()->source))->toBe('chat');

    ($this->in)(fn () => expect(fn () => app(JobStatusTool::class)->run(['job_number' => 'JOB-0001', 'check' => '9999'], ['conversation' => 'c2', 'channel' => 'web', 'customer' => []]))
        ->toThrow(ReceptionistRefused::class)); // the number alone isn't enough: someone else's job stays private
    ($this->in)(fn () => expect(fn () => app(JobStatusTool::class)->run(['job_number' => 'JOB-0001'], ['conversation' => 'c2', 'channel' => 'web', 'customer' => []]))
        ->toThrow(ReceptionistRefused::class));
});

it('is on by default for workshops and trades, off for a salon until the owner switches it on, with its own stage names', function () {
    Event::fake([JobsSwitchedOn::class]);
    expect(($this->in)(fn () => app(JobSettingsStore::class)->enabled()))->toBeTrue();
    workshopFacts('salon-beauty');
    expect(($this->in)(fn () => app(JobSettingsStore::class)->enabled()))->toBeFalse();
    $this->actingAs($this->owner)->get($this->app('/zulu-motors'))->assertInertia(fn (Assert $p) => $p->where('navigation', fn ($nav) => ! str_contains(json_encode($nav), '"Jobs","href"')));

    $this->actingAs($this->owner)->put($this->jobsPage.'/settings', ['enabled' => true, 'stages' => [['key' => 'ready', 'label' => 'Ready to fetch', 'tell' => true]]])->assertSessionHas('status');
    expect(($this->in)(fn () => app(JobSettingsStore::class)->stage('ready')['label']))->toBe('Ready to fetch')
        ->and(($this->in)(fn () => app(JobSettingsStore::class)->enabled()))->toBeTrue();
    Event::assertDispatched(JobsSwitchedOn::class); // the site's footer gets "Track my job" (Sprint 112)
});

it('opens a job from the website form when the business has jobs on its board though its industry starts with them off (Sprint 112, W-15)', function () {
    workshopFacts('salon-beauty');
    expect(($this->in)(fn () => app(JobRequests::class)->fromWebsite('Lindiwe', '0820000000', null, 'Quote', 'Brakes squeal')))->toBeNull(); // no jobs yet
    ($this->newJob)();
    $made = ($this->in)(fn () => app(JobRequests::class)->fromWebsite('Lindiwe', '0820000000', null, 'Quote', 'Brakes squeal'));
    expect($made)->not->toBeNull()->and(($this->in)(fn () => app(JobRequests::class)->usesJobs()))->toBeTrue()
        ->and(($this->in)(fn () => JobEvent::query()->where('type', 'created')->where('job_id', Job::query()->where('source', 'form')->value('id'))->first()?->from_customer))->toBeTrue(); // the customer's words (113)
});

// ── Sprint 104: the team's phone, nudges and follow-ups ─────────────────────────────────────────────────────────────

it('takes photos from the phone: the team sees them all, the customer only the shared ones', function () {
    Storage::fake('local');
    ($this->newJob)();
    $job = ($this->in)(fn () => Job::query()->sole());
    $this->actingAs($this->owner)->post($this->jobsPage."/{$job->id}/photos", ['photo' => UploadedFile::fake()->image('pads.jpg'), 'caption' => 'Worn pads', 'share' => true])->assertRedirect();
    $this->actingAs($this->owner)->post($this->jobsPage."/{$job->id}/photos", ['photo' => UploadedFile::fake()->image('inside.jpg'), 'share' => false])->assertRedirect();

    $events = $this->actingAs($this->owner)->get($this->jobsPage."/{$job->id}")->viewData('page')['props']['events'];
    $photos = collect($events)->whereNotNull('photo')->values();
    expect($photos)->toHaveCount(2);
    $this->actingAs($this->owner)->get($this->app($photos[0]['photo']))->assertOk();

    $link = ($this->in)(fn () => app(Jobs::class)->link($job));
    auth()->logout();
    $page = $this->get($link)->assertSee('Worn pads');
    preg_match_all('#src="([^"]+/photos/[^"]+)"#', $page->getContent(), $m);
    expect($m[1])->toHaveCount(1);
    $this->get(html_entity_decode($m[1][0]))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('writes down a mechanic’s voice note with WURK AI, as a note or a message to the customer', function () {
    app()->instance(Ai::class, new class implements Ai
    {
        public function run(string $task, string $system, string $prompt, int $maxTokens = 4000, ?string $tenantId = null): string
        {
            return '';
        }

        public function see(string $task, string $system, string $prompt, string $image, string $mime, int $maxTokens = 1000, ?string $tenantId = null): string
        {
            return '';
        }

        public function image(string $prompt, ?string $tenantId = null): string
        {
            return '';
        }

        public function transcribe(string $audio, string $mime, ?float $seconds = null, ?string $tenantId = null): Transcript
        {
            return new Transcript('Front pads are down to two millimetres, discs are fine.', 'en', 0.95);
        }
    });
    ($this->newJob)();
    $job = ($this->in)(fn () => Job::query()->sole());
    $sent = count($this->messenger->sms);
    $this->actingAs($this->owner)->post($this->jobsPage."/{$job->id}/voice", ['audio' => UploadedFile::fake()->create('note.webm', 20, 'audio/webm'), 'to_customer' => true])->assertSessionHasNoErrors();
    expect($this->messenger->sms)->toHaveCount($sent + 1)->and(end($this->messenger->sms)[1])->toContain('two millimetres');
});

it('suggests the team member with the fewest open jobs, and nudges before a job runs late or a quote is forgotten', function () {
    ($this->newJob)();
    ($this->newJob)(['subject' => 'Toyota Hilux']);
    [$polo, $hilux] = ($this->in)(fn () => Job::query()->orderBy('number')->get()->all());
    ($this->in)(fn () => app(Jobs::class)->assign($polo, $this->sipho->id, $this->owner->id));
    $suggested = ($this->in)(fn () => app(JobTeam::class)->suggest());
    expect($suggested['id'])->not->toBe($this->sipho->id)->and($suggested['open'])->toBe(0);

    ($this->in)(function () use ($polo, $hilux) {
        $polo->forceFill(['ready_by' => now()->addMinutes(20)])->save();
        app(Jobs::class)->addItem($hilux, ['description' => 'Clutch', 'unit_cents' => 450000]);
        app(Jobs::class)->sendQuote($hilux, null);
    });
    $sent = count($this->messenger->sms);
    $this->travel(25)->hours();
    $this->artisan('jobs:nudges')->expectsOutput('1 late warning(s), 1 quote reminder(s).')->assertSuccessful();
    $this->artisan('jobs:nudges')->expectsOutput('0 late warning(s), 0 quote reminder(s).')->assertSuccessful(); // once each
    expect($this->messenger->sms)->toHaveCount($sent + 1)->and(end($this->messenger->sms)[1])->toContain('waiting for your OK');

    $this->actingAs($this->owner)->post($this->jobsPage."/{$polo->id}/late", ['ready_by' => now()->addHours(3)->format('Y-m-d H:i')])->assertSessionHas('status');
    expect(end($this->messenger->sms)[1])->toContain('taking longer than we said');
});

it('lists work the customer said “not now” to a month ago, and follows it up with one tap; and keeps score', function () {
    ($this->newJob)();
    $job = ($this->in)(function () {
        $job = Job::query()->sole();
        $jobs = app(Jobs::class);
        $pads = $jobs->addItem($job, ['description' => 'Brake pads', 'unit_cents' => 85000]);
        $jobs->addItem($job, ['description' => 'New tyres', 'unit_cents' => 400000]);
        $jobs->promise($job, now()->addDay(), null);
        $jobs->sendQuote($job, null);
        $jobs->decide($job->refresh(), [$pads->id], true, null);
        $jobs->moveTo($job, 'ready', null);
        $jobs->moveTo($job, 'done', null);

        $job->forceFill(['closed_at' => now()->subDays(31)])->save(); // finished a month ago

        return $job;
    });
    $board = $this->actingAs($this->owner)->get($this->jobsPage)->viewData('page')['props'];
    expect($board['followUps'][0]['declined'])->toBe(['New tyres'])->and($board['followUps'][0]['total'])->toBe('R4 000.00');

    $this->actingAs($this->owner)->post($this->jobsPage."/{$job->id}/follow-up")->assertSessionHas('status');
    expect(end($this->messenger->sms)[1])->toContain('Last time we suggested');
    expect($this->actingAs($this->owner)->get($this->jobsPage)->viewData('page')['props']['followUps'])->toBe([]);

    expect(($this->in)(fn () => app(JobTeam::class)->stats()))->toBe(['on_time' => 100, 'approved' => 100, 'done' => 0]); // ready on time, quote (partly) approved; finished over 30 days ago
});

// ── Sprint 105: on the website ──────────────────────────────────────────────────────────────────────────────────────

it('opens a job from the website’s quote form, with the link on the thank-you page', function () {
    $this->post($this->app('/forms/zulu-motors/quote'), ['name' => 'Lerato Dube', 'phone' => '082 555 1234', 'service' => 'Brakes',
        'message' => 'Squealing when I stop', 'answers' => [['q' => 'Registration', 'a' => 'CA 123-456']], 'consent' => '1'])
        ->assertOk()->assertSee('JOB-0001')->assertSee('Follow your job');
    $job = ($this->in)(fn () => Job::query()->sole());
    expect($job->source)->toBe('form')->and($job->subject)->toBe('Brakes')->and($job->problem)->toContain('Registration: CA 123-456', 'Squealing');

    workshopFacts('salon-beauty'); // a salon's quote form stays an enquiry once jobs are switched off
    $this->actingAs($this->owner)->put($this->jobsPage.'/settings', ['enabled' => false, 'stages' => []])->assertSessionHas('status');
    auth()->logout();
    $this->post($this->app('/forms/zulu-motors/quote'), ['name' => 'Thandi', 'phone' => '0821234567', 'message' => 'Bridal hair for 6', 'consent' => '1'])
        ->assertOk()->assertDontSee('Follow your job');
    expect(($this->in)(fn () => Job::query()->count()))->toBe(1);
});

it('finds a job on “Track my job” with its number and the last digits of the phone, and nothing else', function () {
    ($this->newJob)();
    $track = 'http://zulu-motors.'.config('wurk.domains.root').'/track';
    $this->get($track)->assertOk()->assertSee('Track my job');
    $this->post($track, ['number' => 'JOB-0001', 'check' => '9999'])->assertStatus(422)->assertSee('couldn’t find that job');
    $this->post($track, ['number' => 'JOB-0001'])->assertStatus(422);
    $to = $this->post($track, ['number' => 'job 1', 'check' => '1234'])->assertRedirect()->headers->get('Location');
    expect($to)->toContain('/job/')->toContain('signature=');
    $this->post($track, ['number' => '1', 'check' => 'ca123456'])->assertRedirect(); // or the registration
});

it('puts “Track my job” in the footer of the 16 workshop and trade templates', function () {
    $with = [];
    foreach (glob(base_path('modules/Website/templates/*.json')) as $f) {
        $t = json_decode((string) file_get_contents($f), true);
        if (collect($t['definition']['menus']['footer'] ?? [])->contains('href', '/track')) {
            $with[] = $t['key'];
        }
    }
    expect($with)->toHaveCount(16)->toContain('mechanics-workshop', 'trades-solar-electrical', 'alterations-repairs', 'transport-couriers-removals');
});

it('publishes help articles on jobs, once, which the back office, Ask WURK and the website chat answer from', function () {
    $this->artisan('help:job-articles')->expectsOutput('3 articles added.')->assertSuccessful();
    $this->artisan('help:job-articles')->expectsOutput('Already added.')->assertSuccessful();
    $articles = DB::table('help_articles')->whereIn('slug', ['jobs-from-request-to-collection', 'how-customers-follow-a-job', 'job-settings-stages-and-messages'])
        ->where('status', 'published')->pluck('title')->all();
    expect($articles)->toHaveCount(3);
    expect(collect(app(HelpSearch::class)->relevant('can customers approve a quote for my workshop', 3))->pluck('title')->implode(' | '))->toContain('Jobs');
});

it('keeps Jobs in the menu on the Jobs pages, for the owner and for staff (Sprint 108)', function () {
    foreach (['', '/settings'] as $page) {
        $this->actingAs($this->owner)->get($this->jobsPage.$page)->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('navigation', fn ($nav) => collect($nav)->pluck('label')->contains('Jobs')));
    }
    $this->actingAs($this->sipho)->get($this->jobsPage)->assertOk()
        ->assertInertia(fn (Assert $p) => $p->where('navigation', fn ($nav) => collect($nav)->pluck('label')->contains('Jobs')));
});

it('marks only Job settings as the current page on Job settings (Sprint 108)', function () {
    $this->actingAs($this->owner)->get($this->jobsPage.'/settings')->assertInertia(fn (Assert $p) => $p->where('navigation', function ($nav) {
        $nav = collect($nav)->keyBy('label');

        return $nav['Job settings']['active'] === true && $nav['Jobs']['active'] === false;
    }));
});

it('lets the board find a job by registration or the phone’s last digits (Sprint 108)', function () {
    ($this->newJob)();
    $this->actingAs($this->owner)->get($this->jobsPage)->assertInertia(fn (Assert $p) => $p
        ->where('jobs.0.find', fn (string $f) => str_contains($f, 'ca 123-456') && str_contains($f, '1234') && str_contains($f, 'job-0001')));
});

it('opens an on-site job with the address from a cleaner’s quote form (Sprint 108)', function () {
    workshopFacts('cleaning');
    $this->post($this->app('/forms/zulu-motors/quote'), ['name' => 'Naledi', 'phone' => '082 555 7777', 'service' => 'Deep clean',
        'answers' => [['q' => 'Street address', 'a' => '12 Oak Rd'], ['q' => 'Suburb', 'a' => 'Durbanville'], ['q' => 'Bedrooms', 'a' => '3']],
        'message' => '', 'consent' => '1'])->assertOk()->assertSee('Follow your job');
    $job = ($this->in)(fn () => Job::query()->sole());
    expect($job->kind)->toBe('on_site')->and($job->details)->toBe(['address' => '12 Oak Rd, Durbanville'])->and($job->problem)->toContain('Bedrooms: 3');
});

it('shows a mechanic (staff) Jobs on the dashboard, within the phone’s first four tabs (Sprint 112, W-09)', function () {
    $this->actingAs($this->sipho)->get($this->app('/zulu-motors'))->assertOk()
        ->assertInertia(fn (Assert $p) => $p->where('navigation', fn ($nav) => collect($nav)->take(4)->pluck('label')->contains('Jobs')));
});

it('gives jobs back to a workshop stored as "off" by mistake, and counts jobs opened after switching off (Sprint 113, W-13/W-15)', function () {
    workshopFacts('car-mechanics');
    ($this->newJob)();
    ($this->in)(fn () => JobSettings::query()->updateOrCreate(['tenant_id' => $this->shop->tenantId()], ['enabled' => false]));
    $this->travel(1)->minutes();
    expect(($this->in)(fn () => app(JobSettingsStore::class)->inUse()))->toBeFalse(); // off, and nothing opened since
    $this->artisan('jobs:repair-switched-off')->assertSuccessful();
    expect(($this->in)(fn () => app(JobSettingsStore::class)->inUse()))->toBeTrue()
        ->and(($this->in)(fn () => JobSettings::query()->first()?->enabled))->toBeNull();

    workshopFacts('salon-beauty'); // a salon that switched jobs off keeps them off …
    ($this->in)(fn () => JobSettings::query()->first()?->update(['enabled' => false]));
    $this->travel(1)->minutes();
    $this->artisan('jobs:repair-switched-off')->assertSuccessful();
    expect(($this->in)(fn () => app(JobSettingsStore::class)->inUse()))->toBeFalse();
    $this->travel(1)->minutes();
    ($this->newJob)(); // … until it opens a job again
    expect(($this->in)(fn () => app(JobSettingsStore::class)->inUse()))->toBeTrue();
});
