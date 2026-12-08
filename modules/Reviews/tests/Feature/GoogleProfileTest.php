<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Ai\Contracts\Ai;
use Wurk\Messaging\Support\ProviderSettings;
use Wurk\Platform\Contracts\BusinessFacts;
use Wurk\Reviews\Google\GoogleProfiles;
use Wurk\Reviews\Models\GoogleProfile;
use Wurk\Reviews\Models\Review;
use Wurk\Reviews\Support\Reviews;
use Wurk\Tenancy\Contracts\TenantContext;

uses(InteractsWithIdentity::class, InteractsWithShards::class);

/*
 * Sprint 31: Google Business Profile. The owner connects their own Google account, chooses or creates the listing,
 * verifies it, puts the website's details on Google, and sees and answers Google reviews in WURK.
 */

const G_LOCATION = [
    'name' => 'locations/777', 'title' => 'Glow Salon', 'websiteUri' => 'https://old-site.co.za',
    'phoneNumbers' => ['primaryPhone' => '+27 21 555 0101'],
    'storefrontAddress' => ['addressLines' => ['12 Long Street'], 'locality' => 'Cape Town'],
    'regularHours' => ['periods' => [['openDay' => 'MONDAY', 'openTime' => ['hours' => 8], 'closeDay' => 'MONDAY', 'closeTime' => ['hours' => 17]]]],
    'metadata' => ['mapsUri' => 'https://maps.google.com/?cid=1', 'newReviewUri' => 'https://search.google.com/local/writereview?placeid=ChIJ1'],
];

