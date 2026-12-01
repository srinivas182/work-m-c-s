<?php

declare(strict_types=1);

namespace Wurk\Counter\Http\Controllers;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Wurk\Counter\Drivers\QrProviderError;
use Wurk\Counter\Models\CounterCharge;
use Wurk\Counter\Support\Counter;

/** The QR at the counter (Sprint 40): show one for an amount, ask whether it's paid, confirm by hand, or cancel. */
final readonly class ChargesController
{
    public function __construct(private Counter $counter) {}

    public function store(Request $request): JsonResponse
    {
        $d = $request->validate(['provider' => ['required', Rule::in(array_keys(Counter::PROVIDERS))], 'amount' => ['required', 'numeric', 'min:1', 'max:1000000'],
            'branch_id' => ['nullable', 'string', 'size:26']]);
        try {
            $charge = $this->counter->start($d['provider'], (int) round((float) $d['amount'] * 100), (string) $request->user()?->getAuthIdentifier(), $d['branch_id'] ?? null);
        } catch (QrProviderError $e) {
            throw ValidationException::withMessages(['provider' => $e->getMessage()]);
        }

        return response()->json($this->present($charge), 201);
    }

    public function show(string $charge): JsonResponse
    {
        $c = CounterCharge::query()->findOrFail($charge);
        $this->counter->check($c);

        return response()->json(['id' => $c->id, 'status' => $c->status]);
    }

    public function confirm(Request $request, string $charge): JsonResponse
    {
        $c = CounterCharge::query()->findOrFail($charge);
        $this->counter->confirmByHand($c, (string) $request->user()?->getAuthIdentifier());

        return response()->json(['id' => $c->id, 'status' => $c->status]);
    }

    public function cancel(string $charge): JsonResponse
    {
        $c = CounterCharge::query()->findOrFail($charge);
        $this->counter->cancel($c);

        return response()->json(['id' => $c->id, 'status' => $c->status]);
    }

    /** @return array{id: string, reference: string, provider: string, amount_cents: int, status: string, qr: string, confirms: bool} */
    private function present(CounterCharge $c): array
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(320, 2), new SvgImageBackEnd)))->writeString($c->code);

        return ['id' => $c->id, 'reference' => $c->reference, 'provider' => $c->provider, 'amount_cents' => $c->amount_cents, 'status' => $c->status,
            'qr' => 'data:image/svg+xml;base64,'.base64_encode($svg), 'confirms' => $this->counter->confirms($c->provider)];
    }
}
