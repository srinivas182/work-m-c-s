<?php

declare(strict_types=1);

namespace Wurk\Shop\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Shop\Models\Cart;
use Wurk\Shop\Models\Product;
use Wurk\Shop\Models\ShopSettings;
use Wurk\Shop\Models\Variant;
use Wurk\Shop\Support\LeftCarts;
use Wurk\Shop\Support\ShopNumbers;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Sprint 124.3/124.4: Shop → Left carts (who left what, the reminders sent, who came back, one tap to WhatsApp them)
 * and Shop → Shop numbers (the funnel against last month, where buyers come from, and what to fix).
 */
final class ShopNumbersController
{
    public function carts(LeftCarts $left): Response
    {
        $carts = Cart::query()->where('created_at', '>=', now()->subDays(30))->orderByDesc('updated_at')->limit(200)->get();
        $variants = Variant::withTrashed()->whereIn('id', $carts->flatMap(fn (Cart $c) => array_column($c->lines, 'variant'))->unique())->get()->keyBy('id');
        $products = Product::withTrashed()->whereIn('id', $variants->pluck('product_id')->unique())->pluck('name', 'id');

        return Inertia::render('Shop::LeftCarts', [
            'carts' => $carts->map(fn (Cart $c) => [
                'id' => $c->id, 'name' => $c->name, 'phone' => $c->remind ? $c->phone : null, 'email' => $c->email !== null,
                'items' => array_values(array_map(function (array $l) use ($variants, $products): string {
                    $v = $variants[$l['variant']] ?? null;

                    return $l['quantity'].' × '.($v === null ? 'an item' : (($products[$v->product_id] ?? 'an item').($v->label ? " ({$v->label})" : '')));
                }, $c->lines)),
                'value_cents' => $c->subtotal_cents, 'at' => $c->updated_at->toIso8601String(), 'remind' => $c->remind && $c->stopped_at === null,
                'reminders_sent' => $c->reminders_sent, 'ordered' => $c->order_id !== null, 'recovered' => $c->recovered, 'source' => $c->source,
            ])->all(),
            'summary' => [
                'left' => $carts->whereNull('order_id')->count(), 'left_cents' => (int) $carts->whereNull('order_id')->sum('subtotal_cents'),
                'recovered' => $carts->where('recovered', true)->count(), 'recovered_cents' => (int) $carts->where('recovered', true)->sum('subtotal_cents'),
            ],
            'reminders' => ['on' => $left->remindersOn(), 'coupon_percent' => ShopSettings::query()->find(app(TenantContext::class)->id())?->cart_coupon_percent,
                'default_percent' => LeftCarts::platformCouponPercent()],
        ]);
    }

    /** 124.2: reminders on or off, and the last reminder's coupon (empty = WURK's default, 0 = none). */
    public function saveReminders(Request $request, TenantContext $context): RedirectResponse
    {
        $data = $request->validate(['on' => ['required', 'boolean'], 'coupon_percent' => ['nullable', 'integer', 'min:0', 'max:50']]);
        ShopSettings::query()->updateOrCreate(['tenant_id' => $context->id()], ['cart_reminders' => (bool) $data['on'], 'cart_coupon_percent' => $data['coupon_percent'] ?? null]);
        if (! $data['on']) {
            DB::table('shop_cart_reminders')->where('tenant_id', $context->id())->delete();
        }

        return back()->with('status', $data['on'] ? 'Cart reminders are on.' : 'Cart reminders are off. No more reminders will go out.');
    }

    public function numbers(ShopNumbers $numbers): Response
    {
        $report = $numbers->report(30);
        $names = Product::withTrashed()->whereIn('id', array_column($report['products'], 'product_id'))->pluck('name', 'id');
        $report['products'] = array_values(array_map(fn (array $p) => [...$p, 'name' => (string) ($names[$p['product_id']] ?? 'A product')], $report['products']));
        usort($report['products'], fn (array $a, array $b) => $b['views'] <=> $a['views']);

        return Inertia::render('Shop::ShopNumbers', ['report' => $report, 'tips' => self::tips($report)]);
    }

    /**
     * What to fix, from the numbers: viewed but rarely added (price or photo), added but rarely bought, a drop before
     * ordering (often the delivery fee), and sold-out products still looked at.
     *
     * @param  array<string, mixed>  $report
     * @return list<array{kind: string, text: string}>
     */
    public static function tips(array $report): array
    {
        $tips = [];
        foreach ($report['products'] as $p) {
            if ($p['views'] >= 20 && $p['adds'] / max(1, $p['views']) < 0.03) {
                $tips[] = ['kind' => 'photo', 'text' => "Lots of people look at {$p['name']} but few add it to their cart — try a clearer photo, a short description, or a better price."];
            } elseif ($p['adds'] >= 5 && $p['orders'] / max(1, $p['adds']) < 0.2) {
                $tips[] = ['kind' => 'checkout', 'text' => "{$p['name']} gets added to carts but rarely bought — check its delivery cost, or offer \"buy more, pay less\"."];
            }
        }
        $n = $report['now'];
        if ($n['checkouts'] >= 5 && $n['orders'] / max(1, $n['checkouts']) < 0.5) {
            $tips[] = ['kind' => 'delivery', 'text' => 'Half the people who start checking out don’t finish. Delivery costs are the usual reason: try free delivery over an amount (Shop settings), and keep cart reminders on.'];
        }

        return array_slice($tips, 0, 5);
    }
}
