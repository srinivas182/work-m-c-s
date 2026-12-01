<?php

declare(strict_types=1);

namespace Wurk\Marketing\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Marketing\Support\HeadlineTest;
use Wurk\Marketing\Support\SiteSettings;

/** Admin → Marketing site (Sprint 28): the developer credit, founding offer, WhatsApp number and search engines. */
final class SiteController
{
    public function __construct(private readonly SiteSettings $site) {}

    public function show(): Response
    {
        $s = $this->site->all();

        return Inertia::render('Marketing::Admin/Site', [
            'settings' => [
                'credit_text' => $s['credit_text'], 'credit_url' => $s['credit_url'], 'founding_limit' => $s['founding_limit'],
                'whatsapp' => $s['whatsapp'], 'google_verification' => $s['google_verification'], 'bing_verification' => $s['bing_verification'],
            ],
            'foundingLeft' => $this->site->foundingPlacesLeft(),
            'headlines' => app(HeadlineTest::class)->results(),
            'indexnow' => ['on' => (bool) config('wurk.seo.indexnow'), 'key_url' => 'https://'.config('wurk.domains.root').'/'.$s['indexnow_key'].'.txt'],
            'links' => [
                'sitemap' => 'https://'.config('wurk.domains.root').'/sitemap.xml',
                'robots' => 'https://'.config('wurk.domains.root').'/robots.txt',
                'llms' => 'https://'.config('wurk.domains.root').'/llms.txt',
            ],
        ]);
    }

    public function update(Request $request, AuditLog $audit): RedirectResponse
    {
        $d = $request->validate([
            'credit_text' => ['nullable', 'string', 'max:80'],
            'credit_url' => ['nullable', 'url:https', 'max:200'],
            'founding_limit' => ['required', 'integer', 'between:0,100000'],
            'whatsapp' => ['nullable', 'string', 'regex:/^\+?[0-9 ]{9,16}$/'],
            'google_verification' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'bing_verification' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9_\-]+$/'],
        ], [
            'whatsapp.regex' => 'Give the WhatsApp number with its country code, for example +27 82 123 4567.',
            'google_verification.regex' => 'Paste only the code from Google’s meta tag (the content="…" part).',
            'bing_verification.regex' => 'Paste only the code from Bing’s meta tag (the content="…" part).',
        ]);
        $before = $this->site->all();
        $data = [
            'credit_text' => trim(strip_tags((string) ($d['credit_text'] ?? ''))),
            'credit_url' => trim((string) ($d['credit_url'] ?? '')),
            'founding_limit' => (int) $d['founding_limit'],
            'whatsapp' => isset($d['whatsapp']) ? '+'.ltrim((string) preg_replace('/\s+/', '', (string) $d['whatsapp']), '+') : null,
            'google_verification' => $d['google_verification'] ?? null,
            'bing_verification' => $d['bing_verification'] ?? null,
        ];
        $this->site->save($data, (string) $request->user()?->getAuthIdentifier());
        $audit->record('marketing.site_settings', 'platform', 'marketing-site', ['before' => array_diff_key($before, ['indexnow_key' => 1]), 'after' => $data]);

        return back()->with('status', 'Marketing site saved. The credit changes on every page and business website within a few minutes.');
    }
}
