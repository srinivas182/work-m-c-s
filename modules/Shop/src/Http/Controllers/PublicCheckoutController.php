<?php

declare(strict_types=1);

namespace Wurk\Shop\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Wurk\Messaging\Contracts\MessageTemplates;
use Wurk\Payments\Contracts\BusinessPayments;
use Wurk\Payments\Contracts\CouponCustomer;
use Wurk\Payments\Contracts\Coupons;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Money\Money;
use Wurk\Shipping\Contracts\Couriers;
use Wurk\Shipping\Contracts\ShippingProblem;
use Wurk\Shop\Mail\OrderPlacedMail;
use Wurk\Shop\Models\Order;
use Wurk\Shop\Models\OrderItem;
use Wurk\Shop\Models\Product;
use Wurk\Shop\Models\ShopSettings;
use Wurk\Shop\Models\StockAlert;
use Wurk\Shop\Models\Variant;
use Wurk\Shop\Support\BranchStock;
use Wurk\Shop\Support\CheckoutProblem;
use Wurk\Shop\Support\LeftCarts;
use Wurk\Shop\Support\OrderMessages;
use Wurk\Shop\Support\OrderPayments;
use Wurk\Shop\Support\OrderPlacer;
use Wurk\Shop\Support\PriceBreaks;
use Wurk\Shop\Support\ShopNumbers;
use Wurk\Shop\Support\ShopParcels;
use Wurk\Tenancy\Contracts\BranchDirectory;
use Wurk\Tenancy\Contracts\CurrentTenant;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/** The cart and checkout on the business's own address, and each order's signed page. */
final class PublicCheckoutController
{
    public function __construct(private TenantDirectory $tenants, private TenantContext $context, private Entitlements $entitlements) {}

