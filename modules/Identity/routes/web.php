<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Wurk\Identity\Http\Controllers\AccountController;
use Wurk\Identity\Http\Controllers\BusinessesController;
use Wurk\Identity\Http\Controllers\ConfirmController;
use Wurk\Identity\Http\Controllers\InvitationController;
use Wurk\Identity\Http\Controllers\MenuController;
use Wurk\Identity\Http\Controllers\MfaController;
use Wurk\Identity\Http\Controllers\PasswordResetController;
use Wurk\Identity\Http\Controllers\SecureAccountController;
use Wurk\Identity\Http\Controllers\SignInController;
use Wurk\Identity\Http\Controllers\TodayController;
use Wurk\Identity\Http\Controllers\WorkspaceController;
use Wurk\Identity\Http\Middleware\EnsureTenantMember;
use Wurk\Platform\Http\Controllers\GlobalSearchController;

Route::middleware('guest')->group(function (): void {
    Route::get('/sign-in', [SignInController::class, 'show'])->name('identity.sign-in');
    Route::post('/sign-in/code', [SignInController::class, 'sendCode'])->name('identity.code.send');
    Route::get('/sign-in/code', [SignInController::class, 'showCode'])->name('identity.code');
    Route::post('/sign-in/code/verify', [SignInController::class, 'verifyCode'])->name('identity.code.verify');
    Route::get('/sign-in/password', [SignInController::class, 'showPassword'])->name('identity.password');
    Route::post('/sign-in/password', [SignInController::class, 'password'])->name('identity.password.attempt');
    Route::get('/sign-in/mfa', [MfaController::class, 'show'])->name('identity.mfa');
    Route::post('/sign-in/mfa', [MfaController::class, 'verify'])->name('identity.mfa.verify');
    Route::get('/sign-in/mfa/setup', [MfaController::class, 'setup'])->name('identity.mfa.setup');
    Route::post('/sign-in/mfa/setup', [MfaController::class, 'confirmSetup'])->name('identity.mfa.setup.confirm');
    Route::post('/sign-in/mfa/continue', [MfaController::class, 'continueAfterSetup'])->name('identity.mfa.continue');

    Route::get('/forgot-password', [PasswordResetController::class, 'show'])->name('identity.forgot');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendCode'])->name('identity.forgot.send');
    Route::get('/forgot-password/code', [PasswordResetController::class, 'showCode'])->name('identity.forgot.code');
    Route::post('/forgot-password/code', [PasswordResetController::class, 'verifyCode'])->name('identity.forgot.verify');
    Route::get('/forgot-password/new', [PasswordResetController::class, 'showNew'])->name('identity.forgot.new');
    Route::post('/forgot-password/new', [PasswordResetController::class, 'reset'])->name('identity.forgot.reset');
});

// Dec 2026 security: "Not you? Secure my account" from a security email — signed, a day, signs out everywhere.
Route::get('/secure-account/{identity}', SecureAccountController::class)->middleware(['signed:relative', 'throttle:10,1'])->name('identity.secure-account');

Route::get('/invitations/{token}', [InvitationController::class, 'show'])->name('identity.invitation');
Route::post('/invitations/{token}', [InvitationController::class, 'accept'])->middleware('throttle:10,1,identity.invitation.accept')->name('identity.invitation.accept');

Route::middleware('auth')->group(function (): void {
    Route::post('/sign-out', [AccountController::class, 'signOut'])->name('identity.sign-out');
    Route::get('/account/security', [AccountController::class, 'show'])->name('identity.account');
    Route::put('/account/profile', [AccountController::class, 'updateProfile'])->name('identity.account.profile');
    Route::put('/account/language', [AccountController::class, 'updateLanguage'])->name('identity.account.language'); // 24.1
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('identity.account.password');
    Route::post('/account/mfa', [AccountController::class, 'beginMfa'])->name('identity.account.mfa.begin');
    Route::post('/account/mfa/confirm', [AccountController::class, 'confirmMfa'])->name('identity.account.mfa.confirm');
    Route::delete('/account/mfa', [AccountController::class, 'disableMfa'])->name('identity.account.mfa.disable');
    Route::delete('/account/sessions', [AccountController::class, 'revokeOtherSessions'])->name('identity.account.sessions.revoke');
    // "Confirm it's you" (18.2b).
    Route::get('/account/confirm', [ConfirmController::class, 'show'])->name('identity.confirm');
    Route::post('/account/confirm/password', [ConfirmController::class, 'password'])->middleware('throttle:10,1,identity-confirm')->name('identity.confirm.password');
    Route::post('/account/confirm/code', [ConfirmController::class, 'sendCode'])->middleware('throttle:5,1,identity-confirm-code')->name('identity.confirm.code');
    Route::post('/account/confirm/code/verify', [ConfirmController::class, 'verifyCode'])->middleware('throttle:10,1,identity-confirm-verify')->name('identity.confirm.verify');
    Route::get('/businesses', BusinessesController::class)->name('identity.businesses');
});

Route::tenant(function (): void {
    Route::get('/', WorkspaceController::class)->middleware(EnsureTenantMember::class)->name('tenant.home');
    Route::get('/today', TodayController::class)->middleware(EnsureTenantMember::class)->name('tenant.today'); // 26.2
    Route::get('/_search', GlobalSearchController::class)->middleware([EnsureTenantMember::class, 'throttle:60,1,search'])->name('tenant.search'); // 99
    // Sprint 115.2: "Your menu" — show only what the business uses.
    Route::middleware([EnsureTenantMember::class, 'permission:team.manage'])->prefix('menu')->name('tenant.menu')->group(function (): void {
        Route::get('/', [MenuController::class, 'show']);
        Route::put('/', [MenuController::class, 'update'])->middleware('throttle:60,1,menu')->name('.update');
        Route::post('/basics', [MenuController::class, 'basics'])->middleware('throttle:10,1,menu')->name('.basics');
        Route::post('/everything', [MenuController::class, 'everything'])->middleware('throttle:10,1,menu')->name('.everything');
    });
});

// The bare staff and app addresses open where people work (signed out: the sign-in, which returns them here), instead
// of falling through to the placeholder page.
Route::domain((string) config('wurk.domains.admin'))->get('/', fn () => redirect()->route('admin.home'))->name('identity.admin-root');
Route::domain((string) config('wurk.domains.admin'))->middleware(['auth', 'staff', 'throttle:60,1,search'])->get('/_search', GlobalSearchController::class)->name('admin.search'); // 99
Route::domain((string) config('wurk.domains.app'))->get('/', fn () => redirect()->route('identity.businesses'))->name('identity.app-root');
