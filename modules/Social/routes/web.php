<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Wurk\Social\Http\Controllers\SocialController;

// Customers → Social media (Sprint 33).
Route::tenant(function (): void {
    Route::middleware(['entitled:marketing', 'permission:social.manage'])->prefix('social')->name('tenant.social')->group(function (): void {
        Route::get('/', [SocialController::class, 'show']);
        Route::get('/connect', [SocialController::class, 'connect'])->name('.connect');
        Route::post('/choose', [SocialController::class, 'choose'])->name('.choose');
        Route::put('/plan', [SocialController::class, 'savePlan'])->name('.plan');
        Route::post('/plan-month', [SocialController::class, 'planMonth'])->middleware('throttle:6,10,social-plan')->name('.plan-month');
        Route::post('/approve-month', [SocialController::class, 'approveMonth'])->name('.approve-month');
        Route::put('/posts/{post}', [SocialController::class, 'update'])->whereUlid('post')->name('.posts.update');
        Route::post('/posts/{post}/approve', [SocialController::class, 'approve'])->whereUlid('post')->name('.posts.approve');
        Route::post('/posts/{post}/unapprove', [SocialController::class, 'unapprove'])->whereUlid('post')->name('.posts.unapprove');
        Route::delete('/posts/{post}', [SocialController::class, 'destroy'])->whereUlid('post')->name('.posts.destroy');
        Route::delete('/', [SocialController::class, 'disconnect'])->name('.disconnect');
    });
});

// Facebook sends owners back here after connecting (one fixed address, registered with Meta).
Route::domain((string) config('wurk.domains.app'))->middleware(['web', 'auth'])
    ->get('/oauth/social/callback', [SocialController::class, 'callback'])->name('social.callback');