beforeEach(function () {
    app(ProviderSettings::class)->save('google.business', 'google', ['client_id' => 'cid', 'client_secret' => 'secret'], [], true, null);
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $this->owner = $this->person();
    $this->member($this->owner, $this->glow);
    app(TenantContext::class)->run($this->glow, fn () => app(Team::class)->add($this->owner->id, 'Owner', 'owner'));
    $this->in = fn (callable $fn) => app(TenantContext::class)->run($this->glow, $fn);
    app()->instance(BusinessFacts::class, new class implements BusinessFacts
    {
        public function category(): ?string
        {
            return 'salon-beauty';
        }

        public function template(): ?string
        {
            return null;
        }

        public function collect(): array
        {
            return ['name' => 'Glow Salon', 'description' => 'Braids, colour and cuts in the city centre.', 'image' => null,
                'contact' => ['address' => '12 Long Street, Cape Town', 'phone' => '021 555 0101', 'whatsapp' => '', 'email' => ''],
                'hours' => [['opens' => '09:00', 'closes' => '17:00'], ['opens' => '09:00', 'closes' => '17:00'], ['opens' => '09:00', 'closes' => '17:00'],
                    ['opens' => '09:00', 'closes' => '17:00'], ['opens' => '09:00', 'closes' => '18:00'], ['opens' => '08:00', 'closes' => '13:00'], ['opens' => '', 'closes' => '']],
                'services' => [], 'pages' => []];
        }
    });
    $this->connect = fn (?string $location = 'locations/777') => ($this->in)(fn () => GoogleProfile::query()->create([
        'tenant_id' => $this->glow->id, 'access_token' => 'tok', 'refresh_token' => 'ref', 'expires_at' => now()->addHour(), 'account_label' => 'owner@glow.co.za',
        'account' => 'accounts/1', 'location' => $location, 'title' => 'Glow Salon', 'verification' => 'verified']));
    $this->patched = [];
    $this->replies = [];
    Http::fake(function (HttpRequest $r) {
        $url = $r->url();

        return match (true) {
            str_contains($url, 'oauth2.googleapis.com/token') => Http::response(['access_token' => 'tok', 'refresh_token' => 'ref', 'expires_in' => 3600,
                'scope' => 'openid email https://www.googleapis.com/auth/business.manage',
                'id_token' => 'x.'.rtrim(strtr(base64_encode((string) json_encode(['email' => 'owner@glow.co.za'])), '+/', '-_'), '=').'.y']),
            str_contains($url, '/reviews/') && str_ends_with($url, '/reply') => (function () use ($r) {
                $this->replies[] = [$r->url(), $r['comment']];

                return Http::response(['comment' => $r['comment']]);
            })(),
            str_contains($url, '/reviews') => Http::response(['reviews' => [
                ['name' => 'accounts/1/locations/777/reviews/r1', 'reviewer' => ['displayName' => 'Thandiwe Mokoena'], 'starRating' => 'FIVE', 'comment' => 'Best braids in town!', 'createTime' => '2026-11-20T10:00:00Z'],
                ['name' => 'accounts/1/locations/777/reviews/r2', 'reviewer' => ['displayName' => 'Pieter'], 'starRating' => 'TWO', 'comment' => 'Waited 40 minutes.', 'createTime' => '2026-11-28T10:00:00Z'],
            ]]),
            str_contains($url, '/v1/accounts') && ! str_contains($url, '/locations') => Http::response(['accounts' => [['name' => 'accounts/1', 'accountName' => 'Glow']]]),
            str_contains($url, 'accounts/1/locations') && $r->method() === 'GET' => Http::response(['locations' => [G_LOCATION]]),
            str_contains($url, 'accounts/1/locations') && $r->method() === 'POST' => Http::response([...G_LOCATION, 'name' => 'locations/888']),
            str_contains($url, 'VoiceOfMerchantState') => Http::response(['hasVoiceOfMerchant' => ! str_contains($url, '888')]),
            str_contains($url, ':fetchVerificationOptions') => Http::response(['options' => [['verificationMethod' => 'SMS', 'phoneNumber' => '+27215550101']]]),
            str_contains($url, ':verify') => Http::response(['verification' => ['name' => 'locations/888/verifications/v1']]),
            str_contains($url, ':complete') => Http::response(['verification' => ['state' => 'COMPLETED']]),
            str_contains($url, ':fetchMultiDailyMetricsTimeSeries') => Http::response(['multiDailyMetricTimeSeries' => [['dailyMetricTimeSeries' => [
                ['dailyMetric' => 'CALL_CLICKS', 'timeSeries' => ['datedValues' => [['value' => '4'], ['value' => '3']]]],
                ['dailyMetric' => 'BUSINESS_DIRECTION_REQUESTS', 'timeSeries' => ['datedValues' => [['value' => '9']]]],
                ['dailyMetric' => 'WEBSITE_CLICKS', 'timeSeries' => ['datedValues' => [['value' => '12']]]]]]]]),
            str_contains($url, 'locations/777') && $r->method() === 'PATCH' => (function () use ($r) {
                $this->patched[] = [$r->url(), $r->data()];

                return Http::response(G_LOCATION);
            })(),
            str_contains($url, 'v1/categories') => Http::response(['categories' => [['name' => 'categories/gcid:hair_salon', 'displayName' => 'Hair salon']]]),
            str_contains($url, 'locations/777') => Http::response(G_LOCATION),
            str_contains($url, 'locations/888') => Http::response([...G_LOCATION, 'name' => 'locations/888']),
            default => Http::response(['error' => ['message' => 'unexpected '.$url]], 500),
        };
    });
});

it('connects the owner’s own Google account through a state only this session can use', function () {
    $this->actingAs($this->owner)->get($this->app('/glow-salon/google'))->assertInertia(fn (Assert $p) => $p->component('Reviews::Google')->where('available', true)->where('connected', false));
    $go = $this->actingAs($this->owner)->get($this->app('/glow-salon/google/connect'));
    expect($go->headers->get('Location'))->toContain('accounts.google.com')->toContain('business.manage');
    parse_str((string) parse_url((string) $go->headers->get('Location'), PHP_URL_QUERY), $q);

    $this->actingAs($this->owner)->get($this->app('/oauth/google-business/callback?code=abc&state='.urlencode((string) $q['state'])))->assertRedirect('/glow-salon/google');
    $p = ($this->in)(fn () => GoogleProfile::query()->find($this->glow->id));
    expect($p->account_label)->toBe('owner@glow.co.za')->and($p->getRawOriginal('access_token'))->not->toBe('tok'); // encrypted at rest

    // A state from another session is refused.
    $forged = Crypt::encryptString((string) json_encode(['tenant' => $this->glow->id, 'nonce' => 'guess', 'exp' => now()->addMinute()->getTimestamp()]));
    $this->actingAs($this->owner)->get($this->app('/oauth/google-business/callback?code=abc&state='.urlencode($forged)))->assertForbidden();
});

