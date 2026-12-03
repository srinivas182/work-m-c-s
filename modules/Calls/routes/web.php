<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Wurk\Calls\Http\Controllers\Admin\NumbersController;
use Wurk\Calls\Http\Controllers\CallsController;
use Wurk\Calls\Http\Controllers\VoiceWebhookController;

// Africa's Talking voice (Sprint 35): no session or CSRF; a secret token in the address.
Route::domain((string) config('wurk.domains.app'))->withoutMiddleware(['web'])->middleware('throttle:1200,1')
    ->post('/webhooks/voice/{token}', VoiceWebhookController::class)->where('token', '[A-Za-z0-9_-]{16,100}')->name('webhooks.voice');

// Customers → Missed calls (Sprint 35).
Route::tenant(function (): void {
    Route::middleware(['entitled:missed-calls', 'permission:calls.manage'])->prefix('calls')->name('tenant.calls')->group(function (): void {
        Route::get('/', [CallsController::class, 'show']);
        Route::put('/', [CallsController::class, 'save'])->name('.save');
        Route::post('/{call}/handled', [CallsController::class, 'handled'])->whereUlid('call')->name('.handled');
    });
});

// Admin → Call numbers (Sprint 35).
Route::domain((string) config('wurk.domains.admin'))->middleware(['auth', 'staff', 'permission:calls.numbers'])->prefix('call-numbers')->name('admin.call-numbers')->group(function (): void {
    Route::get('/', [NumbersController::class, 'index']);
    Route::post('/', [NumbersController::class, 'store'])->name('.store');
    Route::put('/{number}', [NumbersController::class, 'assign'])->where('number', '\+27\d{9}')->name('.assign');
});
