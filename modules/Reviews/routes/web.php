<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Wurk\Reviews\Http\Controllers\GoogleProfileController;
use Wurk\Reviews\Http\Controllers\PublicReviewController;
use Wurk\Reviews\Http\Controllers\ReviewsController;

// The customer's "How was it?" page on the business's address (25.3): signed links, no session.
Route::domain('{handle}.'.config('wurk.domains.root'))->withoutMiddleware(['web'])->middleware(['signed', 'throttle:30,1,reviews-public'])
    ->prefix('review')->name('reviews.public.')->group(function (): void {
        Route::get('/{request}', [PublicReviewController::class, 'show'])->whereUlid('request')->name('show');
        Route::post('/{request}', [PublicReviewController::class, 'store'])->whereUlid('request')->name('store');
    });

// Customers → Reviews (25.3).
Route::tenant(function (): void {
    Route::middleware(['entitled:reviews', 'permission:reviews.manage'])->prefix('reviews')->name('tenant.reviews')->group(function (): void {
        Route::get('/', [ReviewsController::class, 'index']);
        Route::put('/settings', [ReviewsController::class, 'settings'])->name('.settings');
        Route::put('/{review}/reply', [ReviewsController::class, 'reply'])->whereUlid('review')->middleware('throttle:30,1,reviews-reply')->name('.reply');
        Route::post('/{review}/draft', [ReviewsController::class, 'draft'])->whereUlid('review')->middleware('throttle:20,1,reviews-draft')->name('.draft'); // 31
        Route::put('/{review}/hide', [ReviewsController::class, 'hide'])->whereUlid('review')->name('.hide');
        Route::put('/{review}/show', [ReviewsController::class, 'unhide'])->whereUlid('review')->name('.show');
    });
});

// Customers → Google profile (Sprint 31).
Route::tenant(function (): void {
    Route::middleware(['entitled:reviews', 'permission:reviews.manage'])->prefix('google')->name('tenant.google')->group(function (): void {
        Route::get('/', [GoogleProfileController::class, 'show']);
        Route::get('/connect', [GoogleProfileController::class, 'connect'])->name('.connect');
        Route::post('/choose', [GoogleProfileController::class, 'choose'])->name('.choose');
        Route::post('/create', [GoogleProfileController::class, 'create'])->middleware('throttle:5,10,google-create')->name('.create');
        Route::post('/verify', [GoogleProfileController::class, 'verify'])->middleware('throttle:5,10,google-verify')->name('.verify');
        Route::post('/verify/complete', [GoogleProfileController::class, 'complete'])->middleware('throttle:10,10,google-verify')->name('.verify.complete');
        Route::post('/push', [GoogleProfileController::class, 'push'])->middleware('throttle:10,1,google-push')->name('.push');
        Route::post('/sync', [GoogleProfileController::class, 'syncNow'])->middleware('throttle:6,1,google-sync')->name('.sync');
        Route::delete('/', [GoogleProfileController::class, 'disconnect'])->name('.disconnect');
    });
});

// Google sends owners back here after connecting (one fixed address, registered with Google).
Route::domain((string) config('wurk.domains.app'))->middleware(['web', 'auth'])
    ->get('/oauth/google-business/callback', [GoogleProfileController::class, 'callback'])->name('reviews.google.callback');