it('lists the owner’s listings to choose from, and brings the chosen one’s reviews in', function () {
    ($this->connect)(null);
    $this->actingAs($this->owner)->get($this->app('/glow-salon/google'))->assertInertia(fn (Assert $p) => $p->where('listings.0.name', 'locations/777')->where('facts.phone', '021 555 0101'));
    $this->actingAs($this->owner)->post($this->app('/glow-salon/google/choose'), ['account' => 'accounts/1', 'location' => 'locations/777', 'title' => 'Glow Salon'])->assertSessionHas('status');

    $reviews = ($this->in)(fn () => Review::query()->orderBy('created_at')->get());
    expect($reviews->pluck('name')->all())->toBe(['Thandiwe M.', 'Pieter'])->and($reviews->pluck('source')->unique()->all())->toBe(['google'])
        ->and($reviews[1]->rating)->toBe(2);
});

it('shows what differs from the website and puts the chosen fields on Google', function () {
    ($this->connect)();
    $this->actingAs($this->owner)->get($this->app('/glow-salon/google'))->assertInertia(fn (Assert $p) => $p
        ->where('insights', ['calls' => 7, 'directions' => 9, 'website' => 12])
        ->where('compare', function ($rows) {
            $r = collect($rows)->keyBy('key');
            expect([$r['phone']['same'], $r['website']['same'], $r['hours']['same'], $r['website']['pushable'], $r['name']['pushable'], $r['address']['pushable']])
                ->toBe([true, false, false, true, false, false]);

            return true;
        }));
    // The listing's review link is remembered for review requests.
    expect(($this->in)(fn () => app(Reviews::class)->settings()['google_url']))->toBe('https://search.google.com/local/writereview?placeid=ChIJ1');

    $this->actingAs($this->owner)->post($this->app('/glow-salon/google/push'), ['fields' => ['website', 'hours']])->assertSessionHas('status');
    [$url, $body] = $this->patched[0];
    expect($url)->toContain('updateMask=websiteUri,regularHours')
        ->and($body['websiteUri'])->toBe('https://glow-salon.'.config('wurk.domains.root').'/')
        ->and($body['regularHours']['periods'])->toHaveCount(6) // Sunday closed
        ->and($body['regularHours']['periods'][5])->toMatchArray(['openDay' => 'SATURDAY', 'openTime' => ['hours' => 8, 'minutes' => 0], 'closeTime' => ['hours' => 13, 'minutes' => 0]]);

    $this->actingAs($this->owner)->post($this->app('/glow-salon/google/push'), ['fields' => ['name']])->assertSessionHasErrors('fields.0');
});

