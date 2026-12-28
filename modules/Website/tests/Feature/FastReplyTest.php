<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Messaging\Mail\CustomerMessageMail;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\NeedsYouNow;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;
use Wurk\Website\Jobs\NudgeEnquiry;
use Wurk\Website\Models\Enquiry;
use Wurk\Website\Support\FastReply;
use Wurk\Website\Support\Pages;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 138: answer every lead fast — instant reply, the team's phones told at once, a reminder, and reply time measured. */

beforeEach(function () {
    Mail::fake();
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
    ($this->in)(function () {
        app(Team::class)->add($this->owner->id, 'Owner', 'owner');
        app(Pages::class)->ensureSite();
    });
    $this->notified = [];
    $push = Mockery::mock(PushNotifications::class);
    $push->shouldReceive('notify')->andReturnUsing(function (...$a) {
        $this->notified[] = [$a[0], $a[1], $a[2]];
    });
    app()->instance(PushNotifications::class, $push);
    $this->url = $this->app('/forms/glow-salon/quote');
    $this->valid = ['name' => 'Sipho Ndlovu', 'phone' => '082 555 0101', 'email' => 'sipho@example.com', 'service' => 'Box braids', 'message' => 'Saturday morning?', 'consent' => '1'];
});

it('replies to the visitor at once, tells the team’s phones, and sets a reminder', function () {
    $this->post($this->url, $this->valid)->assertOk();

    Mail::assertSent(CustomerMessageMail::class, fn ($m) => $m->hasTo('sipho@example.com'));
    expect($this->notified[0][0])->toBe('enquiry')->and($this->notified[0][1])->toBe('New enquiry from Sipho Ndlovu')
        ->and($this->notified[0][2])->toContain('Box braids');
    $e = ($this->in)(fn () => Enquiry::query()->firstOrFail());
    expect($e->auto_reply)->toBe('email');
    Queue::assertPushed(NudgeEnquiry::class, fn (NudgeEnquiry $j) => $j->enquiryId === $e->id && $j->tenantId === $this->glow->id);

    // No email given: no reply email, but the team still hears.
    Mail::fake();
    $this->post($this->url, [...$this->valid, 'email' => null, 'name' => 'Lerato'])->assertOk();
    Mail::assertNotSent(CustomerMessageMail::class);
    expect(collect($this->notified)->pluck(1))->toContain('New enquiry from Lerato');
});

it('reminds the team once if nobody has opened it — not when someone already answered', function () {
    $this->post($this->url, $this->valid)->assertOk();
    $e = ($this->in)(fn () => Enquiry::query()->firstOrFail());
    $this->notified = [];

    (new NudgeEnquiry($this->glow->id, $e->id))->handle(app(TenantDirectory::class), app(TenantContext::class));
    (new NudgeEnquiry($this->glow->id, $e->id))->handle(app(TenantDirectory::class), app(TenantContext::class));
    expect($this->notified)->toHaveCount(1)->and($this->notified[0][1])->toBe('Sipho Ndlovu is still waiting');

    // Answered in time: no reminder.
    $this->post($this->url, [...$this->valid, 'name' => 'Lerato'])->assertOk();
    $lerato = ($this->in)(fn () => Enquiry::query()->where('name', 'Lerato')->firstOrFail());
    $this->actingAs($this->owner)->put($this->app('/glow-salon/website/enquiries/'.$lerato->id), ['status' => 'read']);
    $this->notified = [];
    (new NudgeEnquiry($this->glow->id, $lerato->id))->handle(app(TenantDirectory::class), app(TenantContext::class));
    expect($this->notified)->toBe([]);
});

it('measures how fast the business answers, and shows waiting enquiries on Home', function () {
    ($this->in)(function () {
        foreach ([[10, 4], [90, 30], [200, null]] as $i => [$ago, $answeredAfter]) {
            Enquiry::query()->create(['name' => "Person {$i}", 'phone' => '0825550101', 'message' => '', 'form' => 'quote', 'consented_at' => now(), 'ip_hash' => str_repeat('a', 64),
                'created_at' => now()->subMinutes($ago), 'status' => $answeredAfter === null ? 'new' : 'read',
                'answered_at' => $answeredAfter === null ? null : now()->subMinutes($ago)->addMinutes($answeredAfter)]);
        }
        $speed = app(FastReply::class)->speed();
        expect($speed)->toBe(['minutes' => 17, 'withinHour' => 2, 'answered' => 2, 'waiting' => 1]);
    });

    $this->actingAs($this->owner)->get($this->app('/glow-salon/website/enquiries'))->assertOk()
        ->assertInertia(fn (Assert $p) => $p->where('fastReply.enabled', true)->where('fastReply.minutes', 15)->where('fastReply.whatsappReady', false)->where('fastReply.speed.minutes', 17));

    $this->actingAs($this->owner);
    $items = ($this->in)(fn () => app(NeedsYouNow::class)->all());
    expect(collect($items)->firstWhere('kind', 'Enquiry waiting')['title'] ?? null)->toBe('Person 2');
});

it('lets the owner switch the instant reply off and choose when to be reminded', function () {
    $base = $this->app('/glow-salon/website/enquiries');
    $this->actingAs($this->owner)->put("{$base}/fast-reply", ['enabled' => false, 'whatsapp' => false, 'minutes' => 7])->assertSessionHasErrors('minutes');
    $this->actingAs($this->owner)->put("{$base}/fast-reply", ['enabled' => false, 'whatsapp' => false, 'minutes' => 30])->assertSessionHas('status', 'Instant replies are off.');
    ($this->in)(fn () => expect(app(FastReply::class)->settings())->toBe(['enabled' => false, 'whatsapp' => false, 'minutes' => 30]));

    $this->post($this->url, $this->valid)->assertOk();
    Mail::assertNotSent(CustomerMessageMail::class);
    expect(($this->in)(fn () => Enquiry::query()->value('auto_reply')))->toBeNull()
        ->and($this->notified)->toHaveCount(1); // the team still hears at once
    Queue::assertPushed(NudgeEnquiry::class, fn (NudgeEnquiry $j) => $j->delay !== null);
});

it('sends the reply in the business’s own look: its logo, name and colour (Sprint 139)', function () {
    ($this->in)(fn () => \Wurk\Website\Models\Site::query()->first()->update(['branding' => [...\Wurk\Website\Models\Site::query()->first()->branding, 'primary' => '#9D174D', 'logo' => '/storage/site/glow-logo.webp']]));
    $this->post($this->url, $this->valid)->assertOk();
    Mail::assertSent(CustomerMessageMail::class, function (CustomerMessageMail $m) {
        $html = $m->render();

        return $m->brand !== null && $m->brand['name'] === 'Glow Salon' && str_contains($html, 'background:#9D174D')
            && str_contains($html, '/storage/site/glow-logo.webp') && str_starts_with((string) $m->brand['logo'], 'http')
            && str_contains($html, 'thanks for getting in touch with Glow Salon');
    });
});
