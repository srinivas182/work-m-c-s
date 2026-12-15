<?php

declare(strict_types=1);

namespace Wurk\Counter\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Counter\Support\Counter;

/** Settings → QR pay at the counter (Sprint 40): the business's SnapScan and Zapper accounts, and its tap-to-pay partner. */
final readonly class CounterSettingsController
{
    public function __construct(private Counter $counter) {}

    public function show(): Response
    {
        $s = $this->counter->settings();

        return Inertia::render('Counter::Settings', [
            'settings' => ['snapscan_code' => $s->snapscan_code, 'has_snapscan_key' => (string) $s->snapscan_key !== '', 'zapper_merchant_id' => $s->zapper_merchant_id,
                'zapper_site_id' => $s->zapper_site_id, 'has_zapper_token' => (string) $s->zapper_token !== '', 'tap_partner' => $s->tap_partner],
            'ready' => $this->counter->providers(),
            'partners' => Counter::TAP_PARTNERS,
        ]);
    }

    public function save(Request $request, AuditLog $audit): RedirectResponse
    {
        $d = $request->validate([
            'snapscan_code' => ['nullable', 'string', 'max:60', 'regex:/^[A-Za-z0-9_-]+$/'], 'snapscan_key' => ['nullable', 'string', 'max:200'],
            'zapper_merchant_id' => ['nullable', 'integer', 'min:1'], 'zapper_site_id' => ['nullable', 'integer', 'min:1', 'required_with:zapper_merchant_id'],
            'zapper_token' => ['nullable', 'string', 'max:2000'], 'tap_partner' => ['nullable', Rule::in(array_keys(Counter::TAP_PARTNERS))],
        ], ['snapscan_code.regex' => 'Your SnapCode is the letters and numbers after pos.snapscan.io/qr/ on your SnapScan sticker.']);
        $s = $this->counter->settings();
        $s->fill(['snapscan_code' => $d['snapscan_code'] ?? null, 'zapper_merchant_id' => $d['zapper_merchant_id'] ?? null, 'zapper_site_id' => $d['zapper_site_id'] ?? null,
            'tap_partner' => $d['tap_partner'] ?? null]);
        foreach (['snapscan_key', 'zapper_token'] as $secret) { // blank keeps the saved key; "-" removes it
            $v = trim((string) ($d[$secret] ?? ''));
            if ($v !== '') {
                $s->{$secret} = $v === '-' ? null : $v;
            }
        }
        $s->save();
        $audit->record('counter.settings_saved', 'counter_settings', $s->tenant_id, ['snapscan' => $s->snapscan_code !== null, 'zapper' => $s->zapper_merchant_id !== null,
            'tap' => $s->tap_partner, 'by' => $request->user()?->getAuthIdentifier()]);

        return back()->with('status', 'Saved.');
    }
}
