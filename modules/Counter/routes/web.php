<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Wurk\Counter\Http\Controllers\ChargesController;
use Wurk\Counter\Http\Controllers\CounterSettingsController;

// Sprint 40: payments at the counter.
Route::tenant(function (): void {
    Route::middleware('permission:payments.manage')->prefix('settings/counter')->name('tenant.counter.settings')->group(function (): void {
        Route::get('/', [CounterSettingsController::class, 'show']);
        Route::put('/', [CounterSettingsController::class, 'save'])->name('.save');
    });
    Route::middleware('permission:sales.record')->prefix('counter/charges')->name('tenant.counter.charges')->group(function (): void {
        Route::post('/', [ChargesController::class, 'store'])->middleware('throttle:30,1,counter-start')->name('.store');
        Route::get('/{charge}', [ChargesController::class, 'show'])->whereUlid('charge')->middleware('throttle:40,1,counter-check')->name('.show');
        Route::post('/{charge}/confirm', [ChargesController::class, 'confirm'])->whereUlid('charge')->name('.confirm');
        Route::post('/{charge}/cancel', [ChargesController::class, 'cancel'])->whereUlid('charge')->name('.cancel');
    });
});
