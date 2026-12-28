<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Wurk\Agents\Http\Controllers\Admin\AgentsController;
use Wurk\Agents\Http\Controllers\Admin\BusinessAgentController;
use Wurk\Agents\Http\Controllers\Admin\CommissionController;
use Wurk\Agents\Http\Controllers\Admin\PayoutsController;
use Wurk\Agents\Http\Controllers\Admin\PostsController;
use Wurk\Agents\Http\Controllers\AgentAreaController;
use Wurk\Agents\Http\Controllers\AgentJoinController;
use Wurk\Agents\Http\Controllers\AgentLinkController;
use Wurk\Agents\Http\Controllers\AgentOnboardingController;
use Wurk\Agents\Support\AgentAttribution;
use Wurk\Agents\Support\AgentPosts;

Route::domain((string) config('wurk.domains.admin'))->middleware(['auth', 'staff'])->name('admin.')->group(function (): void {
    Route::get('/agents/commission', [CommissionController::class, 'show'])->name('agents.commission');
    Route::put('/agents/commission', [CommissionController::class, 'update'])->name('agents.commission.update');
    Route::get('/agents/payouts', [PayoutsController::class, 'index'])->name('agents.payouts');
    Route::put('/agents/payouts/minimum', [PayoutsController::class, 'minimum'])->name('agents.payouts.minimum');
    Route::post('/agents/payouts', [PayoutsController::class, 'store'])->name('agents.payouts.store');
    Route::get('/agents/payouts/{batch}/csv', [PayoutsController::class, 'csv'])->name('agents.payouts.csv');
    Route::post('/agents/payouts/{batch}/cancel', [PayoutsController::class, 'cancel'])->name('agents.payouts.cancel');
    Route::post('/agents/payouts/{batch}/paid', [PayoutsController::class, 'paid'])->name('agents.payouts.paid');
    Route::post('/agents/payouts/{batch}/items/{item}/bounced', [PayoutsController::class, 'bounced'])->name('agents.payouts.bounced');
    Route::get('/agents', [AgentsController::class, 'index'])->name('agents.index');
    Route::post('/agents', [AgentsController::class, 'store'])->name('agents.store');
    Route::put('/agents/{agent}', [AgentsController::class, 'update'])->name('agents.update');
    Route::get('/agents/posts', [PostsController::class, 'index'])->name('agents.posts'); // 132: the share library
    Route::post('/agents/posts', [PostsController::class, 'store'])->name('agents.posts.store');
    Route::post('/agents/posts/{post}', [PostsController::class, 'update'])->name('agents.posts.update'); // POST: it can carry a new image
    Route::delete('/agents/posts/{post}', [PostsController::class, 'destroy'])->name('agents.posts.destroy');
    Route::post('/agents/{agent}/approve', [AgentsController::class, 'approve'])->name('agents.approve'); // 132
    Route::put('/agents-joining', [AgentsController::class, 'joining'])->name('agents.joining');
    Route::get('/agents/{agent}/qr.svg', [AgentsController::class, 'qr'])->name('agents.qr');
    Route::get('/businesses/{tenant}/agent', [BusinessAgentController::class, 'show'])->name('businesses.agent');
    Route::put('/businesses/{tenant}/agent', [BusinessAgentController::class, 'update'])->name('businesses.agent.update');
});

// An agent's link (Sprint 14.2): wurk.co.za/a/CODE.
Route::domain((string) config('wurk.domains.root'))->middleware('throttle:60,1,agent-links')
    ->get('/a/{code}', AgentLinkController::class)->where('code', '[A-Za-z0-9]{7}')->name('agents.link');

// 132: an agent's recruit link (wurk.co.za/a/CODE/join) and the public "Become an agent" link (wurk.co.za/agents/join).
Route::domain((string) config('wurk.domains.root'))->middleware('throttle:60,1,agent-links')->group(function (): void {
    Route::get('/a/{code}/join', function (Request $request, string $code) {
        if (($agent = app(AgentAttribution::class)->activeByCode($code)) !== null) {
            AgentPosts::click($agent, is_string($request->query('p')) ? $request->query('p') : null);
        }

        $post = is_string($p = $request->query('p')) && preg_match('/^[0-9A-Za-z]{26}$/', $p) === 1 ? '&p='.$p : ''; // 134b: which post

        return redirect()->away('https://'.config('wurk.domains.app').'/agent/join?ref='.rawurlencode(strtoupper($code)).$post);
    })
        ->where('code', '[A-Za-z0-9]{7}')->name('agents.recruit');
    Route::get('/agents/join', fn () => redirect()->away('https://'.config('wurk.domains.app').'/agent/join'))->name('agents.join-link');
});

