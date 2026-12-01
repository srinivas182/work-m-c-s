<?php

declare(strict_types=1);

namespace Wurk\Social\Support;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Wurk\Messaging\Contracts\ProviderCredentials;

/**
 * Meta's Graph API for posting (Sprint 33), as the business's own Facebook Page: its Pages and their linked Instagram
 * accounts, a photo or text post to the Page, and a photo post to Instagram (made, then published). The user's token
 * is exchanged for a long-lived one and only the Page's token is kept, encrypted.
 */
final readonly class MetaGraph
{
    public const CHANNEL = 'social.meta';

    public const SCOPES = 'pages_show_list,pages_manage_posts,pages_read_engagement,instagram_basic,instagram_content_publish,business_management';

    public function __construct(private ProviderCredentials $providers) {}

    /** @return array{app_id: string, app_secret: string, config_id: string, version: string} */
    public function app(): array
    {
        $p = (array) ($this->providers->active(self::CHANNEL) ?? []);
        $c = (array) ($p['credentials'] ?? []);
        $s = (array) ($p['settings'] ?? []);

        return ['app_id' => (string) ($c['app_id'] ?? ''), 'app_secret' => (string) ($c['app_secret'] ?? ''), 'config_id' => (string) ($s['config_id'] ?? ''),
            'version' => preg_match('/^v\d{2}\.\d$/', (string) ($s['api_version'] ?? '')) === 1 ? (string) $s['api_version'] : 'v23.0'];
    }

    public function available(): bool
    {
        $a = $this->app();

        return $a['app_id'] !== '' && $a['app_secret'] !== '';
    }

    public function loginUrl(string $redirect, string $state): string
    {
        $a = $this->app();

        return 'https://www.facebook.com/'.$a['version'].'/dialog/oauth?'.http_build_query(array_filter([
            'client_id' => $a['app_id'], 'redirect_uri' => $redirect, 'state' => $state, 'response_type' => 'code',
            'config_id' => $a['config_id'] ?: null, 'scope' => $a['config_id'] === '' ? self::SCOPES : null,
        ]));
    }

    /** A long-lived user token from the sign-in code. */
    public function userToken(string $code, string $redirect): string
    {
        $a = $this->app();
        $short = (string) $this->graph()->get('oauth/access_token', ['client_id' => $a['app_id'], 'client_secret' => $a['app_secret'], 'redirect_uri' => $redirect, 'code' => $code])->json('access_token');

        return (string) $this->graph()->get('oauth/access_token', ['grant_type' => 'fb_exchange_token', 'client_id' => $a['app_id'], 'client_secret' => $a['app_secret'],
            'fb_exchange_token' => $short])->json('access_token');
    }

    /**
     * The Pages the person manages, with each one's token and linked Instagram account.
     *
     * @return list<array{id: string, name: string, token: string, ig_id: string|null, ig_username: string|null}>
     */
    public function pages(string $userToken): array
    {
        $r = $this->graph()->get('me/accounts', ['access_token' => $userToken, 'fields' => 'id,name,access_token,instagram_business_account{id,username}', 'limit' => 50]);

        return array_values(array_map(fn (array $p) => ['id' => (string) $p['id'], 'name' => (string) ($p['name'] ?? ''), 'token' => (string) ($p['access_token'] ?? ''),
            'ig_id' => isset($p['instagram_business_account']['id']) ? (string) $p['instagram_business_account']['id'] : null,
            'ig_username' => $p['instagram_business_account']['username'] ?? null], (array) $r->json('data', [])));
    }

    /** A post on the Page: a photo with its caption, or text alone. Returns the post's id. */
    public function postToPage(string $pageId, string $token, string $caption, ?string $imageUrl): string
    {
        $r = $imageUrl === null
            ? $this->graph()->post($pageId.'/feed', ['message' => $caption, 'access_token' => $token])
            : $this->graph()->post($pageId.'/photos', ['url' => $imageUrl, 'caption' => $caption, 'access_token' => $token]);

        return (string) ($r->json('post_id') ?? $r->json('id'));
    }

    /** A photo post on Instagram (Instagram needs a photo). Returns the media id. */
    public function postToInstagram(string $igUserId, string $token, string $caption, string $imageUrl): string
    {
        $container = (string) $this->graph()->post($igUserId.'/media', ['image_url' => $imageUrl, 'caption' => $caption, 'access_token' => $token])->json('id');

        return (string) $this->graph()->post($igUserId.'/media_publish', ['creation_id' => $container, 'access_token' => $token])->json('id');
    }

    private function graph(): PendingRequest
    {
        return Http::baseUrl('https://graph.facebook.com/'.$this->app()['version'].'/')->timeout(30)->acceptJson()->asForm()
            ->throw(function (Response $r): void {
                throw new MetaError((string) ($r->json('error.error_user_msg') ?? $r->json('error.message') ?? 'Meta answered '.$r->status()), $r->status());
            });
    }
}
