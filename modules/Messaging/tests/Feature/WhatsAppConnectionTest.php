<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Messaging\Models\WhatsAppConnection;
use Wurk\Messaging\Support\ProviderSettings;
use Wurk\Tenancy\Contracts\TenantContext;

/*
 * Sprint 21.1: a business connects its own WhatsApp number through Meta's Embedded Signup (WURK as Tech Provider),
 * keeping the WhatsApp Business app by default. Meta's Graph API is faked; nothing waits on Meta's approvals.
 */

uses(InteractsWithIdentity::class, InteractsWithShards::class);

const GRAPH = 'https://graph.facebook.com/v23.0';

beforeEach(function () {
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon');
    $this->owner = $this->person(['email' => 'thandi@glow.co.za']);
    $this->member($this->owner, $this->glow);
    app(TenantContext::class)->run($this->glow, fn () => app(Team::class)->add($this->owner->id, 'Thandi', 'owner'));
    $this->base = $this->app('/glow-salon/settings/whatsapp');
    $this->switchOn = fn () => app(ProviderSettings::class)->save('whatsapp', 'meta', ['access_token' => 'system-token', 'app_secret' => 'app-secret'],
        ['phone_number_id' => '100', 'app_id' => 'meta-app', 'signup_config_id' => 'cfg-9'], true, null);
    $this->meta = fn (array $extra = []) => Http::fake([
        GRAPH.'/oauth/access_token*' => Http::response(['access_token' => 'biz-token', 'token_type' => 'bearer']),
        GRAPH.'/debug_token*' => Http::response(['data' => ['granular_scopes' => [
            ['scope' => 'whatsapp_business_management', 'target_ids' => ['waba-1']], ['scope' => 'whatsapp_business_messaging', 'target_ids' => ['waba-1']]]]]),
        GRAPH.'/waba-1/phone_numbers*' => Http::response(['data' => [['id' => 'pn-1', 'display_phone_number' => '+27 82 555 0101', 'verified_name' => 'Glow Salon',
            'quality_rating' => 'GREEN', 'messaging_limit_tier' => 'TIER_1K', 'name_status' => 'APPROVED', 'platform_type' => 'CLOUD_API']]]),
        GRAPH.'/waba-1/subscribed_apps' => Http::response(['success' => true]),
        GRAPH.'/pn-1/register' => Http::response(['success' => true]),
        GRAPH.'/pn-1/smb_app_data' => Http::response(['success' => true]), // 88: coexistence sync
        GRAPH.'/waba-1/message_templates*' => fn ($r) => $r->method() === 'POST' ? Http::response(['id' => 'tpl-1', 'status' => 'PENDING', 'category' => 'UTILITY']) : Http::response(['data' => []]),
        ...$extra,
    ]);
    $this->start = function (bool $coexistence = true): array {
        $to = (string) $this->actingAs($this->owner)->post("{$this->base}/connect", ['coexistence' => $coexistence])->assertRedirect()->headers->get('Location');
        parse_str((string) parse_url($to, PHP_URL_QUERY), $q);

        return [$to, $q];
    };
});

it('says it’s coming soon until WURK’s Meta app is set up', function () {
    $this->actingAs($this->owner)->get($this->base)->assertOk()->assertInertia(fn (Assert $p) => $p->component('Messaging::WhatsApp')->where('available', false)->where('connection', null));
    $this->actingAs($this->owner)->post("{$this->base}/connect")->assertNotFound();
});

