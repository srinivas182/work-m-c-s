<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Wurk\Marketing\Http\Controllers\Admin\DirectoryController as AdminDirectoryController;
use Wurk\Marketing\Http\Controllers\Admin\GuidesController;
use Wurk\Marketing\Http\Controllers\Admin\InfluencersController as AdminInfluencersController;
use Wurk\Marketing\Http\Controllers\Admin\SiteController;
use Wurk\Marketing\Http\Controllers\CreatorController;
use Wurk\Marketing\Http\Controllers\DirectoryController;
use Wurk\Marketing\Http\Controllers\InfluencersController;
use Wurk\Marketing\Http\Controllers\MarketingController;
use Wurk\Marketing\Http\Controllers\ReportAbuseController;
use Wurk\Marketing\Http\Controllers\SeoController;
use Wurk\Marketing\Http\Controllers\Tenant\CollaborationsController;
use Wurk\Marketing\Http\Controllers\Tenant\InfluencersController as TenantInfluencersController;
use Wurk\Marketing\Http\Controllers\Tenant\ListingController;
use Wurk\Marketing\Support\IndustryPages;

Route::domain((string) config('wurk.domains.root'))->group(function (): void {
    Route::get('/', [MarketingController::class, 'home'])->name('marketing.home');
    Route::get('/pricing', [MarketingController::class, 'pricing'])->name('marketing.pricing');
    Route::get('/faq', [MarketingController::class, 'faq'])->name('marketing.faq');
    Route::get('/contact', [MarketingController::class, 'contact'])->name('marketing.contact');
    Route::post('/contact', [MarketingController::class, 'sendContact'])->middleware('throttle:5,10,marketing.contact.send')->name('marketing.contact.send');
    Route::get('/legal/{page}', [MarketingController::class, 'legal'])->name('marketing.legal');
    Route::get('/trust', [MarketingController::class, 'trust'])->name('marketing.trust');           // 18.1b
    Route::get('/security', [MarketingController::class, 'security'])->name('marketing.security'); // 18.1b
    Route::get('/report-abuse', [ReportAbuseController::class, 'show'])->name('marketing.report-abuse'); // 130
    Route::post('/report-abuse', [ReportAbuseController::class, 'store'])->middleware('throttle:5,10,marketing.report-abuse.send')->name('marketing.report-abuse.send');
    Route::get('/accessibility', [MarketingController::class, 'accessibility'])->name('marketing.accessibility'); // 18.5b
    // Being found (28.4).
    Route::get('/robots.txt', [SeoController::class, 'robots'])->name('marketing.robots');
    Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('marketing.sitemap');
    Route::get('/llms.txt', [SeoController::class, 'llms'])->name('marketing.llms');
    Route::get('/{key}.txt', [SeoController::class, 'indexNowKey'])->where('key', '[a-f0-9]{32}')->name('marketing.indexnow');
    // A page for every industry (29.1): wurk.co.za/salons, /mechanics, …
    Route::get('/find', [DirectoryController::class, 'find'])->name('marketing.find'); // 34
    Route::get('/find/{trade}/{city}', [DirectoryController::class, 'find'])->whereIn('trade', array_values(IndustryPages::slugs()))->where('city', '[a-z0-9-]{2,80}')->name('marketing.find.place');
    Route::get('/b/{handle}', [DirectoryController::class, 'listing'])->where('handle', '[a-z0-9-]{2,63}')->name('marketing.listing');
    Route::get('/b/{handle}/qr.svg', [DirectoryController::class, 'qr'])->where('handle', '[a-z0-9-]{2,63}')->middleware('throttle:60,1')->name('marketing.listing.qr'); // 74: print it, stick it up
    Route::get('/influencers', [InfluencersController::class, 'index'])->name('marketing.influencers'); // 69
    Route::get('/influencers/{slug}', [InfluencersController::class, 'show'])->where('slug', '[a-z0-9-]{1,80}')->name('marketing.influencer');
    Route::get('/guides', [MarketingController::class, 'guides'])->name('marketing.guides'); // 32
    Route::get('/guides/{slug}', [MarketingController::class, 'guide'])->where('slug', '[a-z0-9-]{1,120}')->name('marketing.guide');
    Route::get('/{industry}', [MarketingController::class, 'industry'])->whereIn('industry', array_values(IndustryPages::slugs()))->name('marketing.industry');
});

// The signed-in addresses are never in search results (28.4).
foreach (array_unique(array_filter([(string) config('wurk.domains.app'), (string) config('wurk.domains.admin'), (string) config('wurk.domains.my')])) as $i => $host) {
    Route::domain($host)->get('/robots.txt', [SeoController::class, 'privateRobots'])->name('marketing.private-robots.'.$i);
}

// Admin → Marketing site (28.2–28.4): the developer credit, founding offer, WhatsApp number and search engines.
Route::domain((string) config('wurk.domains.admin'))->middleware(['auth', 'staff', 'permission:site.manage'])->prefix('site')->name('admin.site')->group(function (): void {
    Route::get('/', [SiteController::class, 'show']);
    Route::put('/', [SiteController::class, 'update'])->name('.update');
});

