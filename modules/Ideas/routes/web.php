<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Wurk\Ideas\Http\Controllers\Admin\IdeasController as AdminIdeas;
use Wurk\Ideas\Http\Controllers\IdeasController;

// Account → Ideas for WURK (Sprint 102): everyone in the business's team may send ideas.
Route::tenant(function (): void {
    Route::prefix('ideas')->name('tenant.ideas')->group(function (): void {
        Route::get('/', [IdeasController::class, 'index']);
        Route::post('/', [IdeasController::class, 'store'])->middleware('throttle:20,60,ideas-send')->name('.store');
        Route::post('/notices/{notice}/read', [IdeasController::class, 'read'])->whereUlid('notice')->name('.notice-read');
    });
});

// Admin → Owner ideas (Sprint 102).
Route::domain((string) config('wurk.domains.admin'))->middleware(['auth', 'staff', 'permission:ideas.manage'])->prefix('ideas')->name('admin.ideas')->group(function (): void {
    Route::get('/', [AdminIdeas::class, 'index']);
    Route::get('/export', [AdminIdeas::class, 'export'])->name('.export');
    Route::post('/group', [AdminIdeas::class, 'group'])->name('.group');
    Route::post('/auto-group', [AdminIdeas::class, 'autoGroup'])->middleware('throttle:10,60,ideas-auto-group')->name('.auto-group');
    Route::post('/recipients', [AdminIdeas::class, 'recipients'])->name('.recipients');
    Route::put('/themes/{theme}', [AdminIdeas::class, 'update'])->whereUlid('theme')->name('.update');
    Route::post('/{idea}/unmatch', [AdminIdeas::class, 'unmatch'])->whereUlid('idea')->name('.unmatch');
    Route::post('/rewards/{reward}/pay', [AdminIdeas::class, 'pay'])->whereUlid('reward')->name('.pay');
    Route::post('/rewards/{reward}/skip', [AdminIdeas::class, 'skip'])->whereUlid('reward')->name('.skip');
});
