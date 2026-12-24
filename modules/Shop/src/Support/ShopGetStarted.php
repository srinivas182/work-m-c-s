<?php

declare(strict_types=1);

namespace Wurk\Shop\Support;

use Illuminate\Support\Facades\Gate;
use Wurk\Platform\Contracts\GetStarted;
use Wurk\Shop\Models\Order;
use Wurk\Shop\Models\Product;
use Wurk\Shop\Models\ShopSettings;

/** 128.3: "Get started with your shop" on Orders and Stock, until the first order (Products has its own "Start selling online"). */
final class ShopGetStarted
{
    public static function register(GetStarted $g): void
    {
        $g->register('shop', __('Get started with your shop'), ['tenant.shop.orders', 'tenant.shop.stock'], [
            ['title' => __('Add your first product'), 'url' => fn () => route('tenant.shop.products'), 'done' => fn (): bool => Product::query()->exists()],
            ['title' => __('Give a product a photo'), 'url' => fn () => route('tenant.shop.products'),
                'done' => fn (): bool => Product::query()->whereNotNull('photos')->where('photos', '!=', '[]')->exists()],
            ['title' => __('Put a product in the shop'), 'url' => fn () => route('tenant.shop.products'), 'done' => fn (): bool => Product::query()->where('status', 'published')->exists()],
            ['title' => __('Check how customers get their order'), 'url' => fn () => route('tenant.shop.settings'),
                'done' => fn (): bool => ShopSettings::query()->exists()], // saved once
            ['title' => __('Take your first order'), 'url' => null, 'done' => fn (): bool => Order::query()->exists()],
        ], fn (): bool => Gate::allows('shop.manage') && Gate::allows('use-module', 'shop'));
    }
}
