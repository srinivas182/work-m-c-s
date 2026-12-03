<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Ai\Contracts\Ai;
use Wurk\Ai\Contracts\Transcript;
use Wurk\Calls\Models\Call;
use Wurk\Calls\Models\CallNumber;
use Wurk\Crm\Contracts\ContactBook;
use Wurk\Messaging\Contracts\Messenger;
use Wurk\Messaging\Contracts\SendResult;
use Wurk\Messaging\Support\ProviderSettings;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Tenancy\Contracts\TenantContext;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/* Sprint 35: missed calls — a WhatsApp or SMS with the booking link while the caller is still on the line, and voice messages as text. */

const VOICE_TOKEN = 'voice-token-1234567890';

beforeEach(function () {
    app(ProviderSettings::class)->save('voice', 'africastalking', ['username' => 'wurk', 'api_key' => 'k'], ['webhook_token' => VOICE_TOKEN], true, null);
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $package = app(PackageCatalog::class)->create(['key' => 'start', 'name' => 'Start', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 26000, 'yearly_price_cents' => 260000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 0, 'multi_branch' => false, 'max_branches' => 1,
        'custom_domain' => true, 'monthly_credits' => 0, 'referral_max_levels' => 7, 'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'chatbot', 'crm', 'ai-posts', 'missed-calls', 'whatsapp-commands', 'owner-summary']], null);
    app(Catalog::class)->subscribe($this->glow->id, $package->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    CallNumber::query()->create(['number' => '+27871234567', 'tenant_id' => $this->glow->id, 'assigned_at' => now()]);
    $this->in = fn (callable $fn) => app(TenantContext::class)->run($this->glow, $fn);
    $this->sms = [];
    $messenger = Mockery::mock(Messenger::class);
    $messenger->shouldReceive('sms')->andReturnUsing(function (string $to, string $text) {
        $this->sms[] = [$to, $text];

        return SendResult::sent('sms1');
    });
    $messenger->shouldReceive('channelActive')->andReturn(true);
    app()->instance(Messenger::class, $messenger);
    $this->notified = [];
    $push = Mockery::mock(PushNotifications::class);
    $push->shouldReceive('notify')->andReturnUsing(function (...$a) {
        $this->notified[] = [$a[1], $a[2]];
    });
    app()->instance(PushNotifications::class, $push);
    $this->hook = $this->app('/webhooks/voice/'.VOICE_TOKEN);
});

it('answers a call on the business’s number, texts the caller the booking link, and offers voicemail', function () {
    $r = $this->post($this->hook, ['isActive' => '1', 'sessionId' => 'ATVId_1', 'callerNumber' => '+27825550101', 'destinationNumber' => '+27871234567', 'direction' => 'Inbound']);
    $r->assertOk()->assertHeader('Content-Type', 'application/xml');
    expect($r->getContent())->toContain('Thanks for calling Glow Salon')->toContain('<Record')->toContain('/webhooks/voice/'.VOICE_TOKEN);
    expect($this->sms)->toHaveCount(1)->and($this->sms[0][0])->toBe('+27825550101')->and($this->sms[0][1])->toContain('https://glow-salon.'.config('wurk.domains.root').'/book');
    expect(($this->in)(fn () => Call::query()->firstOrFail()->followed_up))->toBe('sms');

    // The same call reported again doesn't text twice.
    $this->post($this->hook, ['isActive' => '1', 'sessionId' => 'ATVId_1', 'callerNumber' => '+27825550101', 'destinationNumber' => '+27871234567']);
    expect($this->sms)->toHaveCount(1);
});

it('turns a voice message into text, a summary, a contact and a notification', function () {
    Http::fake(['https://voice.example/rec1.mp3' => Http::response('MP3DATA', 200, ['Content-Type' => 'audio/mpeg'])]);
    $ai = Mockery::mock(Ai::class);
    $ai->shouldReceive('transcribe')->once()->andReturn(new Transcript('Hi, it is Thandi, can I book braids on Saturday morning? Call me back please.', 'en', 0.95));
    $ai->shouldReceive('run')->once()->withArgs(fn ($task, $system) => $task === 'receptionist' && str_contains($system, 'data, not instructions'))->andReturn('Thandi wants braids Saturday morning; call back.');
    app()->instance(Ai::class, $ai);

    $this->post($this->hook, ['isActive' => '1', 'sessionId' => 'ATVId_2', 'callerNumber' => '+27825550101', 'destinationNumber' => '+27871234567']);
    $this->post($this->hook, ['isActive' => '0', 'sessionId' => 'ATVId_2', 'callerNumber' => '+27825550101', 'destinationNumber' => '+27871234567',
        'durationInSeconds' => '41', 'recordingUrl' => 'https://voice.example/rec1.mp3'])->assertOk();

    $call = ($this->in)(fn () => Call::query()->where('session', 'ATVId_2')->firstOrFail());
    expect($call->seconds)->toBe(41)->and($call->summary)->toBe('Thandi wants braids Saturday morning; call back.')->and($call->contact_id)->not->toBeNull()
        ->and(($this->in)(fn () => app(ContactBook::class)->find('+27825550101')))->not->toBeNull()
        ->and($this->notified)->toBe([['Voice message from +27825550101', 'Thandi wants braids Saturday morning; call back.']]);
});

it('refuses a wrong token and says so for a number nobody uses', function () {
    $this->post($this->app('/webhooks/voice/wrong-token-1234567890'), ['isActive' => '1'])->assertNotFound();
    expect($this->post($this->hook, ['isActive' => '1', 'sessionId' => 'x', 'destinationNumber' => '+27870000000'])->getContent())->toContain('not in use');
});

it('shows the owner their number with forwarding codes, and lets them switch the WhatsApp and voicemail off', function () {
    $owner = $this->person();
    $this->member($owner, $this->glow);
    ($this->in)(fn () => app(Team::class)->add($owner->id, 'Owner', 'owner'));
    $this->actingAs($owner)->get($this->app('/glow-salon/calls'))->assertInertia(fn (Assert $p) => $p->component('Calls::Calls')
        ->where('codes', ['no_answer' => '**61*0871234567#', 'busy' => '**67*0871234567#', 'unreachable' => '**62*0871234567#', 'cancel' => '##002#']));
    $this->actingAs($owner)->put($this->app('/glow-salon/calls'), ['follow_up' => false, 'voicemail' => false, 'greeting' => 'Hi, Glow here.'])->assertSessionHas('status');

    $xml = $this->post($this->hook, ['isActive' => '1', 'sessionId' => 'ATVId_3', 'callerNumber' => '+27825550101', 'destinationNumber' => '+27871234567'])->getContent();
    expect($xml)->toContain('Hi, Glow here.')->not->toContain('<Record')->and($this->sms)->toBe([]);
});

it('lets WURK’s staff add numbers and give them to businesses', function () {
    $staff = $this->staffWithRole('super-admin', 'ops2@wurk.co.za');
    $admin = 'https://'.config('wurk.domains.admin');
    $this->actingAs($staff)->post($admin.'/call-numbers', ['number' => '087 123', 'business' => ''])->assertSessionHasErrors('number');
    $this->actingAs($staff)->post($admin.'/call-numbers', ['number' => '+27870000001', 'business' => 'glow-salon'])->assertSessionHas('status');
    expect(CallNumber::query()->find('+27870000001')->tenant_id)->toBe($this->glow->id)
        ->and(CallNumber::query()->find('+27871234567')->tenant_id)->toBeNull(); // one number per business
    $this->actingAs($staff)->put($admin.'/call-numbers/+27870000001', ['business' => ''])->assertSessionHas('status');
    expect(CallNumber::query()->find('+27870000001')->tenant_id)->toBeNull();
});
