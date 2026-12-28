<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Wurk\Website\Http\Controllers\Admin\LaunchTimesController;
use Wurk\Website\Http\Controllers\Admin\TemplatePhotosController;
use Wurk\Website\Http\Controllers\Admin\TemplatesController;
use Wurk\Website\Http\Controllers\AiImageController;
use Wurk\Website\Http\Controllers\AiWriterController;
use Wurk\Website\Http\Controllers\AssetsController;
use Wurk\Website\Http\Controllers\BackOfficeLinkController;
use Wurk\Website\Http\Controllers\BlockBoardController;
use Wurk\Website\Http\Controllers\BrandingController;
use Wurk\Website\Http\Controllers\DomainController;
use Wurk\Website\Http\Controllers\DraftController;
use Wurk\Website\Http\Controllers\EasyEditController;
use Wurk\Website\Http\Controllers\EditorController;
use Wurk\Website\Http\Controllers\EnquiriesController;
use Wurk\Website\Http\Controllers\HeadlineTestController;
use Wurk\Website\Http\Controllers\LocalPagesController;
use Wurk\Website\Http\Controllers\MediaController;
use Wurk\Website\Http\Controllers\MenusController;
use Wurk\Website\Http\Controllers\PagesController;
use Wurk\Website\Http\Controllers\PostsController;
use Wurk\Website\Http\Controllers\PreviewController;
use Wurk\Website\Http\Controllers\PublicChatController;
use Wurk\Website\Http\Controllers\PublicSeoController;
use Wurk\Website\Http\Controllers\PublicSiteController;
use Wurk\Website\Http\Controllers\QuoteFormController;
use Wurk\Website\Http\Controllers\SetupTalkController;
use Wurk\Website\Http\Controllers\ShareKitController;
use Wurk\Website\Http\Controllers\TemplatePreviewBookingController;
use Wurk\Website\Http\Controllers\TemplatePreviewController;
use Wurk\Website\Http\Controllers\VideosController;
use Wurk\Website\Http\Controllers\WebsiteChatController;

Route::get('/_blocks', BlockBoardController::class)->name('website.block-board');

// Signup frames it (27.3): WebsiteServiceProvider lets WURK's own pages frame this route.
Route::domain((string) config('wurk.domains.app'))->middleware('throttle:120,1,template-preview')
    ->get('/templates/{template}/preview', TemplatePreviewController::class)->name('website.template-preview');

// 70: booking in a preview works as on a live site, against sample services and times; nothing is stored or sent.
Route::domain((string) config('wurk.domains.app'))->withoutMiddleware(['web'])->middleware('throttle:60,1,template-preview-book')
    ->prefix('templates/{template}/preview/book')->name('website.template-preview.book')->group(function (): void {
        Route::get('/services', [TemplatePreviewBookingController::class, 'services'])->name('.services');
        Route::get('/times', [TemplatePreviewBookingController::class, 'times'])->name('.times');
        Route::post('/', [TemplatePreviewBookingController::class, 'book'])->name('.create');
        Route::get('/tables/times', [TemplatePreviewBookingController::class, 'tableTimes'])->name('.tables.times');
        Route::post('/tables', [TemplatePreviewBookingController::class, 'reserve'])->name('.tables');
        Route::get('/classes', [TemplatePreviewBookingController::class, 'classes'])->name('.classes');
        Route::post('/classes/{class}', [TemplatePreviewBookingController::class, 'joinClass'])->where('class', 'c\d{1,2}')->name('.classes.join');
    });

