<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Wurk\Jobs\Http\Controllers\JobsController;
use Wurk\Jobs\Http\Controllers\PublicJobController;

// Jobs (Sprint 103): managers see every job; the team works on theirs.
Route::tenant(function (): void {
    Route::middleware(['permission:jobs.work'])->prefix('jobs')->name('tenant.jobs')->group(function (): void {
        Route::get('/', [JobsController::class, 'index']);
        Route::get('/new', [JobsController::class, 'create'])->middleware('permission:jobs.manage')->name('.create');
        Route::post('/', [JobsController::class, 'store'])->middleware('permission:jobs.manage')->name('.store');
        Route::get('/settings', [JobsController::class, 'settings'])->middleware('permission:jobs.manage')->name('.settings');
        Route::put('/settings', [JobsController::class, 'saveSettings'])->middleware('permission:jobs.manage')->name('.settings.save');
        Route::get('/{job}', [JobsController::class, 'show'])->whereUlid('job')->name('.show');
        Route::post('/{job}/stage', [JobsController::class, 'stage'])->whereUlid('job')->name('.stage');
        Route::post('/{job}/assign', [JobsController::class, 'assign'])->whereUlid('job')->name('.assign');
        Route::post('/{job}/promise', [JobsController::class, 'promise'])->whereUlid('job')->name('.promise');
        Route::post('/{job}/items', [JobsController::class, 'addItem'])->whereUlid('job')->name('.items');
        Route::delete('/{job}/items/{item}', [JobsController::class, 'removeItem'])->whereUlid('job')->whereUlid('item')->name('.items.remove');
        Route::post('/{job}/quote', [JobsController::class, 'quote'])->whereUlid('job')->name('.quote');
        Route::post('/{job}/decide', [JobsController::class, 'decide'])->whereUlid('job')->name('.decide');
        Route::post('/{job}/message', [JobsController::class, 'message'])->whereUlid('job')->middleware('throttle:60,1,jobs-message')->name('.message');
        Route::post('/{job}/invoice', [JobsController::class, 'invoice'])->whereUlid('job')->name('.invoice');
        // 104: from the phone, and the nudges.
        Route::post('/{job}/photos', [JobsController::class, 'photo'])->whereUlid('job')->middleware('throttle:60,10,jobs-photos')->name('.photos');
        Route::get('/{job}/photos/{event}', [JobsController::class, 'showPhoto'])->whereUlid('job')->whereUlid('event')->name('.photo');
        Route::post('/{job}/voice', [JobsController::class, 'voice'])->whereUlid('job')->middleware('throttle:30,10,jobs-voice')->name('.voice');
        Route::post('/{job}/late', [JobsController::class, 'late'])->whereUlid('job')->name('.late');
        Route::post('/{job}/follow-up', [JobsController::class, 'followUp'])->whereUlid('job')->name('.follow-up');
    });
});

// "Track my job" on the business's website (105): the job number plus the last digits of the phone or the registration.
Route::domain('{handle}.'.config('wurk.domains.root'))->withoutMiddleware(['web'])->middleware('throttle:20,10,jobs-track')->group(function (): void {
    Route::match(['get', 'post'], '/track', [PublicJobController::class, 'track'])->name('jobs.track');
});

// The customer's job page on the business's own address: signed links only, no login (103).
Route::domain('{handle}.'.config('wurk.domains.root'))->withoutMiddleware(['web'])->middleware(['signed', 'throttle:60,1,jobs-public'])->prefix('job')->name('jobs.public.')->group(function (): void {
    Route::get('/{job}', [PublicJobController::class, 'show'])->whereUlid('job')->name('show');
    Route::post('/{job}/approve', [PublicJobController::class, 'approve'])->whereUlid('job')->name('approve');
    Route::get('/{job}/photos/{event}', [PublicJobController::class, 'photo'])->whereUlid('job')->whereUlid('event')->name('photo'); // 104: shared photos
    Route::post('/{job}/message', [PublicJobController::class, 'message'])->whereUlid('job')->middleware('throttle:10,10,jobs-public-message')->name('message');
});
