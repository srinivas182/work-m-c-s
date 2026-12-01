<?php

declare(strict_types=1);

namespace Wurk\Reviews\Google;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Wurk\Messaging\Contracts\ProviderCredentials;
use Wurk\Reviews\Models\GoogleProfile;

/**
 * Google Business Profile APIs (Sprint 31), as the business's own Google account: its listings, editing one, creating
 * one and starting Google's verification, its reviews and replies, and how many people called, asked for directions
 * or opened the website. Every call goes through the owner's token; WURK never holds a Google password.
 */
final readonly class GoogleBusiness
{
    public const CHANNEL = 'google.business';

    public const SCOPE = 'openid email https://www.googleapis.com/auth/business.manage';

    private const INFO = 'https://mybusinessbusinessinformation.googleapis.com/v1/';

    private const READ_MASK = 'name,title,storefrontAddress,phoneNumbers,websiteUri,regularHours,profile,metadata,categories';

    public const DAYS = ['MONDAY', 'TUESDAY', 'WEDNESDAY', 'THURSDAY', 'FRIDAY', 'SATURDAY', 'SUNDAY'];

    public function __construct(private ProviderCredentials $providers) {}

    /** WURK's Google app is set up in Admin → Connections. */
    public function available(): bool
    {
        $c = $this->credentials();

        return $c['client_id'] !== '' && $c['client_secret'] !== '';
    }

    /** @return array{client_id: string, client_secret: string} */
    public function credentials(): array
    {
        $c = (array) ($this->providers->active(self::CHANNEL)['credentials'] ?? []);

        return ['client_id' => (string) ($c['client_id'] ?? ''), 'client_secret' => (string) ($c['client_secret'] ?? '')];
    }

    /**
     * The owner's business accounts.
     *
     * @return list<array{name: string, label: string}>
     */
    public function accounts(GoogleProfile $p): array
    {
        $r = $this->call($p)->get('https://mybusinessaccountmanagement.googleapis.com/v1/accounts');

        return array_values(array_map(fn (array $a) => ['name' => (string) $a['name'], 'label' => (string) ($a['accountName'] ?? $a['name'])], (array) $r->json('accounts', [])));
    }

    /**
     * Listings in an account.
     *
     * @return list<array<string, mixed>>
     */
    public function locations(GoogleProfile $p, string $account): array
    {
        return array_values((array) $this->call($p)->get(self::INFO.$account.'/locations', ['readMask' => self::READ_MASK, 'pageSize' => 100])->json('locations', []));
    }

    /** @return array<string, mixed> */
    public function location(GoogleProfile $p, string $location): array
    {
        return (array) $this->call($p)->get(self::INFO.$location, ['readMask' => self::READ_MASK])->json();
    }

    /**
     * Changes the given fields of a listing (Google may review a change before it shows).
     *
     * @param  array<string, mixed>  $fields  Google's field names, e.g. ['websiteUri' => …]
     * @param  list<string>  $mask
     */
    public function update(GoogleProfile $p, string $location, array $fields, array $mask): void
    {
        $this->call($p)->patch(self::INFO.$location.'?updateMask='.implode(',', $mask), $fields);
    }

    /**
     * Categories Google offers in South Africa for a word ("salon").
     *
     * @return list<array{name: string, label: string}>
     */
    public function categories(GoogleProfile $p, string $search): array
    {
        $r = $this->call($p)->get(self::INFO.'categories', ['regionCode' => 'ZA', 'languageCode' => 'en', 'view' => 'BASIC', 'pageSize' => 10,
            'filter' => 'displayname='.str_replace(['"', '\\'], '', $search)]);

        return array_values(array_map(fn (array $c) => ['name' => (string) $c['name'], 'label' => (string) ($c['displayName'] ?? $c['name'])], (array) $r->json('categories', [])));
    }

    /**
     * Creates a listing in the owner's account. It shows on Google once verified.
     *
     * @param  array<string, mixed>  $listing
     * @return array<string, mixed>
     */
    public function create(GoogleProfile $p, string $account, array $listing): array
    {
        return (array) $this->call($p)->post(self::INFO.$account.'/locations?requestId='.Str::uuid(), $listing)->json();
    }

    /**
     * How Google can verify this listing (SMS, call, email, postcard…).
     *
     * @return list<array{method: string, label: string}>
     */
    public function verificationOptions(GoogleProfile $p, string $location): array
    {
        $r = $this->call($p)->post('https://mybusinessverifications.googleapis.com/v1/'.$location.':fetchVerificationOptions', ['languageCode' => 'en']);

        return array_values(array_map(function (array $o): array {
            $method = (string) ($o['verificationMethod'] ?? '');
            $label = match ($method) {
                'SMS' => 'A text message to '.($o['phoneNumber'] ?? 'your phone'),
                'PHONE_CALL' => 'A phone call to '.($o['phoneNumber'] ?? 'your phone'),
                'EMAIL' => 'An email to '.(($o['emailData']['user'] ?? '…').'@'.($o['emailData']['domain'] ?? '…')),
                'ADDRESS' => 'A postcard to your business address (takes about 2 weeks)',
                'VETTED_PARTNER' => 'Verified by a Google partner',
                default => 'A short video of your business (in the Google Maps app)',
            };

            return ['method' => $method, 'label' => $label, 'phone' => $o['phoneNumber'] ?? null, 'email' => isset($o['emailData']) ? ($o['emailData']['user'] ?? '').'@'.($o['emailData']['domain'] ?? '') : null];
        }, (array) $r->json('options', [])));
    }

    /**
     * Starts verification by $method; returns the verification's name for entering the code.
     *
     * @param  array<string, mixed>  $detail  phoneNumber | emailAddress, as the option gave it
     */
    public function verify(GoogleProfile $p, string $location, string $method, array $detail): string
    {
        return (string) $this->call($p)->post('https://mybusinessverifications.googleapis.com/v1/'.$location.':verify',
            ['method' => $method, 'languageCode' => 'en', ...$detail])->json('verification.name');
    }

    public function completeVerification(GoogleProfile $p, string $verification, string $pin): void
    {
        $this->call($p)->post('https://mybusinessverifications.googleapis.com/v1/'.$verification.':complete', ['pin' => $pin]);
    }

    /** Whether the owner manages the listing on Google (verified). */
    public function verified(GoogleProfile $p, string $location): bool
    {
        return (bool) $this->call($p)->get('https://mybusinessverifications.googleapis.com/v1/'.$location.'/VoiceOfMerchantState')->json('hasVoiceOfMerchant', false);
    }

    /**
     * The listing's reviews, newest first (all pages, up to $max).
     *
     * @return list<array<string, mixed>>
     */
    public function reviews(GoogleProfile $p, int $max = 200): array
    {
        $out = [];
        $token = null;
        do {
            $r = $this->call($p)->get('https://mybusiness.googleapis.com/v4/'.$p->account.'/'.$p->location.'/reviews', array_filter(['pageSize' => 50, 'pageToken' => $token, 'orderBy' => 'updateTime desc']));
            $out = [...$out, ...array_values((array) $r->json('reviews', []))];
            $token = $r->json('nextPageToken');
        } while (is_string($token) && $token !== '' && count($out) < $max);

        return $out;
    }

    public function reply(GoogleProfile $p, string $review, string $text): void
    {
        $this->call($p)->put('https://mybusiness.googleapis.com/v4/'.$review.'/reply', ['comment' => $text]);
    }

    /**
     * Calls, direction requests and website clicks from the listing over the last $days days.
     *
     * @return array{calls: int, directions: int, website: int}
     */
    public function insights(GoogleProfile $p, int $days = 30): array
    {
        $from = now()->subDays($days);
        $to = now()->subDay();
        $q = 'dailyMetrics=CALL_CLICKS&dailyMetrics=BUSINESS_DIRECTION_REQUESTS&dailyMetrics=WEBSITE_CLICKS'
            ."&dailyRange.start_date.year={$from->year}&dailyRange.start_date.month={$from->month}&dailyRange.start_date.day={$from->day}"
            ."&dailyRange.end_date.year={$to->year}&dailyRange.end_date.month={$to->month}&dailyRange.end_date.day={$to->day}";
        $r = $this->call($p)->get('https://businessprofileperformance.googleapis.com/v1/'.$p->location.':fetchMultiDailyMetricsTimeSeries?'.$q);
        $sum = ['CALL_CLICKS' => 0, 'BUSINESS_DIRECTION_REQUESTS' => 0, 'WEBSITE_CLICKS' => 0];
        foreach ((array) $r->json('multiDailyMetricTimeSeries', []) as $group) {
            foreach ((array) ($group['dailyMetricTimeSeries'] ?? []) as $series) {
                $metric = (string) ($series['dailyMetric'] ?? '');
                foreach ((array) ($series['timeSeries']['datedValues'] ?? []) as $v) {
                    if (isset($sum[$metric])) {
                        $sum[$metric] += (int) ($v['value'] ?? 0);
                    }
                }
            }
        }

        return ['calls' => $sum['CALL_CLICKS'], 'directions' => $sum['BUSINESS_DIRECTION_REQUESTS'], 'website' => $sum['WEBSITE_CLICKS']];
    }

    /** Forgets the owner's grant at Google (best effort). */
    public function revoke(GoogleProfile $p): void
    {
        try {
            Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/revoke', ['token' => $p->refresh_token ?: $p->access_token]);
        } catch (\Throwable) {
            // the tokens are deleted either way
        }
    }

    /** An authorised request that throws on any error (a GoogleError with Google's own message). */
    private function call(GoogleProfile $p): PendingRequest
    {
        return Http::timeout(20)->acceptJson()->withToken($this->fresh($p))
            ->throw(function (Response $r): void {
                throw new GoogleError((string) ($r->json('error.message') ?? 'Google answered '.$r->status()), $r->status());
            });
    }

    private function fresh(GoogleProfile $p): string
    {
        if ($p->expires_at === null || $p->expires_at->isAfter(now()->addMinute())) {
            return (string) $p->access_token;
        }
        $c = $this->credentials();
        try {
            $r = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', ['grant_type' => 'refresh_token', 'refresh_token' => (string) $p->refresh_token,
                'client_id' => $c['client_id'], 'client_secret' => $c['client_secret']]);
        } catch (ConnectionException) {
            throw new GoogleError('Couldn’t reach Google. Try again in a minute.', 0);
        }
        if (! $r->successful()) {
            throw new GoogleError('Google has disconnected WURK from your account. Connect again to carry on.', 401);
        }
        $p->update(['access_token' => (string) $r->json('access_token'), 'expires_at' => now()->addSeconds((int) $r->json('expires_in', 3600)),
            'refresh_token' => (string) ($r->json('refresh_token') ?: $p->refresh_token)]);

        return (string) $p->access_token;
    }
}
