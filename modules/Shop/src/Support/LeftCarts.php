<?php

declare(strict_types=1);

namespace Wurk\Shop\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Wurk\Messaging\Contracts\Messenger;
use Wurk\Payments\Contracts\Coupons;
use Wurk\Security\Contracts\PlatformSettings;
use Wurk\Shop\Mail\CartReminderMail;
use Wurk\Shop\Models\Cart;
use Wurk\Shop\Models\Product;
use Wurk\Shop\Models\ShopSettings;
use Wurk\Shop\Models\Variant;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Sprint 124.1/124.2: carts saved when a shopper gives their details, and up to three reminders for those who agreed —
 * after an hour, after a day, and after two days with a one-off coupon (WURK's default 5%, the owner can change it or
 * switch it off). Reminders stop the moment they order or tap "stop".
 */
final readonly class LeftCarts
{
    /** Hours after the cart was saved that each reminder goes (1st, 2nd, 3rd). */
    public const DUE_HOURS = [1, 24, 48];

    public const DEFAULT_COUPON_PERCENT = 5;

    public const COUPON_DAYS = 3;

    public function __construct(private TenantContext $context) {}

    /** WURK's default coupon for the last reminder (HQ → Invoice settings), used where the owner hasn't chosen. */
    public static function platformCouponPercent(): int
    {
        return max(0, min(50, (int) (app(PlatformSettings::class)->get('shop_cart_coupon_percent') ?? self::DEFAULT_COUPON_PERCENT)));
    }

    /** This shop's coupon for the last reminder (0 = no coupon). */
    public function couponPercent(): int
    {
        $own = ShopSettings::query()->find($this->context->id())?->cart_coupon_percent;

        return $own === null ? self::platformCouponPercent() : max(0, min(50, (int) $own));
    }

    public function remindersOn(): bool
    {
        return ShopSettings::query()->find($this->context->id())->cart_reminders ?? true;
    }

    /**
     * Save (or update) the cart from checkout. Returns its token, which the shopper's browser keeps.
     *
     * @param  list<array{variant: string, quantity: int}>  $lines
     */
    public function save(?string $token, array $lines, ?string $name, ?string $email, ?string $phone, bool $remind, ?string $source): string
    {
        $cart = $token === null ? null : Cart::query()->where('token', $token)->whereNull('order_id')->first();
        $new = $cart === null;
        $cart ??= new Cart(['token' => Str::random(40), 'source' => ShopNumbers::source($source)]);
        $cart->fill(['lines' => $lines, 'name' => $name, 'email' => $email !== null ? mb_strtolower($email) : null, 'phone' => $phone, 'remind' => $remind,
            'subtotal_cents' => $this->subtotal($lines)])->save();
        $cart->refresh(); // the table's defaults (no reminders sent yet)
        if ($new) {
            app(ShopNumbers::class)->bump('checkouts');
        }
        $this->schedule($cart);

        return $cart->token;
    }

    /** @return list<array{variant: string, quantity: int}>|null the cart to put back in the browser (any device) */
    public function resume(string $token): ?array
    {
        $cart = Cart::query()->where('token', $token)->whereNull('order_id')->first();

        return $cart?->lines;
    }

    public function stop(string $token): bool
    {
        $cart = Cart::query()->where('token', $token)->first();
        if ($cart === null) {
            return false;
        }
        $cart->update(['stopped_at' => $cart->stopped_at ?? now(), 'remind' => false]);
        DB::table('shop_cart_reminders')->where('cart_id', $cart->id)->delete();

        return true;
    }

    /** The order was placed: reminders stop, and it counts as brought back when a reminder had gone. */
    public function ordered(?string $token, string $orderId): ?Cart
    {
        $cart = $token === null ? null : Cart::query()->where('token', $token)->whereNull('order_id')->first();
        if ($cart === null) {
            return null;
        }
        $cart->update(['order_id' => $orderId, 'recovered' => $cart->reminders_sent > 0]);
        DB::table('shop_cart_reminders')->where('cart_id', $cart->id)->delete();

        return $cart;
    }

    /** Send the reminder that's due for this cart (called by shop:cart-reminders inside the business). */
    public function remind(Cart $cart): void
    {
        DB::table('shop_cart_reminders')->where('cart_id', $cart->id)->delete();
        if ($cart->order_id !== null || $cart->stopped_at !== null || ! $cart->remind || ! $this->remindersOn() || $cart->reminders_sent >= count(self::DUE_HOURS)
            || ($cart->email === null && $cart->phone === null) || $this->subtotal($cart->lines) === 0) {
            return;
        }
        $step = $cart->reminders_sent + 1;
        $percent = $step === count(self::DUE_HOURS) ? $this->couponPercent() : 0;
        $code = $percent > 0 ? (app(Coupons::class)->issue('shop', $percent, self::COUPON_DAYS, 'BACK') ?? null) : null;
        $tenant = $this->context->current();
        $site = (parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https').'://'.$tenant->handle().'.'.config('wurk.domains.root');
        $link = $site.'/cart?resume='.$cart->token.($code !== null ? '&coupon='.$code : '');
        $stop = $site.'/cart/stop/'.$cart->token;
        $first = $this->firstItem($cart->lines);
        if ($cart->email !== null) {
            Mail::to($cart->email)->send(new CartReminderMail($tenant->displayName(), (string) ($cart->name ?? ''), $first, $step, $code, $percent, $link, $stop));
        } elseif ($cart->phone !== null && app(Messenger::class)->channelActive('sms')) {
            $offer = $code !== null ? " Use {$code} for {$percent}% off (".self::COUPON_DAYS.' days).' : '';
            app(Messenger::class)->sms($cart->phone, "{$tenant->displayName()}: you left {$first} in your cart.{$offer} Finish: {$link} Stop: {$stop}", 'cart_reminder');
        }
        $cart->update(['reminders_sent' => $step, 'last_reminded_at' => now(), 'coupon_code' => $code ?? $cart->coupon_code]);
        $this->schedule($cart);
    }

    /** The next reminder in the central list (or none). */
    private function schedule(Cart $cart): void
    {
        $next = self::DUE_HOURS[$cart->reminders_sent] ?? null;
        if (! $cart->remind || $cart->order_id !== null || $cart->stopped_at !== null || $next === null || ($cart->email === null && $cart->phone === null)) {
            DB::table('shop_cart_reminders')->where('cart_id', $cart->id)->delete();

            return;
        }
        // The first reminder waits an hour after the last change; later ones count from when the cart was saved.
        $due = $cart->reminders_sent === 0 ? now()->addHours($next) : $cart->created_at->copy()->addHours($next);
        DB::table('shop_cart_reminders')->updateOrInsert(['cart_id' => $cart->id], ['tenant_id' => $this->context->id(), 'due_at' => $due]);
    }

    /** @param list<array{variant: string, quantity: int}> $lines */
    private function subtotal(array $lines): int
    {
        $variants = Variant::query()->whereIn('id', array_column($lines, 'variant'))->get()->keyBy('id');
        $sum = 0;
        foreach ($lines as $l) {
            $v = $variants[$l['variant']] ?? null;
            $sum += $v === null ? 0 : $v->price_cents * max(1, (int) $l['quantity']);
        }

        return $sum;
    }

    /** @param list<array{variant: string, quantity: int}> $lines */
    private function firstItem(array $lines): string
    {
        $v = Variant::query()->find($lines[0]['variant'] ?? '');
        $p = $v === null ? null : Product::query()->find($v->product_id);
        $more = count($lines) > 1 ? ' and '.(count($lines) - 1).' more' : '';

        return $p === null ? 'some items' : $p->name.($v?->label ? " ({$v->label})" : '').$more;
    }
}