Route::tenant(function (): void {
    // Your domain (17.3): connecting the business's own domain is a publishing decision.
    Route::middleware(['entitled:website', 'permission:website.publish'])->prefix('website/domain')->name('tenant.website.domain')->group(function (): void {
        Route::get('/', [DomainController::class, 'show']);
        Route::post('/', [DomainController::class, 'store'])->middleware('throttle:10,1,website-domain')->name('.store');
        Route::post('/{domain}/check', [DomainController::class, 'check'])->middleware('throttle:20,1,website-domain-check')->name('.check');
        Route::post('/{domain}/primary', [DomainController::class, 'primary'])->name('.primary');
        Route::delete('/{domain}', [DomainController::class, 'destroy'])->name('.destroy');
    });
    Route::middleware(['entitled:website', 'permission:website.edit'])->prefix('website')->name('tenant.website.')->group(function (): void {
        Route::get('/pages', [PagesController::class, 'index'])->name('pages');
        Route::get('/posts', [PostsController::class, 'index'])->name('posts'); // 32
        Route::post('/posts', [PostsController::class, 'store'])->middleware('throttle:10,10,website-posts')->name('posts.store');
        Route::put('/posts/settings', [PostsController::class, 'settings'])->name('posts.settings');
        Route::post('/pages', [PagesController::class, 'store'])->name('pages.store');
        Route::put('/pages/order', [PagesController::class, 'reorder'])->name('pages.reorder');
        Route::post('/pages/publish-all', [PagesController::class, 'publishAll'])->middleware('throttle:6,1,website-publish-all')->name('pages.publish-all'); // 98
        Route::put('/pages/{page}', [PagesController::class, 'update'])->name('pages.update');
        Route::post('/pages/{page}/home', [PagesController::class, 'home'])->name('pages.home');
        Route::delete('/pages/{page}', [PagesController::class, 'destroy'])->name('pages.destroy');
        Route::post('/pages/{page}/restore', [PagesController::class, 'restore'])->name('pages.restore');
        Route::post('/returns-policy', [PagesController::class, 'returnsPolicy'])->name('returns-policy');
        Route::post('/checklist/{step}', [PagesController::class, 'confirmStep'])->name('checklist.confirm');
        Route::post('/design', [PagesController::class, 'switchDesign'])->middleware('throttle:10,1,website-design')->name('design');
        // Set up by talking (23.1): six questions, typed or spoken, then one confirmed set-up.
        Route::get('/set-up', [SetupTalkController::class, 'show'])->name('setup');
        Route::post('/set-up/answer', [SetupTalkController::class, 'answer'])->middleware('throttle:30,1,website-setup')->name('setup.answer');
        Route::post('/set-up/voice', [SetupTalkController::class, 'voice'])->middleware('throttle:20,1,website-setup-voice')->name('setup.voice');
        Route::post('/set-up/import', [SetupTalkController::class, 'import'])->middleware('throttle:10,1,website-setup-import')->name('setup.import'); // 23.2
        Route::get('/set-up/photo/{n}', [SetupTalkController::class, 'photo'])->whereNumber('n')->middleware('throttle:60,1,website-setup-photo')->name('setup.photo');
        Route::post('/set-up/photos', [SetupTalkController::class, 'photos'])->name('setup.photos');
        Route::post('/set-up/apply', [SetupTalkController::class, 'apply'])->middleware('throttle:5,1,website-setup-apply')->name('setup.apply');
        Route::post('/set-up/restart', [SetupTalkController::class, 'restart'])->name('setup.restart');
        // Share kit (23.3): tagged links, WhatsApp Status images, posters and table cards.
        Route::get('/share', [ShareKitController::class, 'show'])->name('share');
        Route::get('/share/status/{key}', [ShareKitController::class, 'status'])->where('key', '[a-z0-9-]{1,40}')->middleware('throttle:30,1,website-share-status')->name('share.status');
        Route::get('/share/poster', [ShareKitController::class, 'poster'])->middleware('throttle:20,1,website-share-poster')->name('share.poster');

        Route::get('/pages/{page}/edit', EditorController::class)->name('editor');
        // 80: Easy edit (tap the words on the page) and "Check my site".
        Route::get('/easy/{page?}', [EasyEditController::class, 'show'])->whereUlid('page')->name('easy');
        Route::get('/check', [EasyEditController::class, 'check'])->middleware('throttle:30,1,website-check')->name('check');
        // 141: local pages ("Box braids in Soweto").
        Route::get('/local', [LocalPagesController::class, 'show'])->name('local');
        Route::post('/local', [LocalPagesController::class, 'build'])->middleware(['permission:website.publish', 'throttle:6,1,website-local'])->name('local.build');
        Route::delete('/local', [LocalPagesController::class, 'clear'])->middleware('permission:website.publish')->name('local.clear');
        // 137: "Pick a hook" and "Test two headlines".
        Route::get('/headlines', [HeadlineTestController::class, 'show'])->name('headlines');
        Route::post('/headlines', [HeadlineTestController::class, 'start'])->middleware(['permission:website.publish', 'throttle:10,1,website-headlines'])->name('headlines.start');
        Route::post('/headlines/{test}/stop', [HeadlineTestController::class, 'stop'])->middleware('permission:website.publish')->whereUlid('test')->name('headlines.stop');
        Route::post('/headlines/{test}/keep', [HeadlineTestController::class, 'keep'])->middleware(['permission:website.publish', 'throttle:10,1,website-headlines'])->whereUlid('test')->name('headlines.keep');
        Route::get('/pages/{page}/draft', [DraftController::class, 'show'])->name('draft');
        Route::put('/pages/{page}/draft', [DraftController::class, 'save'])->middleware('throttle:120,1,website-draft')->name('draft.save');
        Route::get('/pages/{page}/versions', [DraftController::class, 'versions'])->name('versions');

        Route::get('/media', [MediaController::class, 'index'])->name('media');
        Route::put('/media/{asset}', [MediaController::class, 'update'])->name('media.update');
        Route::delete('/media/{asset}', [MediaController::class, 'destroy'])->name('media.destroy');
        Route::get('/photos', [AssetsController::class, 'index'])->name('photos');
        Route::post('/photos', [AssetsController::class, 'store'])->middleware('throttle:60,1,website-photos')->name('photos.store');
        Route::get('/videos', [VideosController::class, 'index'])->name('videos');
        Route::post('/videos', [VideosController::class, 'store'])->middleware('throttle:10,1,website-videos')->name('videos.store');
        Route::get('/preview', PreviewController::class)->name('preview');
        Route::get('/ai', [AiWriterController::class, 'show'])->name('ai');
        Route::get('/ai/quote', [AiWriterController::class, 'quote'])->name('ai.quote');
        Route::post('/ai/generate', [AiWriterController::class, 'generate'])->middleware('throttle:6,1,ai-generate')->name('ai.generate');
        Route::post('/ai/image', AiImageController::class)->middleware('throttle:10,1,ai-image')->name('ai.image');
        Route::get('/chat', [WebsiteChatController::class, 'designer'])->name('chat');
        Route::put('/chat/settings', [WebsiteChatController::class, 'settings'])->name('chat.settings');
        Route::put('/chat/answers', [WebsiteChatController::class, 'answers'])->name('chat.answers');
        Route::put('/chat/receptionist', [WebsiteChatController::class, 'receptionist'])->name('chat.receptionist'); // 19.4
        Route::post('/chat/try', [WebsiteChatController::class, 'tryIt'])->middleware('throttle:20,1,receptionist-try')->name('chat.try');
        Route::get('/chats', [WebsiteChatController::class, 'chats'])->name('chats');
        Route::put('/chats/ai/{conversation}', [WebsiteChatController::class, 'conversation'])->name('chats.ai'); // 19.4b
        Route::post('/chats/ai/{conversation}/teach', [WebsiteChatController::class, 'teach'])->name('chats.teach');
        Route::post('/chats/ai/{conversation}/reply', [WebsiteChatController::class, 'reply'])->middleware('throttle:60,1,whatsapp-replies')->name('chats.reply'); // 21.2
        Route::post('/chats/ai/{conversation}/suggest', [WebsiteChatController::class, 'suggest'])->middleware('throttle:30,1,receptionist-suggest')->name('chats.suggest'); // 81
        Route::post('/chats/ai/{conversation}/follow-up', [WebsiteChatController::class, 'followUp'])->middleware('throttle:30,1,whatsapp-replies')->name('chats.followup');
        Route::get('/chats/ai/{conversation}/files/{message}', [WebsiteChatController::class, 'file'])->name('chats.file');
        Route::put('/chats/{chat}', [WebsiteChatController::class, 'status'])->name('chats.status');
        Route::get('/enquiries', [EnquiriesController::class, 'index'])->name('enquiries');
        Route::put('/enquiries/settings', [EnquiriesController::class, 'settings'])->name('enquiries.settings');
        Route::put('/enquiries/fast-reply', [EnquiriesController::class, 'fastReply'])->name('enquiries.fast-reply'); // 138
        Route::get('/enquiries/{enquiry}/files/{file}', [EnquiriesController::class, 'file'])->middleware('throttle:60,1,enquiry-files')->name('enquiries.file');
        Route::put('/enquiries/{enquiry}', [EnquiriesController::class, 'status'])->name('enquiries.status');
        Route::get('/menus', [MenusController::class, 'show'])->name('menus');
        Route::put('/menus', [MenusController::class, 'update'])->name('menus.update');
        Route::get('/branding', [BrandingController::class, 'show'])->name('branding');
        Route::put('/branding', [BrandingController::class, 'update'])->name('branding.update');

        Route::middleware('permission:website.publish')->group(function (): void {
            Route::post('/pages/{page}/publish', [DraftController::class, 'publish'])->name('publish');
            Route::post('/pages/{page}/unpublish', [DraftController::class, 'unpublish'])->name('unpublish');
            Route::post('/pages/{page}/schedule', [DraftController::class, 'schedule'])->name('schedule'); // 81: publish later
            Route::post('/pages/{page}/versions/{version}/restore', [DraftController::class, 'restore'])->name('versions.restore');
        });
    });
});

