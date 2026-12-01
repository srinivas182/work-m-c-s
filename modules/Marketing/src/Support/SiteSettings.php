<?php

declare(strict_types=1);

namespace Wurk\Marketing\Support;

use Throwable;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\PlatformCredit;
use Wurk\Security\Contracts\PlatformSettings;

/**
 * WURK's marketing-site settings (Admin → Marketing site, Sprint 28): the developer credit shown everywhere, the
 * founding offer, the WhatsApp number on the site, search engines' ownership codes and the IndexNow key.
 *
 * @phpstan-type Site array{credit_text: string, credit_url: string, founding_limit: int, whatsapp: string|null,
 *     google_verification: string|null, bing_verification: string|null, indexnow_key: string}
 */
final readonly class SiteSettings implements PlatformCredit
{
    public const KEY = 'marketing.site';

    public function __construct(private PlatformSettings $settings) {}

    /** @return Site */
    public function all(): array
    {
        try {
            $s = (array) $this->settings->get(self::KEY, []);
        } catch (Throwable) {
            $s = null; // no database yet (a new server, or the image's smoke test): the configured defaults
        }
        $key = (string) ($s['indexnow_key'] ?? '');
        if ($s !== null && ! preg_match('/^[a-f0-9]{32}$/', $key)) {
            // IndexNow (28.4): a public key proving the site is WURK's, served at /{key}.txt. Made once.
            $key = bin2hex(random_bytes(16));
            $this->settings->set(self::KEY, [...$s, 'indexnow_key' => $key], null);
        }
        $s ??= [];

        return [
            'credit_text' => array_key_exists('credit_text', $s) ? (string) $s['credit_text'] : (string) config('wurk.credit.text', ''),
            'credit_url' => array_key_exists('credit_url', $s) ? (string) $s['credit_url'] : (string) config('wurk.credit.url', ''),
            'founding_limit' => (int) ($s['founding_limit'] ?? 1000),
            'whatsapp' => isset($s['whatsapp']) && $s['whatsapp'] !== '' ? (string) $s['whatsapp'] : null,
            'google_verification' => isset($s['google_verification']) && $s['google_verification'] !== '' ? (string) $s['google_verification'] : null,
            'bing_verification' => isset($s['bing_verification']) && $s['bing_verification'] !== '' ? (string) $s['bing_verification'] : null,
            'indexnow_key' => $key,
        ];
    }

    /** @param array{credit_text: string, credit_url: string, founding_limit: int, whatsapp: string|null, google_verification: string|null, bing_verification: string|null} $data */
    public function save(array $data, ?string $by): void
    {
        $this->settings->set(self::KEY, [...$data, 'indexnow_key' => $this->all()['indexnow_key']], $by);
    }

    public function get(): ?array
    {
        $s = $this->all();
        $text = trim($s['credit_text']);

        return $text === '' ? null : ['text' => $text, 'url' => trim($s['credit_url'])];
    }

    /**
     * The founding offer (28.2): the first N businesses keep their price while they stay on their package (they
     * always do: package versions are grandfathered). How many places are left, or null when the offer is off.
     */
    public function foundingPlacesLeft(): ?int
    {
        $limit = $this->all()['founding_limit'];
        if ($limit <= 0) {
            return null;
        }
        $taken = count(app(Entitlements::class)->subscribedSince());

        return max(0, $limit - $taken);
    }
}
