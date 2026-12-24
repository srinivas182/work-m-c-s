<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Wurk\Experience\Http\Controllers\Admin\UxHealthController;
use Wurk\Experience\Http\Controllers\ExperienceController;

// Sprint 127, from a business's back office: "Was that easy?", signals from real visits, the SUS survey.
Route::tenant(function (): void {
    Route::prefix('ux')->name('tenant.ux.')->group(function (): void {
        Route::post('/rate', [ExperienceController::class, 'rate'])->middleware('throttle:60,1,ux-rate')->name('rate');
        Route::post('/signals', [ExperienceController::class, 'signals'])->middleware('throttle:30,1,ux-signals')->name('signals');
        Route::post('/survey', [ExperienceController::class, 'survey'])->middleware('throttle:10,60,ux-survey')->name('survey');
        Route::post('/started/dismiss', [ExperienceController::class, 'dismissStarted'])->middleware('throttle:30,1,ux-started')->name('started.dismiss'); // 128.3
    });
});

// HQ → UX health; HQ's own screens send their speed signals too.
Route::domain((string) config('wurk.domains.admin'))->middleware(['auth', 'staff'])->group(function (): void {
    Route::post('/ux/signals', [UxHealthController::class, 'signals'])->middleware('throttle:30,1,ux-signals-hq')->name('admin.ux.signals');
    Route::middleware('permission:ux.view')->prefix('ux-health')->name('admin.ux')->group(function (): void {
        Route::get('/', [UxHealthController::class, 'index']);
        Route::post('/tests', [UxHealthController::class, 'storeTest'])->name('.tests');
    });
});