Route::domain((string) config('wurk.domains.admin'))->middleware(['auth', 'staff'])->prefix('templates')->name('admin.templates')->group(function (): void {
    Route::get('/', [TemplatesController::class, 'index']);
    Route::post('/', [TemplatesController::class, 'store'])->name('.store');
    Route::put('/categories/{category}', [TemplatesController::class, 'updateCategory'])->name('.category');
    Route::get('/{template}', [TemplatesController::class, 'show'])->name('.show');
    Route::put('/{template}', [TemplatesController::class, 'update'])->name('.update');
    Route::post('/{template}/publish', [TemplatesController::class, 'publish'])->name('.publish');
    Route::post('/{template}/retire', [TemplatesController::class, 'retire'])->name('.retire');
    Route::get('/{template}/preview', [TemplatesController::class, 'preview'])->name('.preview');
    Route::get('/{template}/versions', [TemplatesController::class, 'versions'])->name('.versions');
    Route::post('/{template}/versions/{version}/restore', [TemplatesController::class, 'restoreVersion'])->name('.versions.restore');
    Route::put('/{template}/booking', [TemplatesController::class, 'saveBooking'])->name('.booking'); // 70: sample booking setup
    Route::get('/{template}/photos', [TemplatesController::class, 'photos'])->name('.photos');
    Route::post('/{template}/photos', [TemplatesController::class, 'uploadPhoto'])->middleware('throttle:60,1,template-photos')->name('.photos.store');
    Route::post('/{template}/demo-photos/{slot}', [TemplatePhotosController::class, 'store'])->middleware('throttle:30,1,template-demo-photos')->name('.demo-photos.store');
    Route::delete('/{template}/demo-photos/{slot}', [TemplatePhotosController::class, 'destroy'])->name('.demo-photos.destroy');
    Route::get('/{template}/pages/{page}/edit', [TemplatesController::class, 'editPage'])->name('.pages.edit');
    Route::put('/{template}/pages/{page}/draft', [TemplatesController::class, 'saveDraft'])->middleware('throttle:120,1,template-draft')->name('.pages.draft');
});