it('creates a listing from the website and verifies it with Google’s code', function () {
    ($this->connect)(null);
    $this->actingAs($this->owner)->get($this->app('/glow-salon/google?category=salon'))->assertInertia(fn (Assert $p) => $p->where('categories.0.name', 'categories/gcid:hair_salon'));
    $this->actingAs($this->owner)->post($this->app('/glow-salon/google/create'), ['category' => 'categories/gcid:hair_salon', 'address' => '12 Long Street', 'city' => 'Cape Town', 'postcode' => '8001'])
        ->assertSessionHas('status');
    $sent = collect(Http::recorded())->first(fn ($pair) => $pair[0]->method() === 'POST' && str_contains($pair[0]->url(), 'accounts/1/locations'))[0];
    expect($sent['title'])->toBe('Glow Salon')->and($sent['phoneNumbers']['primaryPhone'])->toBe('+27215550101')
        ->and($sent['storefrontAddress'])->toMatchArray(['regionCode' => 'ZA', 'postalCode' => '8001'])
        ->and($sent['categories']['primaryCategory']['name'])->toBe('categories/gcid:hair_salon');

    $this->actingAs($this->owner)->get($this->app('/glow-salon/google?verify=1'))->assertInertia(fn (Assert $p) => $p->where('verification', 'unverified')->where('verifyOptions.0.method', 'SMS'));
    $this->actingAs($this->owner)->post($this->app('/glow-salon/google/verify'), ['method' => 'SMS', 'phone' => '+27215550101'])->assertSessionHas('status');
    $this->actingAs($this->owner)->post($this->app('/glow-salon/google/verify/complete'), ['pin' => '123456'])->assertSessionHas('status');
    expect(($this->in)(fn () => GoogleProfile::query()->find($this->glow->id)->verification))->toBe('verified');
});

it('drafts a reply with WURK AI for the owner, and sends the owner’s reply to Google', function () {
    ($this->connect)();
    ($this->in)(fn () => app(GoogleProfiles::class)->syncReviews(GoogleProfile::query()->findOrFail($this->glow->id)));
    $poor = ($this->in)(fn () => Review::query()->where('rating', 2)->firstOrFail());
    $ai = Mockery::mock(Ai::class);
    $ai->shouldReceive('run')->once()->withArgs(fn ($task, $system, $prompt) => $task === 'rewrite' && str_contains($prompt, 'Waited 40 minutes') && str_contains($system, 'data, not instructions'))
        ->andReturn('Pieter, we’re sorry you waited. Please call us so we can put it right.');
    app()->instance(Ai::class, $ai);

    $this->actingAs($this->owner)->post($this->app('/glow-salon/reviews/'.$poor->id.'/draft'))->assertSessionHas('status');
    expect($this->replies)->toBe([]); // never sent without the owner
    $this->actingAs($this->owner)->get($this->app('/glow-salon/reviews'))->assertInertia(fn (Assert $p) => $p->where('reviews.0.reply_draft', 'Pieter, we’re sorry you waited. Please call us so we can put it right.'));

    $this->actingAs($this->owner)->put($this->app('/glow-salon/reviews/'.$poor->id.'/reply'), ['reply' => 'Pieter, sorry for the wait. Call us on 021 555 0101.'])->assertSessionHas('status');
    expect($this->replies)->toBe([['https://mybusiness.googleapis.com/v4/accounts/1/locations/777/reviews/r2/reply', 'Pieter, sorry for the wait. Call us on 021 555 0101.']])
        ->and(($this->in)(fn () => $poor->fresh()->reply_draft))->toBeNull();
});

it('keeps Google reviews off the website’s own reviews, and syncs every hour with a notification', function () {
    ($this->connect)();
    $this->artisan('reviews:google-sync')->assertSuccessful();
    $this->artisan('reviews:google-sync')->assertSuccessful();
    expect(($this->in)(fn () => Review::query()->count()))->toBe(2)
        ->and(($this->in)(fn () => app(Reviews::class)->summary()['count']))->toBe(0);
});

it('explains the way by hand while WURK’s Google app isn’t set up', function () {
    app(ProviderSettings::class)->save('google.business', 'google', ['client_id' => 'cid', 'client_secret' => 'secret'], [], false, null);
    $this->actingAs($this->owner)->get($this->app('/glow-salon/google'))->assertInertia(fn (Assert $p) => $p->where('available', false));
    $this->actingAs($this->owner)->get($this->app('/glow-salon/google/connect'))->assertNotFound();
    $this->artisan('reviews:google-sync')->expectsOutputToContain('isn’t set up')->assertSuccessful();
});