// 132: becoming an agent — open to anyone (signed in or not).
Route::domain((string) config('wurk.domains.app'))->middleware(['web'])->prefix('agent/join')->name('agent.join')->group(function (): void {
    Route::get('/', [AgentJoinController::class, 'show']);
    Route::post('/', [AgentJoinController::class, 'join'])->middleware(['auth', 'throttle:10,10,agent-join'])->name('.now');
    Route::post('/details', [AgentJoinController::class, 'details'])->middleware('throttle:10,10,agent-join-details')->name('.details');
    Route::post('/verify', [AgentJoinController::class, 'verify'])->middleware('throttle:10,10,agent-join-verify')->name('.verify');
    Route::post('/resend', [AgentJoinController::class, 'resend'])->middleware('throttle:5,10,agent-join-resend')->name('.resend');
    Route::post('/restart', [AgentJoinController::class, 'restart'])->middleware('throttle:20,10,agent-join-restart')->name('.restart');
    Route::get('/sign-in', fn () => redirect('/agent/join'))->middleware('auth')->name('.sign-in'); // sign in first, then back here
});

// The agent area (Sprint 14.7; completed in 14.6): app.wurk.co.za/agent — agents only.
Route::domain((string) config('wurk.domains.app'))->middleware(['web', 'auth'])->prefix('agent')->name('agent.')->group(function (): void {
    Route::get('/', [AgentAreaController::class, 'home'])->name('home');
    Route::get('/businesses', [AgentAreaController::class, 'businesses'])->name('businesses');
    Route::get('/earnings', [AgentAreaController::class, 'earnings'])->name('earnings');
    Route::get('/team', [AgentAreaController::class, 'team'])->name('team');
    Route::get('/payouts', [AgentAreaController::class, 'payouts'])->name('payouts');
    Route::get('/kit', [AgentAreaController::class, 'kit'])->name('kit');
    Route::get('/share', fn () => redirect('/agent/kit'))->name('share'); // 134c: the Share tab
    Route::post('/spotlight', [AgentAreaController::class, 'spotlight'])->middleware('throttle:20,1,agent-spotlight')->name('spotlight');
    Route::get('/joined', [AgentAreaController::class, 'joined'])->name('joined');
    Route::get('/leaderboard', [AgentAreaController::class, 'leaderboard'])->name('leaderboard');
    // Set up a business on the agent's phone (23.4).
    Route::get('/onboard', [AgentOnboardingController::class, 'index'])->name('onboard');
    Route::post('/onboard', [AgentOnboardingController::class, 'start'])->middleware('throttle:10,10,agent-onboard')->name('onboard.start');
    Route::prefix('/onboard/{onboarding}')->whereUlid('onboarding')->name('onboard.')->group(function (): void {
        Route::get('/', [AgentOnboardingController::class, 'show'])->name('show');
        Route::post('/resend', [AgentOnboardingController::class, 'resend'])->middleware('throttle:5,10,agent-onboard-resend')->name('resend');
        Route::post('/verify', [AgentOnboardingController::class, 'verify'])->middleware('throttle:10,10,agent-onboard-verify')->name('verify');
        Route::post('/package', [AgentOnboardingController::class, 'package'])->name('package');
        Route::post('/setup-done', [AgentOnboardingController::class, 'setupDone'])->name('setup-done');
        Route::post('/top-up', [AgentOnboardingController::class, 'topUp'])->middleware('throttle:10,10,agent-onboard-topup')->name('top-up');
        Route::get('/paid', [AgentOnboardingController::class, 'paid'])->name('paid');
        Route::post('/hand-over', [AgentOnboardingController::class, 'handOver'])->name('hand-over');
    });
    Route::get('/demo', [AgentAreaController::class, 'demo'])->name('demo');
    Route::post('/demo', [AgentAreaController::class, 'createDemo'])->middleware('throttle:5,10,agent-demo')->name('demo.create');
    Route::post('/demo/delete', [AgentAreaController::class, 'deleteDemo'])->name('demo.delete');
    Route::get('/demo/qr.svg', [AgentAreaController::class, 'demoQr'])->name('demo.qr');
    Route::get('/qr.svg', [AgentAreaController::class, 'qr'])->name('qr');
    Route::get('/bank', [AgentAreaController::class, 'bank'])->name('bank');
    Route::post('/bank', [AgentAreaController::class, 'request'])->middleware('throttle:5,10,agent-bank')->name('bank.request');
    Route::post('/bank/confirm', [AgentAreaController::class, 'confirm'])->middleware('throttle:10,10,agent-bank-confirm')->name('bank.confirm');
});