// Public quote forms: no session or CSRF (nothing signed in to protect); hidden field,
// per-visitor limit and a daily cap per business guard against spam.
Route::domain((string) config('wurk.domains.app'))->withoutMiddleware(['web'])
    ->middleware('throttle:quote-form')
    ->post('/forms/{handle}/quote', QuoteFormController::class)->name('website.forms.quote');

Route::domain((string) config('wurk.domains.admin'))->middleware(['auth', 'staff'])
    ->get('/launch-times', LaunchTimesController::class)->name('admin.launch-times');

// Public websites: {handle}.{root} (e.g. glow-salon.wurk.co.za; *.wurk.test in development and tests).
Route::domain('{handle}.'.config('wurk.domains.root'))->withoutMiddleware(['web'])->group(function (): void {
    // The quote form on the business's own address (same protections as the app-domain route: no session
    // or CSRF, a hidden spam field, a per-visitor limit and a daily cap per business).
    Route::post('/forms/quote', QuoteFormController::class)->middleware('throttle:quote-form')->name('website.public.quote');
    // The chatbot's answers (only when switched on); per business and visitor.
    Route::get('/chat', [PublicChatController::class, 'config'])->middleware('throttle:chat')->name('website.public.chat');
    Route::post('/chat/handoff', [PublicChatController::class, 'handoff'])->middleware('throttle:chat-handoff')->name('website.public.chat.handoff');
    Route::post('/chat/message', [PublicChatController::class, 'message'])->middleware('throttle:chat-ai')->name('website.public.chat.message'); // 19.2
    Route::post('/chat/voice', [PublicChatController::class, 'voice'])->middleware('throttle:chat-ai')->name('website.public.chat.voice'); // 75: tap the mic and speak
    Route::post('/chat/tap', [PublicChatController::class, 'tap'])->middleware('throttle:chat')->name('website.public.chat.tap');
    Route::get('/robots.txt', PublicSeoController::class)->defaults('type', 'robots')->name('website.public.robots');
    Route::get('/sitemap.xml', PublicSeoController::class)->defaults('type', 'sitemap')->name('website.public.sitemap');
    Route::get('/llms.txt', PublicSeoController::class)->defaults('type', 'llms')->name('website.public.llms');
    // IndexNow (28.4): the key search engines fetch to check WURK's pings for this site.
    Route::get('/{key}.txt', [PublicSeoController::class, 'indexNowKey'])->where('key', '[a-f0-9]{32}')->name('website.public.indexnow');
    // Sprint 96: owners and staff only need their website's address — /admin takes them to the back office (signing
    // in there first if needed). Customers' own sign-in is /account. Also on a business's own domain.
    Route::get('/admin', BackOfficeLinkController::class)->middleware('throttle:60,1,website-admin-link')->name('website.public.admin');
    Route::get('/', PublicSiteController::class)->name('website.public.home');
    // A fallback, so more specific routes on business subdomains always win.
    Route::fallback(PublicSiteController::class)->name('website.public.page');
});
