<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Wurk\Shop\Http\Controllers\Admin\ShopsOverviewController;
use Wurk\Shop\Http\Controllers\OrdersController;
use Wurk\Shop\Http\Controllers\PhotosController;
use Wurk\Shop\Http\Controllers\ProductsController;
use Wurk\Shop\Http\Controllers\PublicCheckoutController;
use Wurk\Shop\Http\Controllers\ShopNumbersController;
use Wurk\Shop\Http\Controllers\ShopSettingsController;
use Wurk\Shop\Http\Controllers\StockController;

Route::tenant(function (): void {
    // Orders: owners and branch managers (who see only their branches' orders).
    Route::middleware(['entitled:shop', 'permission:shop.orders'])->prefix('shop')->name('tenant.shop.')->group(function (): void {
        Route::get('/orders', [OrdersController::class, 'index'])->name('orders');
        Route::get('/orders/{order}', [OrdersController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/advance', [OrdersController::class, 'advance'])->name('orders.advance');
        Route::post('/orders/{order}/ship', [OrdersController::class, 'ship'])->middleware('throttle:20,1,shop-ship')->name('orders.ship');
        Route::post('/orders/{order}/cancel', [OrdersController::class, 'cancel'])->name('orders.cancel');
        Route::post('/orders/{order}/refund', [OrdersController::class, 'refund'])->name('orders.refund');
    });
    Route::middleware(['entitled:shop', 'permission:shop.manage'])->prefix('shop')->name('tenant.shop.')->group(function (): void {
        Route::get('/products', [ProductsController::class, 'index'])->name('products');
        Route::post('/products/describe', [ProductsController::class, 'describe'])->middleware('throttle:20,1,shop-describe')->name('products.describe'); // 117.2
        Route::post('/start', [ProductsController::class, 'start'])->middleware('throttle:10,1,shop-start')->name('start'); // 116.1
        Route::get('/stock', [StockController::class, 'index'])->name('stock'); // 38
        Route::get('/stock/find', [StockController::class, 'find'])->middleware('throttle:120,1,shop-stock-find')->name('stock.find');
        Route::post('/stock', [StockController::class, 'adjust'])->name('stock.adjust');
        Route::put('/stock/items/{variant}', [StockController::class, 'saveItem'])->name('stock.item');
        Route::post('/stock/suppliers', [StockController::class, 'saveSupplier'])->name('stock.suppliers.store');
        Route::put('/stock/suppliers/{supplier}', [StockController::class, 'saveSupplier'])->name('stock.suppliers.update');
        Route::post('/stock/suppliers/{supplier}/ordered', [StockController::class, 'ordered'])->name('stock.suppliers.ordered');
        Route::post('/products', [ProductsController::class, 'save'])->name('products.store');
        Route::put('/products/{product}', [ProductsController::class, 'save'])->name('products.update');
        Route::delete('/products/{product}', [ProductsController::class, 'destroy'])->name('products.destroy');
        Route::get('/settings', [ShopSettingsController::class, 'show'])->name('settings');
        Route::get('/left-carts', [ShopNumbersController::class, 'carts'])->name('carts'); // 124.3
        Route::put('/left-carts/reminders', [ShopNumbersController::class, 'saveReminders'])->name('carts.reminders');
        Route::get('/numbers', [ShopNumbersController::class, 'numbers'])->name('numbers'); // 124.4
        Route::put('/settings', [ShopSettingsController::class, 'save'])->name('settings.save');
        Route::get('/photos', [PhotosController::class, 'index'])->name('photos');
        Route::post('/photos', [PhotosController::class, 'store'])->middleware('throttle:60,1,shop-photos')->name('photos.store');
        Route::post('/categories', [ProductsController::class, 'addCategory'])->name('categories.store');
        Route::delete('/categories/{category}', [ProductsController::class, 'removeCategory'])->name('categories.destroy');
        Route::get('/photos', [PhotosController::class, 'index'])->name('photos');
        Route::post('/photos', [PhotosController::class, 'store'])->middleware('throttle:60,1,shop-photos')->name('photos.store');
    });
});

// The cart and checkout on the business's own address (limits per business and visitor).
Route::domain('{handle}.'.config('wurk.domains.root'))->withoutMiddleware(['web'])->name('shop.public.')->group(function (): void {
    Route::post('/cart/price', [PublicCheckoutController::class, 'price'])->middleware('throttle:shop-read')->name('price');
    Route::post('/cart/shipping', [PublicCheckoutController::class, 'shipping'])->middleware('throttle:shop-read')->name('shipping');
    Route::post('/cart/checkout', [PublicCheckoutController::class, 'checkout'])->middleware('throttle:shop-create')->name('checkout');
    Route::post('/cart/save', [PublicCheckoutController::class, 'saveCart'])->middleware('throttle:shop-read')->name('cart.save'); // 124.1
    Route::get('/cart/saved/{token}', [PublicCheckoutController::class, 'resumeCart'])->middleware('throttle:shop-read')->name('cart.resume');
    Route::get('/cart/stop/{token}', [PublicCheckoutController::class, 'stopReminders'])->middleware('throttle:shop-read')->name('cart.stop');
    Route::post('/shop/event', [PublicCheckoutController::class, 'event'])->middleware('throttle:shop-read')->name('event'); // 124.4
    Route::post('/shop/back-in-stock', [PublicCheckoutController::class, 'backInStock'])->middleware('throttle:shop-create')->name('back-in-stock'); // 123.5
    Route::get('/order/{order}', [PublicCheckoutController::class, 'order'])->middleware(['signed', 'throttle:shop-read'])->name('order');
});

// HQ (124.5): every business that sells, last 30 days.
Route::domain((string) config('wurk.domains.admin'))->middleware(['auth', 'staff'])->group(function (): void {
    Route::get('/shops', ShopsOverviewController::class)->name('admin.shops');
});
