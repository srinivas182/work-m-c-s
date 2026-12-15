<?php

declare(strict_types=1);

namespace Wurk\Counter\Drivers;

use Illuminate\Support\Facades\Http;
use Throwable;
use Wurk\Counter\Models\CounterCharge;
use Wurk\Counter\Models\CounterSettings;

/**
 * Zapper (zapper.gitbook.io/integrations): an invoice for the exact amount on the business's site, whose code we show
 * as a QR; confirmed from the merchant's payments, matched on the invoice's external reference with status success.
 */
final class Zapper implements QrProvider
{
    public const INVOICES = 'https://api.zapper.com/business/api/v1/merchants/%d/sites/%d/invoices';

    public const PAYMENTS = 'https://apps.zapper.com/api/v1/merchants/%d/payments';

    public function ready(CounterSettings $s): bool
    {
        return $s->zapper_merchant_id !== null && $s->zapper_site_id !== null && $s->zapper_token !== null && $s->zapper_token !== '';
    }

    public function create(CounterSettings $s, string $reference, int $cents): array
    {
        try {
            $r = Http::withToken((string) $s->zapper_token)->accept('text/plain')->timeout(10)
                ->post(sprintf(self::INVOICES, $s->zapper_merchant_id, $s->zapper_site_id), [
                    'externalReference' => $reference, 'siteReference' => $reference, 'currencyISOCode' => 'ZAR', 'amount' => $cents,
                    'lineItems' => [['productCode' => 'COUNTER', 'name' => 'Payment '.$reference, 'unitPrice' => $cents, 'quantity' => 1]],
                    'origin' => 'WURK', 'originReference' => $reference, 'createdUTCDate' => now()->utc()->format('Y-m-d\TH:i:s.v\Z'),
                ]);
        } catch (Throwable $e) {
            report($e);

            throw new QrProviderError('Zapper didn’t answer. Try again, or use SnapScan or the card machine.');
        }
        if (! $r->successful() || trim($r->body()) === '') {
            throw new QrProviderError($r->status() === 401 ? 'Zapper didn’t accept your integration token. Check it in Settings → QR pay at the counter.' : 'Zapper couldn’t make the code just now.');
        }

        return ['code' => trim($r->body()), 'provider_ref' => $r->header('reference') ?: null];
    }

    public function paid(CounterSettings $s, CounterCharge $charge): bool
    {
        try {
            $r = Http::withToken((string) $s->zapper_token)->acceptJson()->timeout(8)->get(sprintf(self::PAYMENTS, $s->zapper_merchant_id), [
                'startDate' => $charge->created_at->copy()->subMinutes(5)->utc()->format('Y-m-d\TH:i:s.v\Z'),
                'endDate' => now()->addMinute()->utc()->format('Y-m-d\TH:i:s.v\Z'), 'merchantSiteId' => $s->zapper_site_id,
            ]);
        } catch (Throwable $e) {
            report($e);

            return false;
        }

        return $r->successful() && collect((array) $r->json())->contains(fn ($p) => is_array($p) && strtolower((string) ($p['paymentStatus'] ?? '')) === 'success'
            && ($p['invoiceExternalReference'] ?? null) === $charge->reference); // the invoice is for the exact amount, and is closed once paid
    }
}
