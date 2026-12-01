<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Wurk\Growth\Http\Controllers\Admin\FundingAdminController;
use Wurk\Growth\Http\Controllers\CoachController;
use Wurk\Growth\Http\Controllers\FundingController;
use Wurk\Growth\Http\Controllers\PricesController;

// Sprint 39: growth for every package.
Route::tenant(function (): void {
    Route::middleware('permission:growth.coach')->group(function (): void {
        Route::get('/coach', [CoachController::class, 'show'])->name('tenant.coach');
        Route::put('/coach', [CoachController::class, 'save'])->name('tenant.coach.save');
        Route::post('/coach/now', [CoachController::class, 'now'])->middleware('throttle:3,60,growth-coach')->name('tenant.coach.now');
        Route::post('/coach/{note}/helpful', [CoachController::class, 'helpful'])->whereUlid('note')->name('tenant.coach.helpful');
        Route::get('/prices', [PricesController::class, 'show'])->name('tenant.prices');
    });
    Route::middleware('permission:growth.funding')->prefix('funding')->name('tenant.funding')->group(function (): void {
        Route::get('/', [FundingController::class, 'show']);
        Route::post('/', [FundingController::class, 'apply'])->middleware('throttle:5,60,growth-funding')->name('.apply');
        Route::post('/{fundingRequest}/withdraw', [FundingController::class, 'withdraw'])->whereUlid('fundingRequest')->name('.withdraw');
    });
});

// Admin → Funding partners (Sprint 39).
Route::domain((string) config('wurk.domains.admin'))->middleware(['auth', 'staff', 'permission:growth.partners'])->prefix('funding')->name('admin.funding')->group(function (): void {
    Route::get('/', [FundingAdminController::class, 'index']);
    Route::post('/partners', [FundingAdminController::class, 'savePartner'])->name('.partners.store');
    Route::put('/partners/{partner}', [FundingAdminController::class, 'savePartner'])->whereUlid('partner')->name('.partners.update');
    Route::put('/requests/{fundingRequest}', [FundingAdminController::class, 'updateRequest'])->whereUlid('fundingRequest')->name('.requests.update');
});
