<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Wurk\Onboarding\Http\Controllers\SignupController;

Route::domain((string) config('wurk.domains.app'))
    ->middleware('throttle:signup')
    ->prefix('signup')->name('signup.')
    ->group(function (): void {
        Route::get('/', [SignupController::class, 'show'])->name('show');
        Route::get('/claim/{token}', [SignupController::class, 'claim'])->where('token', '[A-Za-z0-9_.\-]{1,300}')->name('claim'); // Make it yours (14.8b)
        Route::post('/details', [SignupController::class, 'details'])->middleware('throttle:signup-start')->name('details');
        Route::post('/verify', [SignupController::class, 'verify'])->name('verify');
        Route::post('/resend', [SignupController::class, 'resend'])->name('resend');
        Route::post('/business', [SignupController::class, 'business'])->name('business'); // Sprint 27: name, industry, address
        Route::post('/template', [SignupController::class, 'template'])->name('template');
        Route::get('/check-handle', [SignupController::class, 'checkHandle'])->name('check-handle');
        Route::post('/back/{step}', [SignupController::class, 'back'])->name('back');
        Route::post('/complete', [SignupController::class, 'complete'])->name('complete');
        Route::get('/done/{handle}', [SignupController::class, 'done'])->middleware('auth')->where('handle', '[a-z0-9-]{1,63}')->name('done'); // Sprint 97
    });
