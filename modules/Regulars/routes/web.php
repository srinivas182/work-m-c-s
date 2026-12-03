<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Wurk\Regulars\Http\Controllers\PublicRegularsController;
use Wurk\Regulars\Http\Controllers\RegularsController;

// On the business's own address (Sprint 36): no session; a hidden spam field, rate limits, signed result links.
Route::domain('{handle}.'.config('wurk.domains.root'))->withoutMiddleware(['web'])->name('regulars.public.')->group(function (): void {
    Route::get('/gift', [PublicRegularsController::class, 'gift'])->middleware('throttle:60,1,regulars-read')->name('gift');
    Route::post('/gift', [PublicRegularsController::class, 'buyGift'])->middleware('throttle:10,10,regulars-buy')->name('gift.buy');
    Route::get('/gift/done/{voucher}', [PublicRegularsController::class, 'giftDone'])->whereUlid('voucher')->middleware(['signed', 'throttle:60,1,regulars-read'])->name('gift.done');
    Route::get('/join/{plan}', [PublicRegularsController::class, 'plan'])->whereUlid('plan')->middleware('throttle:60,1,regulars-read')->name('plan');
    Route::post('/join/{plan}', [PublicRegularsController::class, 'join'])->whereUlid('plan')->middleware('throttle:10,10,regulars-buy')->name('join');
    Route::get('/joined/{payment}', [PublicRegularsController::class, 'joined'])->whereUlid('payment')->middleware(['signed', 'throttle:60,1,regulars-read'])->name('joined');
    Route::get('/renew/{member}', [PublicRegularsController::class, 'renew'])->whereUlid('member')->middleware(['signed', 'throttle:20,10,regulars-buy'])->name('renew');
});

// Customers → Memberships & vouchers (Sprint 36).
Route::tenant(function (): void {
    Route::middleware(['entitled:memberships', 'permission:regulars.manage'])->prefix('regulars')->name('tenant.regulars')->group(function (): void {
        Route::get('/', [RegularsController::class, 'show']);
        Route::put('/settings', [RegularsController::class, 'saveSettings'])->name('.settings');
        Route::post('/plans', [RegularsController::class, 'savePlan'])->name('.plans.store');
        Route::put('/plans/{plan}', [RegularsController::class, 'savePlan'])->whereUlid('plan')->name('.plans.update');
        Route::post('/members/{member}/use', [RegularsController::class, 'useSession'])->whereUlid('member')->name('.members.use');
        Route::post('/members/{member}/end', [RegularsController::class, 'endMember'])->whereUlid('member')->name('.members.end');
        Route::post('/vouchers/redeem', [RegularsController::class, 'redeem'])->middleware('throttle:30,1,regulars-redeem')->name('.vouchers.redeem');
    });
});