    /** Current prices and availability for a cart (the cart never trusts what the browser remembers). */
    public function price(Request $request, string $handle): JsonResponse
    {
        return $this->within($handle, function () use ($request): JsonResponse {
            $data = $request->validate(['coupon' => ['nullable', 'string', 'max:40'], 'phone' => ['nullable', 'string', 'max:30'], 'branch' => ['nullable', 'string'], 'fulfilment' => ['nullable', 'in:collection,delivery'], 'lines' => ['present', 'array', 'max:30'], 'lines.*.variant' => ['required', 'string'], 'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:'.OrderPlacer::MAX_QUANTITY]]);
            $stock = app(BranchStock::class);
            $branch = $stock->fulfilling((string) ($data['fulfilment'] ?? 'collection'), $data['branch'] ?? null);
            $couriers = app(Couriers::class)->options($stock->fulfilling('delivery', null));
            $variants = Variant::query()->whereIn('id', array_column($data['lines'], 'variant'))->get()->keyBy('id');
            $products = Product::query()->whereIn('id', $variants->pluck('product_id'))->where('status', 'published')->get()->keyBy('id');
            $lines = [];
            // 123.3: how many of each product, for "buy more, pay less" (every choice of a product counts).
            $perProduct = [];
            foreach ($data['lines'] as $line) {
                $v = $variants[$line['variant']] ?? null;
                if ($v !== null) {
                    $perProduct[$v->product_id] = ($perProduct[$v->product_id] ?? 0) + (int) $line['quantity'];
                }
            }
            foreach ($data['lines'] as $line) {
                $v = $variants[$line['variant']] ?? null;
                $p = $v !== null ? ($products[$v->product_id] ?? null) : null;
                if ($v === null || $p === null) {
                    continue; // gone: dropped from the cart
                }
                $at = $stock->at($v, $branch); // in stock at this branch (null = not tracked)
                $base = $stock->priceAt($v, $branch);
                $lines[] = ['variant' => $v->id, 'name' => $p->name, 'label' => $v->label, 'slug' => $p->slug, 'photo' => $v->photo ?? ($p->photos ?? [])[0] ?? null,
                    'unit_cents' => PriceBreaks::unit($base, $p->price_breaks, $perProduct[$p->id] ?? 0), 'was_cents' => $base,
                    'break_percent' => PriceBreaks::percentFor($p->price_breaks, $perProduct[$p->id] ?? 0),
                    'quantity' => (int) $line['quantity'], 'available' => $at === null ? OrderPlacer::MAX_QUANTITY : max(0, $at)];
            }
            $s = ShopSettings::query()->find($this->context->id());
            $subtotal = array_sum(array_map(fn ($l) => $l['unit_cents'] * $l['quantity'], $lines));
            // A coupon (15.3b): quoted the same way checkout applies it — nothing reserved until the order is placed.
            $coupon = trim((string) ($data['coupon'] ?? '')) === '' ? null
                : app(Coupons::class)->quote((string) $data['coupon'], $subtotal, 'shop', CouponCustomer::key($data['phone'] ?? null));

            return new JsonResponse(['lines' => $lines, 'subtotal_cents' => $subtotal,
                'coupon' => $coupon === null ? null : ['ok' => $coupon['ok'], 'discount_cents' => $coupon['discount_cents'], 'message' => $coupon['message']], 'checkout' => [
                    'available' => app(BusinessPayments::class)->eftInstructions($branch) !== null || app(BusinessPayments::class)->available($branch) !== [],
                    'card' => app(BusinessPayments::class)->available($branch) !== [], 'offline' => app(BusinessPayments::class)->eftInstructions($branch) !== null,
                    'collection' => $s === null || $s->collection_enabled, 'collection_address' => $s?->collection_address,
                    // Several branches: customers choose where to collect from.
                    'branches' => count(app(BranchDirectory::class)->open()) > 1 ? array_map(fn (array $b) => ['id' => $b['id'], 'name' => $b['name'], 'address' => $b['address']], app(BranchDirectory::class)->open()) : [],
                    'branch' => $branch,
                    'delivery' => (bool) $s?->delivery_enabled || $couriers['courier'] || $couriers['pickup_points'], 'flat_delivery' => (bool) $s?->delivery_enabled,
                    'delivery_fee_cents' => (int) $s?->delivery_fee_cents, 'delivery_note' => $s?->delivery_note,
                    'couriers' => $couriers, // Bob Go (live rates) and Pargo (pickup points) from the ships-from branch
                ]]);
        });
    }

    public function checkout(Request $request, string $handle, OrderPlacer $placer): JsonResponse
    {
        return $this->within($handle, function (CurrentTenant $tenant) use ($request, $placer): JsonResponse {
            $data = $request->validate([
                'lines' => ['required', 'array', 'min:1', 'max:30'], 'lines.*.variant' => ['required', 'string'], 'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:'.OrderPlacer::MAX_QUANTITY],
                'name' => ['required', 'string', 'max:120'], 'phone' => ['required', 'string', 'max:40'], 'email' => ['nullable', 'email', 'max:160'],
                'fulfilment' => ['required', 'in:collection,delivery'], 'branch' => ['nullable', 'string'],
                'shipping' => ['nullable', 'array'], 'shipping.provider' => ['required_with:shipping', 'in:bobgo,pargo'], 'shipping.service' => ['nullable', 'string', 'max:120'],
                'shipping.pickup_point' => ['nullable', 'string', 'max:60'], 'shipping.pickup_point_name' => ['nullable', 'string', 'max:200'],
                'shipping.to' => ['nullable', 'array'], 'shipping.to.street' => ['nullable', 'string', 'max:200'], 'shipping.to.suburb' => ['nullable', 'string', 'max:120'],
                'shipping.to.city' => ['nullable', 'string', 'max:120'], 'shipping.to.postal_code' => ['nullable', 'string', 'max:10'], 'address' => ['nullable', 'string', 'max:400'], 'notes' => ['nullable', 'string', 'max:1000'],
                'payment' => ['nullable', 'in:card,offline'],
                'wallet' => ['nullable', 'array'], 'wallet.pass' => ['required_with:wallet', 'string', 'max:600'], 'wallet.cents' => ['required_with:wallet', 'integer', 'min:1'],
                'coupon' => ['nullable', 'string', 'max:40'],
                'cart' => ['nullable', 'string', 'max:40'], 'source' => ['nullable', 'string', 'max:30'], // 124: the saved cart, where they came from
                'consent' => ['accepted'], 'website' => ['nullable', 'string'],
            ], ['consent.accepted' => 'Please agree to be contacted about your order.']);
            $fulfilling = app(BranchStock::class)->fulfilling($data['fulfilment'], $data['branch'] ?? null);
            $method = $data['payment'] ?? (app(BusinessPayments::class)->available($fulfilling) !== [] ? 'card' : 'offline');
            if (($data['website'] ?? '') !== '') {
                return new JsonResponse(['placed' => true], 201); // a bot: no signal, no order
            }
            try {
                $order = $placer->place(array_values(array_map(fn ($l) => ['variant' => (string) $l['variant'], 'quantity' => (int) $l['quantity']], $data['lines'])),
                    ['name' => $data['name'], 'phone' => $data['phone'], 'email' => $data['email'] ?? null, 'address' => $data['address'] ?? null, 'notes' => $data['notes'] ?? null],
                    $data['fulfilment'], $method, $data['branch'] ?? null, $data['shipping'] ?? null,
                    isset($data['wallet']) ? ['pass' => (string) $data['wallet']['pass'], 'cents' => (int) $data['wallet']['cents']] : null, $data['coupon'] ?? null);
            } catch (CheckoutProblem $e) {
                return new JsonResponse(['message' => $e->getMessage()], 409);
            }

            $url = URL::signedRoute('shop.public.order', ['handle' => $tenant->handle(), 'order' => $order->id]);
            app(OrderMessages::class)->newOrder($order); // the shop's managers are told straight away
            // 124: the left cart is answered (no more reminders), and the order is counted with where it came from.
            $cart = app(LeftCarts::class)->ordered($data['cart'] ?? null, $order->id);
            $source = ShopNumbers::source($cart->source ?? $data['source'] ?? null);
            $order->update(['source' => $source, 'cart_id' => $cart?->id]);
            $numbers = app(ShopNumbers::class);
            $numbers->bump('orders'); // the shop: one order
            foreach (OrderItem::query()->where('order_id', $order->id)->pluck('variant_id')->unique() as $variantId) {
                $numbers->bumpProduct('orders', (string) (Variant::withTrashed()->whereKey((string) $variantId)->value('product_id') ?? '')); // each product in it
            }
            $numbers->bumpSource($source, 'orders');
            if ($order->status === 'paid') { // paid in full from the wallet at once: counted here (no "became paid" change)
                $numbers->bump('paid');
                $numbers->bump('revenue_cents', null, $order->total_cents);
                $numbers->bumpSource($source, 'revenue_cents', $order->total_cents);
            }
            if ($order->status === 'paid') { // the wallet paid for all of it
                return new JsonResponse(['placed' => true, 'number' => $order->number, 'total_cents' => $order->total_cents, 'due_cents' => 0, 'order_url' => $url], 201);
            }
            if ($method === 'card') {
                $pay = app(BusinessPayments::class)->start('shop-'.$order->id, $order->dueCents(), "Order #{$order->number}",
                    ['name' => $order->customer_name, 'email' => $order->customer_email], ['return' => $url, 'cancel' => $request->getSchemeAndHttpHost().'/cart'], branchId: $order->branch_id);
                if ($pay === null) {
                    $placer->release($order, 'cancelled', null); // can't take payment right now: give the stock straight back

                    return new JsonResponse(['message' => 'Card payment isn’t available right now. Please try again shortly, or contact us.'], 503);
                }

                return new JsonResponse(['placed' => true, 'number' => $order->number, 'total_cents' => $order->total_cents, 'pay_url' => $pay, 'order_url' => $url], 201);
            }
            if ($order->customer_email !== null) {
                $rand = fn (int $c) => Money::format((int) $c);
                $lines = array_values(OrderItem::query()->where('order_id', $order->id)->get()->map(fn (OrderItem $i) => "{$i->quantity} × {$i->product_name}".($i->variant_label ? " ({$i->variant_label})" : '').' — '.$rand($i->line_cents))->all());
                Mail::to($order->customer_email)->send(new OrderPlacedMail($tenant->displayName(), app(MessageTemplates::class)->subject('order.placed', $placedVars = ['business' => $tenant->displayName(), 'number' => (string) $order->number]), app(MessageTemplates::class)->text('order.placed', 'email', $placedVars), $order->number, $lines, $rand($order->total_cents),
                    app(BusinessPayments::class)->eftInstructions($order->branch_id), $url));
            }

            return new JsonResponse(['placed' => true, 'number' => $order->number, 'total_cents' => $order->total_cents, 'order_url' => $url], 201);
        });
    }

    /** The customer's page for their order (a signed link): what they ordered and how to pay. */
    public function order(string $handle, string $order): Response
    {
        $tenant = $this->tenants->findByHandle($handle) ?? abort(404);

        return $this->context->run($tenant, function () use ($tenant, $order): Response {
            $o = Order::query()->whereKey($order)->firstOrFail();
            if ($o->payment_method === 'card' && $o->status === 'awaiting_payment') {
                app(OrderPayments::class)->settle($o); // back from paying: confirm it now (the notification may follow)
                $o->refresh();
            }
            $s = ShopSettings::query()->find($this->context->id());
            $html = view('shop::public.order', [
                'business' => $tenant->displayName(), 'order' => $o, 'items' => OrderItem::query()->where('order_id', $o->id)->get(),
                'instructions' => $o->status === 'awaiting_payment' && $o->payment_method === 'offline' ? app(BusinessPayments::class)->eftInstructions($o->branch_id) : null,
                'collection' => $o->fulfilment === 'collection' ? $s?->collection_address : null,
                'placed' => $o->created_at->setTimezone($tenant->timezone())->format('j F Y, H:i'),
            ])->render();

            return new Response($html, 200, ['X-Robots-Tag' => 'noindex', 'Referrer-Policy' => 'no-referrer']);
        });
    }

    /** Only for an active business whose package includes the shop. */
    /** 123.5: "Tell me when it's back" — an email or a mobile number for one sold-out choice; asked twice counts once. */
    public function backInStock(Request $request, string $handle): JsonResponse
    {
        return $this->within($handle, function () use ($request): JsonResponse {
            $data = $request->validate(['variant' => ['required', 'string', 'max:40'], 'contact' => ['required', 'string', 'max:190']]);
            $variant = Variant::query()->whereKey((string) $data['variant'])->first();
            $product = $variant === null ? null : Product::query()->where('status', 'published')->whereKey($variant->product_id)->first();
            if ($variant === null || $product === null) {
                return new JsonResponse(['message' => 'That item isn’t available any more.'], 422);
            }
            $contact = trim((string) $data['contact']);
            $email = filter_var($contact, FILTER_VALIDATE_EMAIL) !== false ? mb_strtolower($contact) : null;
            $digits = (string) preg_replace('/\D/', '', $contact);
            $phone = $email === null && strlen($digits) >= 9 && strlen($digits) <= 15 ? (str_starts_with($digits, '0') ? '+27'.substr($digits, 1) : '+'.$digits) : null;
            if ($email === null && $phone === null) {
                return new JsonResponse(['message' => 'Enter an email address or a mobile number.'], 422);
            }
            StockAlert::query()->firstOrCreate(['variant_id' => $variant->id, 'email' => $email, 'phone' => $phone, 'notified_at' => null]);

            return new JsonResponse(['ok' => true]);
        });
    }

    /** 124.1: the shopper gave their details at checkout — the cart is saved (and remembered for reminders if they agreed). */
    public function saveCart(Request $request, string $handle): JsonResponse
    {
        return $this->within($handle, function () use ($request): JsonResponse {
            $data = $request->validate(['token' => ['nullable', 'string', 'max:40'], 'lines' => ['required', 'array', 'min:1', 'max:30'],
                'lines.*.variant' => ['required', 'string', 'max:40'], 'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:'.OrderPlacer::MAX_QUANTITY],
                'name' => ['nullable', 'string', 'max:120'], 'email' => ['nullable', 'email', 'max:190'], 'phone' => ['nullable', 'string', 'max:30'],
                'remind' => ['boolean'], 'source' => ['nullable', 'string', 'max:30']]);
            $phone = ($p = trim((string) ($data['phone'] ?? ''))) === '' ? null : $p;
            $token = app(LeftCarts::class)->save($data['token'] ?? null, array_values(array_map(fn ($l) => ['variant' => (string) $l['variant'], 'quantity' => (int) $l['quantity']], $data['lines'])),
                $data['name'] ?? null, $data['email'] ?? null, $phone, (bool) ($data['remind'] ?? false), $data['source'] ?? null);

            return new JsonResponse(['token' => $token]);
        });
    }

    /** 124.1: a reminder's link puts the cart back in this browser (any device). */
    public function resumeCart(string $handle, string $token): JsonResponse
    {
        return $this->within($handle, fn (): JsonResponse => ($lines = app(LeftCarts::class)->resume($token)) === null
            ? new JsonResponse(['message' => 'That cart has already been ordered or has expired.'], 404)
            : new JsonResponse(['lines' => $lines]));
    }

    /** 124.2: "Stop these reminders" — one tap, no sign-in. */
    public function stopReminders(string $handle, string $token): Response
    {
        $tenant = $this->tenants->findByHandle($handle) ?? abort(404);
        $this->context->run($tenant, fn () => app(LeftCarts::class)->stop($token));

        return response(view('shop::public.reminders-stopped', ['business' => $tenant->displayName(), 'site' => '/']));
    }

    /** 124.4/124.5: a product viewed or added to a cart, and a visit's source — counts only, nothing about the person. */
    public function event(Request $request, string $handle): JsonResponse
    {
        return $this->within($handle, function () use ($request): JsonResponse {
            $data = $request->validate(['type' => ['required', 'in:view,add,visit'], 'slug' => ['nullable', 'string', 'max:120'], 'source' => ['nullable', 'string', 'max:30']]);
            $numbers = app(ShopNumbers::class);
            if ($data['type'] === 'visit') {
                $numbers->bumpSource($data['source'] ?? null, 'visits');
            } else {
                $product = Product::query()->where('slug', (string) ($data['slug'] ?? ''))->where('status', 'published')->value('id');
                if ($product !== null) {
                    $numbers->bump($data['type'] === 'view' ? 'views' : 'adds', (string) $product);
                }
            }

            return new JsonResponse(null, 204);
        });
    }

    private function within(string $handle, \Closure $fn): JsonResponse
    {
        $tenant = $this->tenants->findByHandle($handle);
        if ($tenant === null || ! $tenant->isActive() || ! $this->entitlements->entitled($tenant->tenantId(), 'shop')) {
            abort(404);
        }

        return $this->context->run($tenant, fn () => $fn($tenant));
    }

    /**
     * Courier options for the cart: live Bob Go rates for an address, or the nearest Pargo pickup points.
     * Prices shown here are checked again when the order is placed.
     */
    public function shipping(Request $request, string $handle): JsonResponse
    {
        return $this->within($handle, function () use ($request): JsonResponse {
            $data = $request->validate([
                'kind' => ['required', 'in:rates,points'], 'lines' => ['required', 'array', 'min:1', 'max:30'], 'lines.*.variant' => ['required', 'string'], 'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:'.OrderPlacer::MAX_QUANTITY],
                'to.street' => ['required_if:kind,rates', 'nullable', 'string', 'max:200'], 'to.suburb' => ['nullable', 'string', 'max:120'],
                'to.city' => ['required_if:kind,rates', 'nullable', 'string', 'max:120'], 'to.postal_code' => ['required_if:kind,rates', 'nullable', 'string', 'max:10'],
                'near' => ['required_if:kind,points', 'nullable', 'string', 'max:200'],
            ]);
            $branch = app(BranchStock::class)->fulfilling('delivery', null);
            [$value, $parcel] = $this->parcel($data['lines'], $branch);
            try {
                return new JsonResponse($data['kind'] === 'rates'
                    ? ['rates' => app(Couriers::class)->rates($branch, ['street' => (string) $data['to']['street'], 'suburb' => $data['to']['suburb'] ?? null, 'city' => (string) $data['to']['city'], 'postal_code' => (string) $data['to']['postal_code']], $value, $parcel['weight_kg'], $parcel['size_cm'])]
                    : ['points' => app(Couriers::class)->pickupPoints($branch, (string) $data['near']), 'rate_cents' => app(Couriers::class)->options($branch)['pickup_rate_cents']]);
            } catch (ShippingProblem $e) {
                return new JsonResponse(['message' => $e->getMessage()], 422);
            }
        });
    }

    /**
     * The parcel's value, and the parcel itself (weights, sizes and the business's boxes — Sprint 12.6).
     *
     * @param  array<int, array{variant: string, quantity: int|string}>  $lines
     * @return array{0: int, 1: array{weight_kg: float, size_cm: array{length: float, width: float, height: float}|null, box: string|null, fits: bool}}
     */
    private function parcel(array $lines, string $branch): array
    {
        $variants = Variant::query()->whereIn('id', array_column($lines, 'variant'))->get()->keyBy('id');
        $value = 0;
        $quantities = [];
        foreach ($lines as $line) {
            if (($v = $variants[$line['variant']] ?? null) !== null) {
                $value += app(BranchStock::class)->priceAt($v, $branch) * (int) $line['quantity'];
                $quantities[$v->id] = ($quantities[$v->id] ?? 0) + (int) $line['quantity'];
            }
        }

        return [$value, app(ShopParcels::class)->plan($quantities)];
    }
}
