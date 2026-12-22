<?php

declare(strict_types=1);

namespace Wurk\Shop\Support;

use Illuminate\Support\Facades\DB;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Crm\Contracts\PurchaseMade;
use Wurk\Payments\Contracts\BusinessPayments;
use Wurk\Payments\Contracts\CouponCustomer;
use Wurk\Payments\Contracts\Coupons;
use Wurk\Payments\Contracts\RefundWindow;
use Wurk\Payments\Contracts\StoreCredit;
use Wurk\Platform\Contracts\LoyaltyCards;
use Wurk\Shipping\Contracts\Couriers;
use Wurk\Shipping\Contracts\ShippingProblem;
use Wurk\Shop\Models\Order;
use Wurk\Shop\Models\OrderItem;
use Wurk\Shop\Models\Product;
use Wurk\Shop\Models\ShopSettings;
use Wurk\Shop\Models\Variant;
use Wurk\Tenancy\Contracts\BranchDirectory;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Places orders without overselling: in one transaction the shop's settings row (order numbers) and each
 * variant are locked, availability checked, stock taken off and the order saved — or nothing at all.
 * Prices always come from the server; names and prices are copied into the order.
 */
final readonly class OrderPlacer
{
    public const MAX_QUANTITY = 50;

    /** Card payments: the stock is held while the customer pays. */
    public const CARD_HOLD_MINUTES = 15;

    public function __construct(private TenantContext $context, private AuditLog $audit) {}

    /**
     * @param  list<array{variant: string, quantity: int}>  $lines
     * @param  array{name: string, phone: string, email?: string|null, address?: string|null, notes?: string|null}  $customer
     * @param  array{provider: string, service?: string|null, pickup_point?: string|null, pickup_point_name?: string|null, to?: array{street: string, suburb?: string|null, city: string, postal_code: string}}|null  $shipping  courier delivery (Bob Go) or a Pargo pickup point
     * @param  array{pass: string, cents: int}|null  $wallet  part paid from the customer's wallet (Sprint 13.6c)
     */
    public function place(array $lines, array $customer, string $fulfilment, string $method, ?string $branch = null, ?array $shipping = null, ?array $wallet = null, ?string $coupon = null): Order
    {
        $branch = app(BranchStock::class)->fulfilling($fulfilment, $branch); // the branch that fulfils this order
        $courier = $fulfilment === 'delivery' && $shipping !== null ? $this->courierFee($lines, $branch, $shipping) : null; // asked before any locks are taken
        $settings = ShopSettings::query()->find($this->context->id());
        $card = $method === 'card' && app(BusinessPayments::class)->available($branch) !== []; // at the fulfilling branch
        $eft = $method === 'offline' && app(BusinessPayments::class)->eftInstructions($branch) !== null; // EFT / bank transfer, from Settings → How customers pay
        if (! $card && ! $eft) {
            throw new CheckoutProblem('Ordering online isn’t available yet. Please contact us to order.');
        }
        $settings ??= new ShopSettings(['collection_enabled' => true, 'delivery_enabled' => false]); // a card-only shop with nothing saved yet
        if (($fulfilment === 'collection' && ! $settings->collection_enabled) || ($fulfilment === 'delivery' && ! $settings->delivery_enabled && $shipping === null) || ! in_array($fulfilment, ['collection', 'delivery'], true)) {
            throw new CheckoutProblem('Please choose collection or delivery.');
        }
        if ($fulfilment === 'delivery' && $shipping === null && trim((string) ($customer['address'] ?? '')) === '') {
            throw new CheckoutProblem('Please add the delivery address.');
        }
        $wanted = [];
        foreach ($lines as $line) {
            $wanted[$line['variant']] = min(self::MAX_QUANTITY, ($wanted[$line['variant']] ?? 0) + max(1, (int) $line['quantity']));
        }
        if ($wanted === []) {
            throw new CheckoutProblem('Your cart is empty.');
        }

        $order = DB::connection($this->context->connectionName())->transaction(function () use ($wanted, $customer, $fulfilment, $method, $branch, $courier, $shipping, $coupon): Order {
            $stock = app(BranchStock::class);
            $settings = ShopSettings::query()->lockForUpdate()->find($this->context->id())
                ?? ShopSettings::query()->create(['tenant_id' => $this->context->id()])->refresh(); // shops that never saved settings: re-read for the defaults (order numbers start at 1001)
            $items = [];
            $subtotal = 0;
            $locked = Variant::query()->whereIn('id', array_keys($wanted))->orderBy('id')->lockForUpdate()->get();
            // 123.3: "buy more, pay less" counts every choice of the same product.
            $perProduct = [];
            foreach ($locked as $v) {
                $perProduct[$v->product_id] = ($perProduct[$v->product_id] ?? 0) + $wanted[$v->id];
            }
            foreach ($locked as $variant) {
                $product = Product::query()->whereKey($variant->product_id)->first();
                $name = $product === null ? 'This item' : $product->name;
                if ($product === null || $product->status !== 'published') {
                    throw new CheckoutProblem("{$name} isn’t available any more. Please remove it from your cart.");
                }
                $quantity = $wanted[$variant->id];
                $tracked = $variant->stock !== null;
                $short = $stock->take($variant, $branch, $quantity); // locked; at the fulfilling branch
                if ($short !== null) {
                    $what = $variant->label ? "{$name} ({$variant->label})" : $name;
                    $where = count(app(BranchDirectory::class)->open()) > 1 ? ' at this branch' : '';
                    throw new CheckoutProblem($short === 0 ? "{$what} has just sold out{$where}." : "Only {$short} of {$what} left{$where} — please change the quantity.");
                }
                $unit = PriceBreaks::unit($stock->priceAt($variant, $branch), $product->price_breaks, $perProduct[$variant->product_id] ?? 0); // the price at this branch, less any "buy more" break
                $items[] = ['variant_id' => $variant->id, 'product_name' => $product->name, 'variant_label' => $variant->label, 'unit_cents' => $unit,
                    'quantity' => $quantity, 'stock_tracked' => $tracked, 'line_cents' => $unit * $quantity];
                $subtotal += $unit * $quantity;
            }
            if (count($items) !== count($wanted)) {
                throw new CheckoutProblem('Something in your cart isn’t available any more. Please check your cart.');
            }
            $delivery = $fulfilment === 'delivery' ? ($courier ?? $settings->delivery_fee_cents) : 0;
            // A coupon (15.3b) comes off the goods, never delivery; a bad code stops checkout with a plain message.
            $customerKey = CouponCustomer::key($customer['phone'] ?? null);
            $quote = $coupon === null || trim($coupon) === '' ? null : app(Coupons::class)->quote($coupon, $subtotal, 'shop', $customerKey);
            if ($quote !== null && ! $quote['ok']) {
                throw new CheckoutProblem((string) $quote['message']);
            }
            $discount = $quote['discount_cents'] ?? 0;
            // A full loyalty card (26.5) is used instead when it's worth more: never added to a coupon.
            $reward = app(LoyaltyCards::class)->offer($customer['phone'] ?? null, $subtotal, 'shop');
            if ($reward !== null && $reward['discount_cents'] > $discount) {
                [$quote, $discount, $coupon] = [null, $reward['discount_cents'], null];
            } else {
                $reward = null;
            }
            $order = Order::query()->create([
                'number' => $settings->next_order_number, 'branch_id' => $branch, 'status' => 'awaiting_payment', 'payment_method' => $method, 'fulfilment' => $fulfilment,
                'customer_name' => $customer['name'], 'customer_phone' => $customer['phone'], 'customer_email' => $customer['email'] ?? null,
                'delivery_address' => $fulfilment !== 'delivery' ? null : match ($shipping['provider'] ?? null) {
                    'bobgo' => implode(', ', array_filter([$shipping['to']['street'] ?? null, $shipping['to']['suburb'] ?? null, $shipping['to']['city'] ?? null, $shipping['to']['postal_code'] ?? null])),
                    'pargo' => 'Pargo pickup point: '.($shipping['pickup_point_name'] ?? $shipping['pickup_point'] ?? ''),
                    default => $customer['address'] ?? null,
                }, 'notes' => $customer['notes'] ?? null,
                'shipping_provider' => $fulfilment === 'delivery' ? ($shipping['provider'] ?? null) : null, 'shipping_service' => $shipping['service'] ?? null,
                'pickup_point' => $shipping['pickup_point'] ?? null, 'pickup_point_name' => $shipping['pickup_point_name'] ?? null,
                'shipping_to' => ($shipping['provider'] ?? null) === 'bobgo' ? ($shipping['to'] ?? null) : null,
                'subtotal_cents' => $subtotal, 'delivery_cents' => $delivery, 'total_cents' => $subtotal + $delivery - $discount,
                'discount_cents' => $discount, 'coupon_code' => $quote === null ? null : strtoupper(trim((string) $coupon)),
                'hold_expires_at' => $method === 'card' ? now()->addMinutes(self::CARD_HOLD_MINUTES) : now()->addHours($settings->offline_hold_hours),
            ]);
            if ($quote !== null) {
                app(Coupons::class)->redeem((string) $quote['coupon_id'], 'order', $order->id, $discount, $customerKey);
            }
            if ($reward !== null && ! app(LoyaltyCards::class)->redeem($reward['reward_id'], 'order', $order->id, $discount)) {
                throw new CheckoutProblem('Your loyalty reward has just been used. Please check out again.');
            }
            foreach ($items as $item) {
                OrderItem::query()->create(['order_id' => $order->id, ...$item]);
            }
            $settings->update(['next_order_number' => $settings->next_order_number + 1]);

            return $order;
        });
        DB::table('shop_holds')->insert(['order_id' => $order->id, 'tenant_id' => $this->context->id(), 'expires_at' => $order->hold_expires_at]);
        $this->audit->record('shop.order_placed', 'order', $order->id, ['number' => $order->number, 'total_cents' => $order->total_cents]);
        app(OrderManager::class)->log($order, 'placed', 'Customer');
        if ($wallet !== null && $wallet['cents'] > 0) {
            $this->payFromWallet($order, $wallet['pass'], $wallet['cents']);
        }

        return $order;
    }

    /** Cancelled or expired: the stock goes back. */
    public function release(Order $order, string $status, ?string $by): void
    {
        if (! in_array($order->status, Order::HOLDING, true) && $status === 'expired') {
            return;
        }
        DB::connection($this->context->connectionName())->transaction(function () use ($order, $status): void {
            foreach (OrderItem::query()->where('order_id', $order->id)->where('stock_tracked', true)->get() as $item) {
                $variant = Variant::query()->whereKey($item->variant_id)->lockForUpdate()->first();
                if ($variant !== null) {
                    app(BranchStock::class)->give($variant, (string) $order->branch_id, $item->quantity); // back to the branch it came from
                }
            }
            $order->update(['status' => $status, 'hold_expires_at' => null]);
        });
        DB::table('shop_holds')->where('order_id', $order->id)->delete();
        app(Coupons::class)->release('order', $order->id); // the order didn't stand: the coupon use is given back
        app(LoyaltyCards::class)->release('order', $order->id); // and so is a loyalty reward
        if ($order->paid_at === null) {
            app(OrderManager::class)->toWallet($order, (int) $order->wallet_cents); // never paid: the wallet part goes straight back (0 if none)
        }
        $this->audit->record('shop.order_'.$status, 'order', $order->id, ['by' => $by]);
        if ($status === 'expired') {
            app(OrderManager::class)->log($order, 'expired', null, null, 'Payment didn’t arrive in time; stock returned');
        }
    }

    /**
     * The courier's fee, checked with the courier now (never the price the browser showed).
     *
     * @param  list<array{variant: string, quantity: int}>  $lines
     * @param  array<string, mixed>  $shipping
     */
    private function courierFee(array $lines, string $branch, array $shipping): int
    {
        $couriers = app(Couriers::class);
        if (($shipping['provider'] ?? null) === 'pargo') {
            $rate = $couriers->options($branch)['pickup_rate_cents'];
            if ($rate === null || empty($shipping['pickup_point'])) {
                throw new CheckoutProblem('Choose a pickup point.');
            }

            return $rate;
        }
        if (($shipping['provider'] ?? null) !== 'bobgo' || empty($shipping['service']) || ! is_array($shipping['to'] ?? null)) {
            throw new CheckoutProblem('Choose how you’d like it delivered.');
        }
        $variants = Variant::query()->whereIn('id', array_column($lines, 'variant'))->get()->keyBy('id');
        $value = 0;
        $quantities = [];
        foreach ($lines as $line) {
            if (($v = $variants[$line['variant']] ?? null) !== null) {
                $value += app(BranchStock::class)->priceAt($v, $branch) * $line['quantity'];
                $quantities[$v->id] = ($quantities[$v->id] ?? 0) + (int) $line['quantity'];
            }
        }
        try {
            $to = (array) $shipping['to'];
            $rates = $couriers->rates($branch, ['street' => (string) ($to['street'] ?? ''), 'suburb' => isset($to['suburb']) ? (string) $to['suburb'] : null, 'city' => (string) ($to['city'] ?? ''), 'postal_code' => (string) ($to['postal_code'] ?? '')], $value, ($parcel = app(ShopParcels::class)->plan($quantities))['weight_kg'], $parcel['size_cm']);
        } catch (ShippingProblem $e) {
            throw new CheckoutProblem($e->getMessage());
        }
        $chosen = collect($rates)->firstWhere('service', $shipping['service']);

        return $chosen === null ? throw new CheckoutProblem('That delivery option is no longer available — please choose again.') : $chosen['cents'];
    }

    /**
     * Pay part (or all) of a just-placed order from the customer's wallet (Sprint 13.6c). The pass proves who they
     * are (the checkout has no session). If spending fails, the order is released (stock back) with a plain message.
     * If the wallet covers everything, the order is paid now.
     */
    private function payFromWallet(Order $order, string $pass, int $cents): void
    {
        $credit = app(StoreCredit::class);
        $contact = $credit->contactFromPass($pass);
        try {
            if ($contact === null) {
                throw new \DomainException('Your wallet couldn’t be used — sign in to your account again and retry.');
            }
            $credit->spend($contact, $cents, 'order', $order->id, $order->total_cents, $order->branch_id);
        } catch (\DomainException $e) {
            $this->release($order, 'cancelled', null);

            throw new CheckoutProblem($e->getMessage());
        }
        $order->update(['wallet_cents' => $cents]);
        app(OrderManager::class)->log($order, 'wallet', 'Customer', $cents, 'Paid from their wallet');
        if ($order->dueCents() === 0) { // nothing left to pay
            $order->update(['status' => 'paid', 'hold_expires_at' => null, 'paid_at' => now()]);
            DB::table('shop_holds')->where('order_id', $order->id)->delete();
            event(new PurchaseMade('order', $order->id, $order->total_cents, $order->subtotal_cents - (int) $order->discount_cents, $order->branch_id, app(RefundWindow::class)->finalAt(now())));
            event(new OrderStatusChanged($this->context->id(), $order->id, 'paid'));
            $this->audit->record('shop.order_paid', 'order', $order->id, ['cents' => 0, 'wallet_cents' => $cents]);
        }
    }
}