it('connects the owner’s number with Embedded Signup, keeping the WhatsApp Business app, with the token encrypted', function () {
    ($this->switchOn)();
    ($this->meta)();
    [$to, $q] = ($this->start)();
    expect($to)->toStartWith('https://www.facebook.com/v23.0/dialog/oauth')
        ->and($q)->toMatchArray(['client_id' => 'meta-app', 'config_id' => 'cfg-9', 'response_type' => 'code', 'redirect_uri' => $this->app('/whatsapp/connected')])
        ->and(json_decode($q['extras'], true))->toMatchArray(['featureType' => 'whatsapp_business_app_onboarding', 'sessionInfoVersion' => '3']);

    $this->actingAs($this->owner)->get($this->app('/whatsapp/connected').'?code=good&state='.urlencode($q['state']))
        ->assertRedirect('/glow-salon/settings/whatsapp')->assertSessionHas('status', 'WhatsApp is connected (+27 82 555 0101). Customers’ messages now come to Chats.');

    $c = WhatsAppConnection::query()->sole();
    expect($c->only(['tenant_id', 'waba_id', 'phone_number_id', 'verified_name', 'quality', 'name_status', 'coexistence', 'status']))
        ->toBe(['tenant_id' => $this->glow->id, 'waba_id' => 'waba-1', 'phone_number_id' => 'pn-1', 'verified_name' => 'Glow Salon', 'quality' => 'GREEN',
            'name_status' => 'APPROVED', 'coexistence' => true, 'status' => 'connected'])
        ->and($c->token)->toBe('biz-token')
        ->and(DB::table('whatsapp_connections')->value('token'))->not->toContain('biz-token'); // encrypted at rest
    Http::assertSent(fn ($r) => str_ends_with($r->url(), '/waba-1/subscribed_apps') && $r->hasHeader('Authorization', 'Bearer biz-token'));
    // 88: the WhatsApp Business app's contacts and past chats are asked for straight away (once, within Meta's 24 hours).
    foreach (['smb_app_state_sync', 'history'] as $sync) {
        Http::assertSent(fn ($r) => $r->method() === 'POST' && str_ends_with($r->url(), '/pn-1/smb_app_data') && $r['sync_type'] === $sync && $r['messaging_product'] === 'whatsapp');
    }
    Http::assertNotSent(fn ($r) => str_contains($r->url(), '/register')); // the app's number is already registered
    // The follow-up message for after the 24-hour window goes to Meta for review on the business's own account.
    Http::assertSent(fn ($r) => $r->method() === 'POST' && str_ends_with($r->url(), '/waba-1/message_templates') && $r['name'] === 'wurk_follow_up'
        && $r['category'] === 'UTILITY' && str_contains($r['components'][0]['text'], 'following up on your message'));
    expect($c->templates)->toEqual(['wurk_follow_up' => 'PENDING', 'wurk_reminder' => 'PENDING', 'wurk_payment_request' => 'PENDING', 'wurk_review_request' => 'PENDING', 'wurk_loyalty_progress' => 'PENDING', 'wurk_missed_call' => 'PENDING', 'wurk_job_update' => 'PENDING']); // JSON: MySQL keeps keys in its own order
    // Reminders carry Confirm / Move / Cancel quick-reply buttons (21.5).
    Http::assertSent(fn ($r) => $r->method() === 'POST' && str_ends_with($r->url(), '/waba-1/message_templates') && $r['name'] === 'wurk_reminder'
        && $r['components'][1] === ['type' => 'BUTTONS', 'buttons' => [['type' => 'QUICK_REPLY', 'text' => 'Confirm'], ['type' => 'QUICK_REPLY', 'text' => 'Move'], ['type' => 'QUICK_REPLY', 'text' => 'Cancel']]]);

    $this->actingAs($this->owner)->get($this->base)->assertInertia(fn (Assert $p) => $p->where('available', true)
        ->where('connection.display_phone', '+27 82 555 0101')->where('connection.coexistence', true)->missing('connection.token'));
});

it('registers a new number with a two-step PIN when the owner isn’t keeping the app', function () {
    ($this->switchOn)();
    ($this->meta)();
    [, $q] = ($this->start)(false);
    expect(json_decode($q['extras'], true))->not->toHaveKey('featureType');
    $this->actingAs($this->owner)->get($this->app('/whatsapp/connected').'?code=good&state='.urlencode($q['state']))->assertSessionHas('status');
    Http::assertSent(fn ($r) => str_ends_with($r->url(), '/pn-1/register') && preg_match('/^\d{6}$/', (string) $r['pin']) === 1);
    Http::assertNotSent(fn ($r) => str_ends_with($r->url(), '/smb_app_data')); // a new number has no app to sync
    expect(WhatsAppConnection::query()->sole()->pin)->toMatch('/^\d{6}$/')->and(WhatsAppConnection::query()->sole()->coexistence)->toBeFalse();
});

it('refuses a return that wasn’t started here, by someone else, or after it expired', function () {
    ($this->switchOn)();
    ($this->meta)();
    $forged = Crypt::encryptString((string) json_encode(['tenant' => $this->glow->id, 'user' => $this->owner->id, 'nonce' => 'attacker', 'exp' => now()->addMinutes(5)->getTimestamp()]));
    $this->actingAs($this->owner)->get($this->app('/whatsapp/connected').'?code=x&state='.urlencode($forged))->assertForbidden();
    $this->actingAs($this->owner)->get($this->app('/whatsapp/connected').'?code=x&state=not-encrypted')->assertForbidden();

    [, $q] = ($this->start)();
    $other = $this->person(['email' => 'someone@else.co.za', 'phone' => '+27829990001']);
    $this->actingAs($other)->withSession(['whatsapp_signup' => json_decode(Crypt::decryptString($q['state']), true)['nonce']])
        ->get($this->app('/whatsapp/connected').'?code=x&state='.urlencode($q['state']))->assertForbidden();

    [, $q] = ($this->start)();
    $this->travel(16)->minutes();
    $this->actingAs($this->owner)->get($this->app('/whatsapp/connected').'?code=x&state='.urlencode($q['state']))->assertForbidden();
    expect(WhatsAppConnection::query()->count())->toBe(0);
});

