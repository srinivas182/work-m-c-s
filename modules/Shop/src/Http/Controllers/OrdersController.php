<?php

declare(strict_types=1);

namespace Wurk\Shop\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Payments\Contracts\InPersonPayments;
use Wurk\Payments\Contracts\Refunds;
use Wurk\Shop\Models\Order;
use Wurk\Shop\Models\OrderItem;
use Wurk\Shop\Support\CheckoutProblem;
use Wurk\Shop\Support\OrderManager;
use Wurk\Shop\Support\ShopParcels;
use Wurk\Tenancy\Contracts\BranchDirectory;
use Wurk\Tenancy\Contracts\TenantContext;

/** Owners: Shop → Orders — the list, one order with its timeline, and what can be done with it now. */
final class OrdersController
{
    /** The list's filters: label => statuses. */
    private const FILTERS = [
        'todo' => ['paid', 'packed'],
        'awaiting' => ['awaiting_payment'],
        'sent' => ['ready', 'out_for_delivery'],
        'done' => ['done'],
        'cancelled' => ['cancelled', 'expired'],
    ];

    public function __construct(private TenantContext $context, private OrderManager $orders) {}

    public function index(Request $request): Response
    {
        $filter = (string) $request->query('show', 'board'); // 117.4: the board first
        $query = Order::query()->orderByDesc('created_at');
        if (isset(self::FILTERS[$filter])) {
            $query->whereIn('status', self::FILTERS[$filter]);
        }
        $tz = $this->context->current()->timezone();
        $names = $this->branchNames();

        if ($filter === 'board') {
            // Sprint 117.4: every open order in its column, with the next step as one button (the customer is told).
            $query = Order::query()->where(fn ($q) => $q->whereIn('status', ['awaiting_payment', 'paid', 'packed', 'ready', 'out_for_delivery'])
                ->orWhere(fn ($d) => $d->where('status', 'done')->where('updated_at', '>=', now()->subDays(2))))->orderBy('created_at');
        }

        return Inertia::render('Shop::Orders', [
            'show' => $filter === 'board' ? 'board' : (isset(self::FILTERS[$filter]) ? $filter : 'all'),
            'counts' => collect(self::FILTERS)->map(fn (array $s) => Order::query()->whereIn('status', $s)->count())->all(),
            'orders' => $query->limit(100)->get()->map(fn (Order $o) => [
                'id' => $o->id, 'number' => $o->number, 'customer' => $o->customer_name, 'total_cents' => $o->total_cents, 'status' => $o->status,
                'payment' => $o->payment_method, 'fulfilment' => $o->fulfilment, 'placed' => $o->created_at->setTimezone($tz)->format('j M, H:i'),
                'branch' => $names[(string) $o->branch_id] ?? null,
                'next' => array_map(fn (string $to) => ['to' => $to, 'label' => self::stepLabel($to, $o->fulfilment)], self::next($o)),
            ])->all(),
            'days' => $this->days($tz), // 126.3
        ]);
    }

    /**
     * 126.3: paid orders and their value for each of the last 14 days (oldest first), in the business's time zone.
     *
     * @return list<array{label: string, orders: int, cents: int}>
     */
    private function days(string $tz): array
    {
        $from = CarbonImmutable::now($tz)->startOfDay()->subDays(13);
        $days = [];
        for ($d = $from; $d <= CarbonImmutable::now($tz); $d = $d->addDay()) {
            $days[$d->format('Y-m-d')] = ['label' => $d->format('j M'), 'orders' => 0, 'cents' => 0];
        }
        $paid = ['paid', 'packed', 'ready', 'out_for_delivery', 'done'];
        foreach (Order::query()->whereIn('status', $paid)->where('created_at', '>=', $from->utc())->get(['created_at', 'total_cents']) as $o) {
            $key = $o->created_at->setTimezone($tz)->format('Y-m-d');
            if (isset($days[$key])) {
                $days[$key]['orders']++;
                $days[$key]['cents'] += (int) $o->total_cents;
            }
        }

        return array_values($days);
    }

    public function show(string $order): Response
    {
        $o = Order::query()->whereKey($order)->firstOrFail();
        $tz = $this->context->current()->timezone();
        $next = self::next($o);

        return Inertia::render('Shop::Order', ['order' => [
            'id' => $o->id, 'number' => $o->number, 'status' => $o->status, 'payment' => $o->payment_method, 'fulfilment' => $o->fulfilment,
            'branch' => $this->branchNames()[(string) $o->branch_id] ?? null,
            'shipping' => $o->shipping_provider === null ? null : [
                'provider' => $o->shipping_provider, 'service' => $o->shipping_service, 'pickup_point' => $o->pickup_point_name,
                'tracking_reference' => $o->tracking_reference, 'tracking_url' => $o->tracking_url, 'label_url' => $o->label_url,
                // Courier orders: the box to pack it in, or a warning when none of the business's boxes fits.
                'parcel' => $o->shipping_provider === 'bobgo' ? app(ShopParcels::class)->plan(OrderItem::query()->where('order_id', $o->id)->get()->groupBy('variant_id')->map(fn ($r) => (int) $r->sum('quantity'))->all()) : null,
                'can_ship' => $o->tracking_reference === null && in_array($o->status, ['paid', 'packed'], true),
            ],
            'customer' => ['name' => $o->customer_name, 'phone' => $o->customer_phone, 'email' => $o->customer_email],
            'address' => $o->delivery_address, 'notes' => $o->notes,
            'subtotal_cents' => $o->subtotal_cents, 'delivery_cents' => $o->delivery_cents, 'total_cents' => $o->total_cents, 'refunded_cents' => $o->refunded_cents,
            'items' => OrderItem::query()->where('order_id', $o->id)->get()->map(fn (OrderItem $i) => [
                'name' => $i->product_name, 'label' => $i->variant_label, 'quantity' => $i->quantity, 'line_cents' => $i->line_cents,
            ])->all(),
            'timeline' => DB::connection($this->context->connectionName())->table('shop_order_events')->where('order_id', $o->id)->orderBy('id')->get()
                ->map(fn ($e) => ['event' => $e->event, 'by' => $e->by, 'note' => $e->note, 'amount_cents' => $e->amount_cents,
                    'at' => CarbonImmutable::parse((string) $e->created_at)->setTimezone($tz)->format('j M, H:i')])->all(),
            'next' => $next,
            'can_cancel' => in_array($o->status, OrderManager::CANCELLABLE, true),
            'can_refund' => ! in_array($o->status, ['awaiting_payment', 'expired'], true) && $o->refunded_cents < $o->total_cents
                && ! ($o->status === 'cancelled' && $o->payment_method === 'offline' && $o->paid_at === null),
        ]]);
    }

