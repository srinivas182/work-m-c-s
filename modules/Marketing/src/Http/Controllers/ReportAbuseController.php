<?php

declare(strict_types=1);

namespace Wurk\Marketing\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use Wurk\Marketing\Support\RendersMarketingPages;
use Wurk\Security\Contracts\TrustFlags;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * wurk.co.za/report-abuse (Sprint 130): anyone can tell WURK about a fake, scam or harmful website made with WURK.
 * Every business website links here ("Report this website"). Reports go to Admin → Trust and safety.
 */
final class ReportAbuseController
{
    use RendersMarketingPages;

    public const REASONS = [
        'phishing' => 'It pretends to be a bank or another company, or asks for passwords or card details',
        'scam' => 'It’s a scam or a fake business',
        'harmful' => 'It has harmful, hateful or illegal content',
        'copyright' => 'It uses my photos, writing or brand without permission',
        'other' => 'Something else',
    ];

    public function show(Request $request): Response
    {
        $site = self::host((string) $request->query('site', ''));

        return $this->page('Marketing::ReportAbuse', ['site' => $site, 'reasons' => self::REASONS]);
    }

    public function store(Request $request, TrustFlags $flags, TenantDirectory $tenants): RedirectResponse
    {
        $thanks = 'Thank you. WURK’s team will look at this website, usually within one working day.';
        if ($request->filled('website')) { // bots fill every field; people never see this one
            return back()->with('status', $thanks);
        }
        $data = $request->validate([
            'site' => ['required', 'string', 'max:255'],
            'reason' => ['required', 'in:'.implode(',', array_keys(self::REASONS))],
            'message' => ['nullable', 'string', 'max:2000'],
            'contact' => ['nullable', 'string', 'max:255'],
        ]);
        $host = self::host((string) $data['site']);
        if ($host === '') {
            return back()->withErrors(['site' => 'Enter the website’s address, like example.wurk.co.za.'])->withInput();
        }
        $tenant = $tenants->findByHost($host);
        $flags->raise(TrustFlags::REPORT, $tenant?->tenantId(), ($tenant?->displayName() ?? $host).': '.self::REASONS[$data['reason']],
            ['reason' => $data['reason'], 'message' => (string) ($data['message'] ?? ''), 'ip_hash' => substr(hash('sha256', (string) $request->ip().'|'.config('app.key')), 0, 16)],
            null, $host, isset($data['contact']) && trim((string) $data['contact']) !== '' ? trim((string) $data['contact']) : null);

        return redirect('/report-abuse')->with('status', $thanks);
    }

    /** Just the host: "https://shop.wurk.co.za/about" → "shop.wurk.co.za". */
    private static function host(string $value): string
    {
        $value = trim(mb_strtolower($value));
        $host = parse_url(str_contains($value, '://') ? $value : 'https://'.$value, PHP_URL_HOST);

        return is_string($host) && preg_match('/^[a-z0-9.-]{3,253}$/', $host) === 1 && str_contains($host, '.') ? $host : '';
    }
}