it('explains when the owner cancels or Meta refuses', function () {
    ($this->switchOn)();
    ($this->meta)([GRAPH.'/oauth/access_token*' => Http::response(['error' => ['message' => 'Invalid verification code format.']], 400)]);
    [, $q] = ($this->start)();
    $this->actingAs($this->owner)->get($this->app('/whatsapp/connected').'?error=access_denied&state='.urlencode($q['state']))
        ->assertSessionHas('status', 'WhatsApp wasn’t connected. You can try again any time.');

    [, $q] = ($this->start)();
    $this->actingAs($this->owner)->get($this->app('/whatsapp/connected').'?code=bad&state='.urlencode($q['state']))
        ->assertSessionHas('status', 'WhatsApp couldn’t be connected: Invalid verification code format. Please try again.');
    expect(WhatsAppConnection::query()->count())->toBe(0);
});

it('won’t connect a number that’s already connected to another business', function () {
    ($this->switchOn)();
    ($this->meta)();
    $other = $this->createTenant('other-salon');
    WhatsAppConnection::query()->create(['tenant_id' => $other->id, 'waba_id' => 'waba-1', 'phone_number_id' => 'pn-1', 'token' => 't', 'status' => 'connected']);
    [, $q] = ($this->start)();
    $this->actingAs($this->owner)->get($this->app('/whatsapp/connected').'?code=good&state='.urlencode($q['state']))
        ->assertSessionHas('status', 'That WhatsApp number is already connected to another business on WURK.');
    expect(WhatsAppConnection::query()->where('tenant_id', $this->glow->id)->exists())->toBeFalse();
});

it('checks the number with Meta again, and disconnects (forgetting the token)', function () {
    ($this->switchOn)();
    WhatsAppConnection::query()->create(['tenant_id' => $this->glow->id, 'waba_id' => 'waba-1', 'phone_number_id' => 'pn-1', 'token' => 'biz-token', 'status' => 'connected', 'quality' => 'GREEN']);
    ($this->meta)([GRAPH.'/waba-1/phone_numbers*' => Http::response(['data' => [['id' => 'pn-1', 'display_phone_number' => '+27 82 555 0101', 'quality_rating' => 'YELLOW', 'messaging_limit_tier' => 'TIER_10K', 'name_status' => 'APPROVED']]]),
        GRAPH.'/waba-1/message_templates*' => Http::response(['data' => [['name' => 'wurk_follow_up', 'status' => 'APPROVED', 'language' => 'en'],
            ['name' => 'wurk_reminder', 'status' => 'REJECTED', 'language' => 'en'], ['name' => 'wurk_payment_request', 'status' => 'APPROVED', 'language' => 'en'],
            ['name' => 'wurk_review_request', 'status' => 'APPROVED', 'language' => 'en'], ['name' => 'wurk_loyalty_progress', 'status' => 'APPROVED', 'language' => 'en'],
            ['name' => 'wurk_missed_call', 'status' => 'APPROVED', 'language' => 'en'], ['name' => 'wurk_job_update', 'status' => 'APPROVED', 'language' => 'en'], ['name' => 'someone_elses', 'status' => 'APPROVED', 'language' => 'en']]])]);
    $this->actingAs($this->owner)->post("{$this->base}/refresh")->assertSessionHas('status', 'Checked with Meta just now.');
    expect(WhatsAppConnection::query()->sole()->only(['quality', 'messaging_limit', 'templates']))->toEqual(['quality' => 'YELLOW', 'messaging_limit' => 'TIER_10K', 'templates' => ['wurk_follow_up' => 'APPROVED', 'wurk_reminder' => 'REJECTED', 'wurk_payment_request' => 'APPROVED', 'wurk_review_request' => 'APPROVED', 'wurk_loyalty_progress' => 'APPROVED', 'wurk_missed_call' => 'APPROVED', 'wurk_job_update' => 'APPROVED']]);
    Http::assertNotSent(fn ($r) => $r->method() === 'POST' && str_contains($r->url(), 'message_templates')); // already there: not submitted twice
    $this->actingAs($this->owner)->get($this->base)->assertInertia(fn (Assert $p) => $p->where('connection.follow_up_status', 'APPROVED'));

    $this->actingAs($this->owner)->delete($this->base)->assertSessionHas('status', 'WhatsApp is disconnected. Your number keeps working in the WhatsApp Business app.');
    Http::assertSent(fn ($r) => $r->method() === 'DELETE' && str_ends_with($r->url(), '/waba-1/subscribed_apps'));
    expect(WhatsAppConnection::query()->sole()->only(['status', 'token']))->toBe(['status' => 'disconnected', 'token' => '']);
    $this->actingAs($this->owner)->get($this->base)->assertInertia(fn (Assert $p) => $p->where('connection', null));
});