// Admin → Business directory (Sprint 67): open or close it; sample businesses for a new server.
Route::domain((string) config('wurk.domains.admin'))->middleware(['auth', 'staff', 'permission:site.manage'])->prefix('directory')->name('admin.directory')->group(function (): void {
    Route::get('/', [AdminDirectoryController::class, 'show']);
    Route::put('/', [AdminDirectoryController::class, 'update'])->name('.update');
    Route::post('/samples', [AdminDirectoryController::class, 'addSamples'])->name('.samples');
    Route::delete('/samples', [AdminDirectoryController::class, 'removeSamples'])->name('.samples.remove');
});

// Admin → Influencers (Sprint 69): the switch, accounts, approval, plans, requests and businesses' suggestions.
Route::domain((string) config('wurk.domains.admin'))->middleware(['auth', 'staff', 'permission:site.manage'])->prefix('influencers')->name('admin.influencers')->group(function (): void {
    Route::get('/', [AdminInfluencersController::class, 'index']);
    Route::put('/switch', [AdminInfluencersController::class, 'switch'])->name('.switch');
    Route::post('/', [AdminInfluencersController::class, 'store'])->name('.store');
    Route::get('/plans', [AdminInfluencersController::class, 'plans'])->name('.plans');
    Route::put('/plans/{key}', [AdminInfluencersController::class, 'savePlan'])->where('key', '[a-z0-9-]{1,30}')->name('.plans.save');
    Route::post('/samples', [AdminInfluencersController::class, 'samples'])->name('.samples');
    Route::delete('/samples', [AdminInfluencersController::class, 'removeSamples'])->name('.samples.remove');
    Route::post('/nominations/{nomination}', [AdminInfluencersController::class, 'nomination'])->whereUlid('nomination')->name('.nomination');
    // 77: paid collaborations — WURK's fee, payouts and problems
    Route::middleware('permission:creators.pay')->group(function (): void { // money: its own permission
        Route::put('/collaborations/fee', [AdminInfluencersController::class, 'collabFee'])->name('.collabs.fee');
        Route::post('/collaborations/{collaboration}/paid-out', [AdminInfluencersController::class, 'collabPaidOut'])->whereUlid('collaboration')->name('.collabs.paid-out');
        Route::post('/collaborations/{collaboration}/settle', [AdminInfluencersController::class, 'collabSettle'])->whereUlid('collaboration')->name('.collabs.settle');
    });
    Route::get('/{influencer}', [AdminInfluencersController::class, 'edit'])->whereUlid('influencer')->name('.edit');
    Route::put('/{influencer}', [AdminInfluencersController::class, 'update'])->whereUlid('influencer')->name('.update');
    Route::post('/{influencer}/photo', [AdminInfluencersController::class, 'photo'])->whereUlid('influencer')->name('.photo');
    Route::post('/{influencer}/status', [AdminInfluencersController::class, 'status'])->whereUlid('influencer')->name('.status');
    Route::post('/{influencer}/plan', [AdminInfluencersController::class, 'plan'])->whereUlid('influencer')->name('.plan');
    Route::delete('/{influencer}', [AdminInfluencersController::class, 'destroy'])->whereUlid('influencer')->name('.destroy');
});

// The influencer's own back office at my.wurkafrica.com/creator (Sprint 69).
Route::domain((string) config('wurk.domains.my'))->middleware('web')->prefix('creator')->name('my.creator')->group(function (): void {
    Route::get('/', [CreatorController::class, 'show']);
    Route::post('/code', [CreatorController::class, 'code'])->middleware('throttle:10,1,creator-code')->name('.code');
    Route::post('/verify', [CreatorController::class, 'verify'])->middleware('throttle:10,1,creator-verify')->name('.verify');
    Route::middleware('auth')->group(function (): void {
        Route::put('/', [CreatorController::class, 'update'])->name('.update');
        Route::post('/photo', [CreatorController::class, 'photo'])->middleware('throttle:20,1,creator-photo')->name('.photo');
        Route::post('/requests/{request}/accept', [CreatorController::class, 'accept'])->whereUlid('request')->name('.accept');
        Route::post('/requests/{request}/decline', [CreatorController::class, 'decline'])->whereUlid('request')->name('.decline');
        Route::post('/requests/{request}/end', [CreatorController::class, 'end'])->whereUlid('request')->name('.end');
        Route::post('/plan', [CreatorController::class, 'plan'])->middleware('throttle:10,1,creator-plan')->name('.plan');
        Route::post('/pay', [CreatorController::class, 'pay'])->middleware('throttle:10,1,creator-pay')->name('.pay');
        Route::get('/paid', [CreatorController::class, 'paid'])->middleware('throttle:30,1,creator-paid')->name('.paid');
        // 77: paid collaborations
        Route::post('/collaborations/{collaboration}/accept', [CreatorController::class, 'collabAccept'])->whereUlid('collaboration')->name('.collabs.accept');
        Route::post('/collaborations/{collaboration}/decline', [CreatorController::class, 'collabDecline'])->whereUlid('collaboration')->name('.collabs.decline');
        Route::post('/collaborations/{collaboration}/counter', [CreatorController::class, 'collabCounter'])->whereUlid('collaboration')->name('.collabs.counter');
        Route::post('/collaborations/{collaboration}/deliver', [CreatorController::class, 'collabDeliver'])->whereUlid('collaboration')->middleware('throttle:20,1,collab-deliver')->name('.collabs.deliver');
    });
});

