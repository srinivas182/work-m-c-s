<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Wurk\Marketing\Http\Controllers\Admin\GuidesController;
use Wurk\Marketing\Http\Controllers\Admin\SiteController;
use Wurk\Marketing\Http\Controllers\MarketingController;
use Wurk\Marketing\Http\Controllers\SeoController;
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
    Route::get('/accessibility', [MarketingController::class, 'accessibility'])->name('marketing.accessibility'); // 18.5b
    // Being found (28.4).
    Route::get('/robots.txt', [SeoController::class, 'robots'])->name('marketing.robots');
    Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('marketing.sitemap');
    Route::get('/llms.txt', [SeoController::class, 'llms'])->name('marketing.llms');
    Route::get('/{key}.txt', [SeoController::class, 'indexNowKey'])->where('key', '[a-f0-9]{32}')->name('marketing.indexnow');
    // A page for every industry (29.1): wurk.co.za/salons, /mechanics, …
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

// Admin → Guides (Sprint 32).
Route::domain((string) config('wurk.domains.admin'))->middleware(['auth', 'staff', 'permission:site.manage'])->prefix('guides')->name('admin.guides')->group(function (): void {
    Route::get('/', [GuidesController::class, 'index']);
    Route::put('/settings', [GuidesController::class, 'settings'])->name('.settings');
    Route::post('/', [GuidesController::class, 'write'])->middleware('throttle:10,10,guides-write')->name('.write');
    Route::put('/{guide}', [GuidesController::class, 'update'])->whereUlid('guide')->name('.update');
    Route::post('/{guide}/publish', [GuidesController::class, 'publish'])->whereUlid('guide')->name('.publish');
    Route::post('/{guide}/reject', [GuidesController::class, 'reject'])->whereUlid('guide')->name('.reject');
});