it('is for people who manage messages only', function () {
    ($this->switchOn)();
    $staff = $this->person(['email' => 'sipho@glow.co.za', 'phone' => '+27829990002']);
    $this->member($staff, $this->glow);
    app(TenantContext::class)->run($this->glow, fn () => app(Team::class)->add($staff->id, 'Sipho', 'staff'));
    expect($this->actingAs($staff)->get($this->base)->status())->toBeIn([403, 404])
        ->and($this->actingAs($staff)->post("{$this->base}/connect")->status())->toBeIn([403, 404]);
});

it('hears Meta’s template reviews by webhook, and checks every account hourly (submitting new templates)', function () {
    ($this->switchOn)();
    WhatsAppConnection::query()->create(['tenant_id' => $this->glow->id, 'waba_id' => 'waba-1', 'phone_number_id' => 'pn-1', 'token' => 'biz-token', 'status' => 'connected',
        'templates' => ['wurk_follow_up' => 'PENDING']]);
    $body = (string) json_encode(['object' => 'whatsapp_business_account', 'entry' => [['id' => 'waba-1', 'changes' => [['field' => 'message_template_status_update',
        'value' => ['event' => 'APPROVED', 'message_template_id' => 1, 'message_template_name' => 'wurk_follow_up', 'message_template_language' => 'en']]]]]]);
    $this->call('POST', $this->app('/webhooks/messaging/meta'), [], [], [], ['CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, 'app-secret')], $body)->assertOk();
    expect(WhatsAppConnection::query()->sole()->templates)->toBe(['wurk_follow_up' => 'APPROVED']);

    ($this->meta)([GRAPH.'/waba-1/message_templates*' => fn ($r) => $r->method() === 'POST' ? Http::response(['id' => 't', 'status' => 'PENDING'])
        : Http::response(['data' => [['name' => 'wurk_follow_up', 'status' => 'APPROVED', 'language' => 'en']]])]);
    $this->artisan('messaging:sync-whatsapp-templates')->expectsOutput('Accounts checked: 1. Failed: 0.')->assertSuccessful();
    expect(WhatsAppConnection::query()->sole()->templates)->toEqual(['wurk_follow_up' => 'APPROVED', 'wurk_reminder' => 'PENDING', 'wurk_payment_request' => 'PENDING', 'wurk_review_request' => 'PENDING', 'wurk_loyalty_progress' => 'PENDING', 'wurk_missed_call' => 'PENDING', 'wurk_job_update' => 'PENDING']);
    Http::assertSent(fn ($r) => $r->method() === 'POST' && str_contains($r->url(), 'message_templates') && $r['name'] === 'wurk_reminder');
});

it('gives the owner a click-to-chat link and QR code, with their own opening message', function () {
    ($this->switchOn)();
    WhatsAppConnection::query()->create(['tenant_id' => $this->glow->id, 'waba_id' => 'waba-1', 'phone_number_id' => 'pn-1', 'display_phone' => '+27 82 555 0101', 'token' => 'biz-token', 'status' => 'connected']);
    $this->actingAs($this->owner)->get($this->base)->assertInertia(fn (Assert $p) => $p
        ->where('chat.link', 'https://wa.me/27825550101?text=Hi%21%20I%E2%80%99d%20like%20to%20book.')->where('chat.text', 'Hi! I’d like to book.')
        ->where('chat.qr', fn (string $svg) => str_starts_with($svg, '<?xml') && str_contains($svg, '<svg')));
    $this->actingAs($this->owner)->put("{$this->base}/chat-link", ['text' => 'Sawubona! I’d like to book braids.'])->assertSessionHas('status');
    $this->actingAs($this->owner)->get($this->base)->assertInertia(fn (Assert $p) => $p->where('chat.link', 'https://wa.me/27825550101?text='.rawurlencode('Sawubona! I’d like to book braids.')));
});