// Admin → Guides (Sprint 32).
Route::domain((string) config('wurk.domains.admin'))->middleware(['auth', 'staff', 'permission:site.manage'])->prefix('guides')->name('admin.guides')->group(function (): void {
    Route::get('/', [GuidesController::class, 'index']);
    Route::put('/settings', [GuidesController::class, 'settings'])->name('.settings');
    Route::post('/', [GuidesController::class, 'write'])->middleware('throttle:10,10,guides-write')->name('.write');
    Route::put('/{guide}', [GuidesController::class, 'update'])->whereUlid('guide')->name('.update');
    Route::post('/{guide}/publish', [GuidesController::class, 'publish'])->whereUlid('guide')->name('.publish');
    Route::post('/{guide}/reject', [GuidesController::class, 'reject'])->whereUlid('guide')->name('.reject');
});

// Website → Directory listing (Sprint 34).
Route::tenant(function (): void {
    Route::middleware(['entitled:website', 'permission:website.edit'])->prefix('directory')->name('tenant.listing')->group(function (): void {
        Route::get('/', [ListingController::class, 'show']);
        Route::put('/', [ListingController::class, 'save'])->name('.save');
        Route::post('/sections', [ListingController::class, 'addSection'])->middleware('throttle:30,1')->name('.section'); // 72
        Route::post('/refresh', [ListingController::class, 'refresh'])->middleware('throttle:10,1')->name('.refresh'); // 72
        Route::put('/pin', [ListingController::class, 'pin'])->middleware('throttle:20,1')->name('.pin'); // 74
    });
    // Marketing → Influencers (Sprint 69, Grow and Pro).
    Route::middleware(['entitled:influencer-directory', 'permission:referrals.manage'])->prefix('influencers')->name('tenant.influencers')->group(function (): void {
        Route::get('/', [TenantInfluencersController::class, 'index']);
        Route::post('/nominate', [TenantInfluencersController::class, 'nominate'])->middleware('throttle:10,60,influencer-nominate')->name('.nominate');
        Route::post('/{influencer}/ask', [TenantInfluencersController::class, 'ask'])->whereUlid('influencer')->middleware('throttle:30,60,influencer-ask')->name('.ask');
        Route::post('/requests/{request}/withdraw', [TenantInfluencersController::class, 'withdraw'])->whereUlid('request')->name('.withdraw');
        // 77: paid collaborations
        Route::post('/{influencer}/collaborate', [CollaborationsController::class, 'propose'])->whereUlid('influencer')->middleware('throttle:20,60,collab-propose')->name('.collabs.propose');
        Route::get('/collaborations/paid', [CollaborationsController::class, 'paid'])->middleware('throttle:30,1,collab-paid')->name('.collabs.paid');
        Route::post('/collaborations/{collaboration}/take-counter', [CollaborationsController::class, 'takeCounter'])->whereUlid('collaboration')->name('.collabs.take-counter');
        Route::post('/collaborations/{collaboration}/cancel', [CollaborationsController::class, 'cancel'])->whereUlid('collaboration')->name('.collabs.cancel');
        Route::post('/collaborations/{collaboration}/pay', [CollaborationsController::class, 'pay'])->whereUlid('collaboration')->middleware('throttle:10,1,collab-pay')->name('.collabs.pay');
        Route::post('/collaborations/{collaboration}/approve', [CollaborationsController::class, 'approve'])->whereUlid('collaboration')->name('.collabs.approve');
        Route::post('/collaborations/{collaboration}/changes', [CollaborationsController::class, 'changes'])->whereUlid('collaboration')->name('.collabs.changes');
        Route::post('/collaborations/{collaboration}/problem', [CollaborationsController::class, 'problem'])->whereUlid('collaboration')->name('.collabs.problem');
    });
});

// Sprint 76: a tap on a way to reach a business on Shop Local (sent with navigator.sendBeacon: no session, no CSRF;
// counts only, nothing about who).
Route::domain((string) config('wurk.domains.root'))->withoutMiddleware(['web'])
    ->post('/b/{handle}/tap', [DirectoryController::class, 'tap'])->where('handle', '[a-z0-9-]{2,63}')->middleware('throttle:120,1,shoplocal-tap')->name('marketing.listing.tap');
