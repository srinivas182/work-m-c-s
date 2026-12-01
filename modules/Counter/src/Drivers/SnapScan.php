<?php

declare(strict_types=1);

namespace Wurk\Counter\Drivers;

use Illuminate\Support\Facades\Http;
use Throwable;
use Wurk\Counter\Models\CounterCharge;
use Wurk\Counter\Models\CounterSettings;

/**
 * SnapScan (developer.getsnapscan.com): a QR URL with the business's SnapCode, our reference as `id`, the amount in
 * cents and `strict=true` (it can't be paid twice or for less); confirmed with the Merchant API, filtered by
 * merchantReference and status=completed (HTTP basic auth with the API key as the user name).
 */
final class SnapScan implements QrProvider
{
    public const QR = 'https://pos.snapscan.io/qr/';

    public const API = 'https://pos.snapscan.io/merchant/api/v1/payments';

    public function ready(CounterSettings $s): bool
    {
        return $s->snapscan_code !== null && $s->snapscan_code !== '';
    }

    public function create(CounterSettings $s, string $reference, int $cents): array
    {
        return ['code' => self::QR.rawurlencode((string) $s->snapscan_code).'?'.http_build_query(['id' => $reference, 'amount' => $cents, 'strict' => 'true']), 'provider_ref' => null];
    }

    public function paid(CounterSettings $s, CounterCharge $charge): bool
    {
        if ($s->snapscan_key === null || $s->snapscan_key === '') {
            return false; // no API key: staff confirm it themselves
        }
        try {
            $r = Http::withBasicAuth((string) $s->snapscan_key, '')->acceptJson()->timeout(8)
                ->get(self::API, ['merchantReference' => $charge->reference, 'status' => 'completed']);
        } catch (Throwable $e) {
            report($e);

            return false;
        }

        return $r->successful() && collect((array) $r->json())->contains(fn ($p) => is_array($p) && ($p['status'] ?? '') === 'completed'
            && ($p['merchantReference'] ?? '') === $charge->reference && (int) ($p['totalAmount'] ?? 0) - (int) ($p['tipAmount'] ?? 0) >= $charge->amount_cents);
    }
}
