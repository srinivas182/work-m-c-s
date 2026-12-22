<?php

declare(strict_types=1);

namespace Wurk\Shop\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Shop\Models\Cart;
use Wurk\Shop\Support\LeftCarts;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/** 124.2: send the cart reminders that are due (from the central list, so no shard is visited for nothing). */
final class CartRemindersCommand extends Command
{
    protected $signature = 'shop:cart-reminders';

    protected $description = 'Remind shoppers who agreed about the cart they left (after 1 hour, 1 day and 2 days)';

    public function handle(TenantDirectory $tenants, TenantContext $context): int
    {
        $sent = 0;
        foreach (DB::table('shop_cart_reminders')->where('due_at', '<=', now())->orderBy('due_at')->limit(500)->get()->groupBy('tenant_id') as $tenantId => $due) {
            $tenant = $tenants->find((string) $tenantId);
            if ($tenant === null || ! $tenant->isActive() || ! app(Entitlements::class)->entitled((string) $tenantId, 'shop')) {
                DB::table('shop_cart_reminders')->where('tenant_id', (string) $tenantId)->whereIn('cart_id', $due->pluck('cart_id'))->delete();

                continue;
            }
            $sent += (int) $context->run($tenant, function () use ($due): int {
                $n = 0;
                foreach (Cart::query()->whereIn('id', $due->pluck('cart_id'))->get() as $cart) {
                    try {
                        $before = $cart->reminders_sent;
                        app(LeftCarts::class)->remind($cart);
                        $n += $cart->refresh()->reminders_sent > $before ? 1 : 0;
                    } catch (\Throwable $e) {
                        report($e);
                        $this->components->warn("Cart {$cart->id}: {$e->getMessage()}");
                    }
                }
                // Carts gone (deleted with the business's data): off the list.
                DB::table('shop_cart_reminders')->whereIn('cart_id', $due->pluck('cart_id'))->where('tenant_id', app(TenantContext::class)->id())
                    ->where('due_at', '<=', now())->delete();

                return $n;
            });
        }
        $this->components->info("{$sent} cart reminder(s) sent.");

        return self::SUCCESS;
    }
}