    /** @return list<string> the statuses an order can move to next */
    private static function next(Order $o): array
    {
        return match ($o->status) {
            'awaiting_payment' => $o->payment_method === 'offline' ? ['paid'] : [],
            'paid' => ['packed', $o->fulfilment === 'delivery' ? 'out_for_delivery' : 'ready'],
            'packed' => [$o->fulfilment === 'delivery' ? 'out_for_delivery' : 'ready'],
            'ready', 'out_for_delivery' => ['done'],
            default => [],
        };
    }

    /** The board's button for a step, in the owner's words (117.4). */
    private static function stepLabel(string $to, string $fulfilment): string
    {
        return match ($to) {
            'paid' => __('Money arrived'),
            'packed' => __('Packed'),
            'ready' => __('Ready — tell the customer'),
            'out_for_delivery' => __('Sent — tell the customer'),
            default => $fulfilment === 'delivery' ? __('Delivered') : __('Collected'),
        };
    }

    public function advance(Request $request, string $order): RedirectResponse
    {
        $data = $request->validate(['to' => ['required', 'in:paid,packed,ready,out_for_delivery,done'], 'how' => ['nullable', 'in:eft,cash,card_machine,qr']]);
        $to = (string) $data['to'];
        $how = (string) ($data['how'] ?? 'eft');

        return $this->attempt(fn () => $this->orders->advance($this->find($order), $to, $this->who($request), $how, (string) $request->user()?->getAuthIdentifier()),
            ['paid' => $how === 'eft' ? 'Marked as paid.' : 'Marked as paid: '.strtolower(InPersonPayments::METHODS[$how]).'.', 'packed' => 'Marked as packed.', 'ready' => 'Marked ready — the customer has been told.', 'out_for_delivery' => 'Marked as on its way — the customer has been told.', 'done' => 'Marked as done.'][$to]);
    }

    /** Create the courier shipment (Bob Go or Pargo) for a paid order; it goes out for delivery. */
    public function ship(Request $request, string $order): RedirectResponse
    {
        return $this->attempt(fn () => $this->orders->ship($this->find($order), $this->who($request)), 'Shipment created — the order is on its way.');
    }

    public function cancel(Request $request, string $order): RedirectResponse
    {
        $reason = $request->validate(['reason' => ['nullable', 'string', 'max:300']])['reason'] ?? null;
        $o = $this->find($order);
        $refunded = false;
        $response = $this->attempt(function () use ($o, $request, $reason, &$refunded): void {
            $refunded = $this->orders->cancel($o, $this->who($request), $reason);
        }, '');

        return $response->with('status', $refunded ? 'Order cancelled — the stock is back and the card payment is being refunded.' : 'Order cancelled — the stock is back.');
    }

    public function refund(Request $request, string $order): RedirectResponse
    {
        $data = $request->validate(['amount_cents' => ['nullable', 'integer', 'min:1'], 'restock' => ['boolean'], 'note' => ['nullable', 'string', 'max:300'],
            'method' => ['nullable', 'string', 'in:'.implode(',', array_keys(Refunds::METHODS))], 'reason' => ['nullable', 'string', 'max:200']]);

        return $this->attempt(fn () => $this->orders->refund($this->find($order), $data['amount_cents'] ?? null, (bool) ($data['restock'] ?? false), $this->who($request), $data['note'] ?? null,
            $data['method'] ?? null, trim((string) ($data['reason'] ?? '')) ?: 'Refund', (string) $request->user()?->getAuthIdentifier()),
            'Refund recorded — the customer has been told.');
    }

    private function find(string $order): Order
    {
        return Order::query()->whereKey($order)->firstOrFail();
    }

    private function who(Request $request): string
    {
        $user = $request->user();
        $name = trim((string) data_get($user, 'first_name').' '.(string) data_get($user, 'last_name'));

        return $name !== '' ? $name : 'The business';
    }

    /** Run an action; the order manager's explanations become a form error. */
    private function attempt(callable $action, string $done): RedirectResponse
    {
        try {
            $action();
        } catch (CheckoutProblem $e) {
            throw ValidationException::withMessages(['order' => $e->getMessage()]);
        }

        return back()->with('status', $done);
    }

    /**
     * Branch names by id — only with several branches (one branch needs no label).
     *
     * @return array<string, string>
     */
    private function branchNames(): array
    {
        $open = app(BranchDirectory::class)->all();

        return count(array_filter($open, fn (array $b) => ! $b['closed'])) > 1 ? array_column($open, 'name', 'id') : [];
    }
}
