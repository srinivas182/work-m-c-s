<?php

declare(strict_types=1);

namespace Wurk\Website;

use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Wurk\Crm\Contracts\ContactBook;
use Wurk\Crm\Contracts\ContactRemembered;
use Wurk\Crm\Contracts\ContactsBackfillRequested;
use Wurk\Jobs\Events\JobsSwitchedOn;
use Wurk\Messaging\Contracts\MessageTemplates;
use Wurk\Messaging\Events\WhatsAppContactsSynced;
use Wurk\Messaging\Events\WhatsAppEchoed;
use Wurk\Messaging\Events\WhatsAppHistorySynced;
use Wurk\Messaging\Events\WhatsAppReceived;
use Wurk\Messaging\Events\WhatsAppSent;
use Wurk\Messaging\Events\WhatsAppStatusChanged;
use Wurk\Payments\Contracts\PaymentMethodsChanged;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Plans\Contracts\UsageMeter;
use Wurk\Platform\Contracts\AssistantTools;
use Wurk\Platform\Contracts\BusinessFacts;
use Wurk\Platform\Contracts\BusinessReports;
use Wurk\Platform\Contracts\BusinessSetup;
use Wurk\Platform\Contracts\DataExports;
use Wurk\Platform\Contracts\HealthSignals;
use Wurk\Platform\Contracts\MenuCounts;
use Wurk\Platform\Contracts\NeedsYouNow;
use Wurk\Platform\Contracts\OwnerDigest;
use Wurk\Platform\Contracts\ProfileSections;
use Wurk\Platform\Contracts\PublicBrand;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Platform\Contracts\ReadySteps;
use Wurk\Platform\Contracts\RecentlyDeleted;
use Wurk\Platform\Contracts\SitePhotos;
use Wurk\Platform\Contracts\SitePhotoUploads;
use Wurk\Platform\Contracts\TodayList;
use Wurk\Platform\Contracts\WurkResults;
use Wurk\Platform\Events\BadgeChanged;
use Wurk\Platform\Events\ReviewsChanged;
use Wurk\Platform\Modules\ModuleServiceProvider;
use Wurk\Platform\Support\Framing;
use Wurk\Platform\Support\ReportPeriod;
use Wurk\Tenancy\Contracts\CustomDomains;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Events\CustomDomainChanged;
use Wurk\Website\Analytics\AssistantSection;
use Wurk\Website\Analytics\SiteVisits;
use Wurk\Website\Analytics\WebsiteSection;
use Wurk\Website\Assistant\AddWebsitePageTool;
use Wurk\Website\Assistant\ChangeWebsiteTool;
use Wurk\Website\Assistant\ReviewPageTool;
use Wurk\Website\Assistant\WhatsAppPhotos;
use Wurk\Website\Assistant\WritePostTool;
use Wurk\Website\Console\DemoSitesCommand;
use Wurk\Website\Console\DescribePhotosCommand;
use Wurk\Website\Console\ExpireFormFilesCommand;
use Wurk\Website\Console\FooterLinksCommand;
use Wurk\Website\Console\HeadlineTestsCommand;
use Wurk\Website\Console\ImportTemplatePhotosCommand;
use Wurk\Website\Console\InstallTemplatesCommand;
use Wurk\Website\Console\PublishScheduledCommand;
use Wurk\Website\Console\RenderProductsCommand;
use Wurk\Website\Console\RerenderDatedPagesCommand;
use Wurk\Website\Console\RetireSampleClaimsCommand;
use Wurk\Website\Console\SeedCategoriesCommand;
use Wurk\Website\Console\SeedSampleTemplatesCommand;
use Wurk\Website\Console\SweepConversationsCommand;
use Wurk\Website\Console\WritePostsCommand;
use Wurk\Website\Contracts\CatalogChanged;
use Wurk\Website\Contracts\MediaLibrary;
use Wurk\Website\Contracts\ProductCatalog;
use Wurk\Website\Contracts\SampleSites;
use Wurk\Website\Contracts\ShopPage;
use Wurk\Website\Contracts\SiteAudience;
use Wurk\Website\Contracts\SiteLaunches;
use Wurk\Website\Contracts\SiteTemplates;
use Wurk\Website\Digest\ChatsDigest;
use Wurk\Website\Digest\ChatsResults;
use Wurk\Website\Http\Middleware\ScanUploads;
use Wurk\Website\Jobs\RenderPublishedPage;
use Wurk\Website\Listeners\MakeShopPage;
use Wurk\Website\Listeners\RerenderAllPages;
use Wurk\Website\Listeners\RerenderReviewPages;
use Wurk\Website\Listeners\RerenderShopPages;
use Wurk\Website\Models\ChatHandoff;
use Wurk\Website\Models\Enquiry;
use Wurk\Website\Models\Page;
use Wurk\Website\Models\ReceptionistConversation;
use Wurk\Website\Models\Site;
use Wurk\Website\Models\SiteAsset;
use Wurk\Website\Setup\WebsiteSetupStep;
use Wurk\Website\Support\Branding;
use Wurk\Website\Support\ChatBot;
use Wurk\Website\Support\CoexistenceSync;
use Wurk\Website\Support\DesignSampleSites;
use Wurk\Website\Support\DomainNotices;
use Wurk\Website\Support\EloquentSiteTemplates;
use Wurk\Website\Support\FastReply;
use Wurk\Website\Support\FooterLinks;
use Wurk\Website\Support\HeadlineTests;
use Wurk\Website\Support\LaunchChecklist;
use Wurk\Website\Support\LaunchSignal;
use Wurk\Website\Support\MediaPhotos;
use Wurk\Website\Support\NoProductCatalog;
use Wurk\Website\Support\PageRenderer;
use Wurk\Website\Support\Pages;
use Wurk\Website\Support\SiteAssets;
use Wurk\Website\Support\SiteBrand;
use Wurk\Website\Support\SiteBuilder;
use Wurk\Website\Support\SiteFacts;
use Wurk\Website\Support\SiteLaunchLookup;
use Wurk\Website\Support\SiteMediaLibrary;
use Wurk\Website\Support\StorageMeter;
use Wurk\Website\Support\Templates;
use Wurk\Website\Support\TemplateSwitcher;
use Wurk\Website\Support\Uploads\ClamdScanner;
use Wurk\Website\Support\Uploads\UnscannedTestScanner;
use Wurk\Website\Support\Uploads\VirusScanner;
use Wurk\Website\Support\WebsiteProfileSections;
use Wurk\Website\Support\WebsiteShopPage;
use Wurk\Website\Support\WhatsAppChats;

final class WebsiteServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ShopPage::class, WebsiteShopPage::class); // 116.1
        $this->app->bind(BusinessFacts::class, SiteFacts::class); // 31: compared with the Google listing
        $this->app->bind(PublicBrand::class, SiteBrand::class); // 125.6: customers' pages wear the business's look
        $this->app->bind(SitePhotos::class, MediaPhotos::class); // 33: photos for social posts
        $this->app->bind(SitePhotoUploads::class, WhatsAppPhotos::class); // 88: a photo sent to WURK's WhatsApp number
        $this->callAfterResolving(MessageTemplates::class, fn (MessageTemplates $t) => $t->define('reply.received', ChatBot::AUTO_REPLY)); // Settings → Messages to customers
        // CLAMAV_HOST=off: a test server without ClamAV releases files unscanned — never in production (VPS test server).
        $this->app->bind(VirusScanner::class, fn ($app) => config('wurk.clamav.host') === 'off' && ! $app->environment('production')
            ? new UnscannedTestScanner : new ClamdScanner);
        $this->app->tag([StorageMeter::class], UsageMeter::TAG);
        $this->mergeConfigFrom($this->modulePath('config/website.php'), 'website');
        $this->app->singleton(Branding::class);
        $this->app->scoped(Pages::class);
        $this->app->scoped(SiteAssets::class);
        $this->app->singleton(Templates::class);
        $this->app->scoped(SiteBuilder::class);
        $this->app->scoped(TemplateSwitcher::class);
        $this->app->scoped(PageRenderer::class);
        $this->app->scoped(SiteTemplates::class, EloquentSiteTemplates::class);
        $this->app->bind(SiteLaunches::class, SiteLaunchLookup::class); // 23.4
        $this->app->bind(SiteAudience::class, SiteVisits::class); // 66: visitors while the website is paused
        $this->app->bind(SampleSites::class, DesignSampleSites::class); // 67: the directory's sample businesses
        $this->app->bind(ProfileSections::class, WebsiteProfileSections::class); // 72: where a Shop Local profile is edited
    }

    /**
     * @return list<string|array<string, string>>
     */
    public function permissions(): array
    {
        return [
            ['key' => 'website.edit', 'label' => 'Edit website pages, menus and branding'],
            ['key' => 'website.publish', 'label' => 'Publish website changes'],
            ['key' => 'templates.manage', 'label' => 'Manage website categories and templates', 'scope' => 'platform'],
        ];
    }

    /**
     * @return list<array{label: string, route: string, icon?: string, section?: string, permission?: string, entitlement?: string, order?: int}>
     */
    public function menu(): array
    {
        return [
            ['label' => 'Set up by talking', 'route' => 'tenant.website.setup', 'icon' => 'mic', 'section' => 'Website', 'permission' => 'website.edit', 'entitlement' => 'website', 'order' => 99],
            ['label' => 'Local pages', 'route' => 'tenant.website.local', 'icon' => 'map-pin', 'section' => 'Website', 'permission' => 'website.edit', 'entitlement' => 'website', 'order' => 100], // 141
            ['label' => 'Share your website', 'route' => 'tenant.website.share', 'icon' => 'share-2', 'section' => 'Website', 'permission' => 'website.edit', 'entitlement' => 'website', 'order' => 101],
            ['label' => 'Blog posts', 'route' => 'tenant.website.posts', 'icon' => 'newspaper', 'section' => 'Website', 'permission' => 'website.edit', 'entitlement' => 'website', 'order' => 100], // 32
            ['label' => 'Pages', 'route' => 'tenant.website.pages', 'icon' => 'globe', 'section' => 'Website', 'permission' => 'website.edit', 'entitlement' => 'website', 'order' => 100],
            ['label' => 'Your domain', 'route' => 'tenant.website.domain', 'icon' => 'link', 'section' => 'Website', 'permission' => 'website.publish', 'entitlement' => 'website', 'order' => 103],
            ['label' => 'Colours & logo', 'route' => 'tenant.website.branding', 'icon' => 'palette', 'section' => 'Website', 'permission' => 'website.edit', 'entitlement' => 'website', 'order' => 102],
            ['label' => 'Time to launch', 'route' => 'admin.launch-times', 'icon' => 'clock', 'section' => 'Platform', 'permission' => 'tenants.view', 'order' => 61],
            ['label' => 'Templates', 'route' => 'admin.templates', 'icon' => 'layout-template', 'section' => 'Platform', 'permission' => 'templates.manage', 'order' => 60],
            ['label' => 'Write with AI', 'route' => 'tenant.website.ai', 'icon' => 'sparkles', 'section' => 'Website', 'permission' => 'website.edit', 'entitlement' => 'website', 'order' => 102],
            ['label' => 'Photos & files', 'route' => 'tenant.website.media', 'icon' => 'image', 'section' => 'Website', 'permission' => 'website.edit', 'entitlement' => 'website', 'order' => 104],
            ['label' => 'Enquiries', 'route' => 'tenant.website.enquiries', 'icon' => 'inbox', 'section' => 'Website', 'permission' => 'website.edit', 'entitlement' => 'website', 'order' => 103],
            ['label' => 'Chat settings', 'route' => 'tenant.website.chat', 'icon' => 'message-circle', 'section' => 'Website', 'permission' => 'website.edit', 'entitlement' => 'website', 'order' => 104],
            ['label' => 'Chat inbox', 'route' => 'tenant.website.chats', 'icon' => 'message-circle', 'section' => 'Customers', 'permission' => 'website.edit', 'entitlement' => 'website', 'order' => 320],
            ['label' => 'Website menu', 'route' => 'tenant.website.menus', 'icon' => 'menu', 'section' => 'Website', 'permission' => 'website.edit', 'entitlement' => 'website', 'order' => 101],
        ];
    }

    protected function bootModule(): void
    {
        // 131: unread enquiries and chats waiting for a person, beside their menu items.
        $this->callAfterResolving(MenuCounts::class, function (MenuCounts $c): void {
            $c->register('tenant.website.enquiries', fn (): int => Enquiry::query()->where('status', 'new')->count());
            $c->register('tenant.website.chats', fn (): int => ChatHandoff::query()->where('status', 'new')->count());
        });
        // Dec 2026 security: every file uploaded anywhere in WURK's back offices is virus-checked first.
        $this->app->make(Router::class)->pushMiddlewareToGroup('web', ScanUploads::class);
        Framing::allowRoute('website.template-preview'); // signup's live preview of a design (27.3)
        $this->callAfterResolving(OwnerDigest::class, fn (OwnerDigest $d) => $d->register(ChatsDigest::class)); // the owner's evening WhatsApp summary (21.6)
        $this->callAfterResolving(BusinessSetup::class, fn (BusinessSetup $s) => $s->register(WebsiteSetupStep::class)); // set up by talking (23.1)
        $this->callAfterResolving(AssistantTools::class, function (AssistantTools $t): void { // 79: change the website by talking
            $t->register(ChangeWebsiteTool::class);
            $t->register(AddWebsitePageTool::class);
            $t->register(WritePostTool::class); // 81
            $t->register(ReviewPageTool::class); // 83
        });
        // Recently deleted (16.6b): pages.
        $this->callAfterResolving(RecentlyDeleted::class, fn (RecentlyDeleted $d) => $d->register('pages', 'Website pages', 'website.edit',
            fn (\DateTimeInterface $since) => Page::onlyTrashed()->where('deleted_at', '>', $since)->orderByDesc('deleted_at')->get()
                ->map(fn (Page $p) => ['id' => $p->id, 'name' => $p->title, 'deleted_at' => $p->deleted_at ?? now()])->all(),
            function (string $id): string {
                $page = $this->app->make(Pages::class)->restoreDeleted($id);

                return "Page “{$page->title}” restored.";
            },
            fn (\DateTimeInterface $before) => $this->app->make(Pages::class)->purgeDeleted($before),
        ));
        // Your data (16.6): what this module keeps, for the full export.
        $this->callAfterResolving(DataExports::class, function (DataExports $x): void {
            $rows = fn (string $table, string $order) => fn () => DB::connection(app(TenantContext::class)->connectionName())->table($table)
                ->where('tenant_id', app(TenantContext::class)->id())->orderBy($order)->lazy(500)->map(fn ($r) => (array) $r);
            $x->table('pages', 'Website pages', 'website.edit', $rows('pages', 'position'));
            // Photos, at their largest size.
            $x->files('photos', 'Website photos', 'website.edit', fn () => SiteAsset::query()->orderBy('created_at')->lazy(200)->map(function (SiteAsset $a): array {
                $variants = $a->variants;
                krsort($variants);
                $path = (string) reset($variants);

                return ['path' => $a->id.'-'.Str::slug(pathinfo($a->name, PATHINFO_FILENAME)).'.'.(pathinfo($path, PATHINFO_EXTENSION) ?: 'jpg'),
                    'contents' => fn () => (string) Storage::disk((string) config('wurk.site_assets_disk'))->get($path)];
            }));
        });
        $this->callAfterResolving(HealthSignals::class, fn (HealthSignals $s) => $s->register('website', fn (string $t) => $this->app->make(LaunchSignal::class)($t))); // business health (16.5)
        // Website analytics (Sprint 15.2): an order or booking made on the public site is credited to where the visitor came from.
        // WhatsApp conversations in Chats (21.2): the webhook dispatches these inside the business's context.
        // 26.2: a chat handed to a person buzzes the phones of the people who answer chats.
        $waiting = function (ReceptionistConversation $c): void {
            if ($c->status === 'waiting') {
                app(PushNotifications::class)->notify('chat', 'A chat is waiting for you', trim(($c->name ?: 'A customer').' · '.($c->channel === 'whatsapp' ? 'WhatsApp' : 'Website chat')),
                    route('tenant.website.chats', ['open' => $c->id]), 'website.edit');
            }
        };
        ReceptionistConversation::created($waiting);
        // Home's "Needs you now" (26.3): chats waiting longer than 15 minutes, and demo photos still on the site.
        $this->callAfterResolving(NeedsYouNow::class, fn (NeedsYouNow $n) => $n->register('website', function (): array {
            if (! Gate::allows('website.edit') || ! app(Entitlements::class)->entitled(app(TenantContext::class)->id(), 'website')) {
                return [];
            }
            $items = array_values(ReceptionistConversation::query()->where('status', 'waiting')->where('last_message_at', '<=', now()->subMinutes(15))->orderByDesc('last_message_at')->limit(5)->get()
                ->map(fn (ReceptionistConversation $c) => ['id' => 'chat:'.$c->id, 'kind' => __('Chat waiting'), 'title' => $c->name ?: __('A customer'),
                    'detail' => __('Waiting since :time', ['time' => $c->last_message_at->diffForHumans()]), 'at' => $c->last_message_at->toIso8601String(),
                    'url' => route('tenant.website.chats', ['open' => $c->id]), 'actions' => [['label' => __('Answer'), 'url' => route('tenant.website.chats', ['open' => $c->id]), 'data' => [], 'tone' => 'primary', 'link' => true]]])->all());
            // 138: website enquiries nobody has opened after the owner's chosen minutes — answer while they're still keen.
            $wait = app(FastReply::class)->settings()['minutes'];
            foreach (Enquiry::query()->where('status', 'new')->where('created_at', '<=', now()->subMinutes($wait))->latest('created_at')->limit(5)->get() as $e) {
                $open = route('tenant.website.enquiries', ['open' => $e->id]);
                $items[] = ['id' => 'enquiry:'.$e->id, 'kind' => __('Enquiry waiting'), 'title' => $e->name,
                    'detail' => __('Waiting since :time', ['time' => $e->created_at->diffForHumans()]).($e->service !== null ? ' · '.$e->service : ''), 'at' => $e->created_at->toIso8601String(),
                    'url' => $open, 'actions' => [['label' => __('Answer'), 'url' => $open, 'data' => [], 'tone' => 'primary', 'link' => true]]];
            }
            $photos = collect(app(LaunchChecklist::class)->steps())->firstWhere('key', 'photos');
            if (is_array($photos) && ! $photos['done'] && Page::query()->exists()) {
                $items[] = ['id' => 'photos', 'kind' => __('Website'), 'title' => (string) $photos['label'], 'detail' => __('Customers trust real photos of your business.'),
                    'at' => now()->subYear()->toIso8601String(), // not urgent: after everything else
                    'url' => (string) $photos['href'], 'actions' => [['label' => __('Replace them'), 'url' => (string) $photos['href'], 'data' => [], 'tone' => 'secondary', 'link' => true]]];
            }

            return $items;
        }));
        // Today (26.2): chats waiting for a person, for the people who answer them.
        $this->callAfterResolving(TodayList::class, fn (TodayList $t) => $t->register('chats', 200, function (string $identityId): ?array {
            $user = Auth::getProvider()->retrieveById($identityId);
            if ($user === null || ! Gate::forUser($user)->allows('website.edit')
                || ! app(Entitlements::class)->entitled(app(TenantContext::class)->id(), 'website')) {
                return null;
            }
            $chats = ReceptionistConversation::query()->whereIn('status', ['waiting', 'person'])->orderByDesc('last_message_at')->limit(10)->get();
            $url = route('tenant.website.chats');

            return ['title' => __('Chats waiting for you'), 'empty' => __('No chats waiting.'), 'link' => ['label' => __('All chats'), 'url' => $url],
                'items' => array_values($chats->map(fn (ReceptionistConversation $c) => ['id' => $c->id, 'title' => $c->name ?: __('A customer'),
                    'detail' => ($c->channel === 'whatsapp' ? 'WhatsApp' : __('Website chat')).' · '.$c->last_message_at->diffForHumans(), 'time' => null,
                    'badge' => $c->status === 'waiting' ? __('Waiting') : null, 'url' => route('tenant.website.chats', ['open' => $c->id]), 'actions' => []])->all())];
        }));
        ReceptionistConversation::updated(fn (ReceptionistConversation $c) => $c->wasChanged('status') ? $waiting($c) : null);
        // 85: chats the AI receptionist answered count towards what WURK did; a new business puts its site live with real photos.
        $this->callAfterResolving(WurkResults::class, fn (WurkResults $r) => $r->register('chats',
            fn (CarbonImmutable $from, CarbonImmutable $to) => app(Entitlements::class)->entitled(app(TenantContext::class)->id(), 'website') ? app(ChatsResults::class)->between($from, $to) : []));
        // Sprint 115.1: the website's part of "Get your business ready" — what a customer needs before the site goes out.
        $this->callAfterResolving(ReadySteps::class, function (ReadySteps $r): void {
            $website = fn (): bool => app(Entitlements::class)->entitled(app(TenantContext::class)->id(), 'website');
            $step = fn (string $key): array => (array) (collect(app(LaunchChecklist::class)->steps())->firstWhere('key', $key) ?? []);
            $r->register('site_contact', 10, ['group' => __('Your website'), 'title' => __('Add how customers reach you'),
                'why' => __('Your phone, WhatsApp or email on your site, so customers can ask before they book or buy.'),
                'applies' => $website, 'done' => fn (): bool => (bool) ($step('contact')['done'] ?? false), 'url' => fn (): string => (string) ($step('contact')['href'] ?? route('tenant.website.pages'))]);
            $r->register('site_hours', 12, ['group' => __('Your website'), 'title' => __('Check your opening hours'),
                'why' => __('Sample hours came with your design. Customers come — and book — only when you’re really open.'),
                'applies' => $website, 'done' => fn (): bool => (bool) ($step('hours')['done'] ?? false), 'url' => fn (): string => (string) ($step('hours')['href'] ?? route('tenant.website.pages'))]);
            $r->register('site_photos', 14, ['group' => __('Your website'), 'title' => __('Use photos of your real work'),
                'why' => __('Customers trust real photos of you, your team and your work far more than design photos.'),
                'ask' => __('Put my own photos on my home page instead of the design photos.'),
                'applies' => $website, 'done' => fn (): bool => (bool) ($step('photos')['done'] ?? false), 'url' => fn (): string => (string) ($step('photos')['href'] ?? route('tenant.website.pages'))]);
            $r->register('site_publish', 16, ['group' => __('Your website'), 'title' => __('Put your website live'),
                'why' => __('Until it’s live, customers can’t find you, book or buy. You can keep editing afterwards.'),
                'applies' => $website, 'done' => fn (): bool => (bool) ($step('publish')['done'] ?? false), 'url' => fn (): string => route('tenant.website.pages')]);
        });
        // 17.3: the owner hears when their domain starts working, stops pointing at WURK, or is let go unused.
        Event::listen(CustomDomainChanged::class, fn (CustomDomainChanged $e) => app(DomainNotices::class)->changed($e));
        Event::listen(WhatsAppReceived::class, fn (WhatsAppReceived $e) => app(WhatsAppChats::class)->received($e));
        Event::listen(WhatsAppStatusChanged::class, fn (WhatsAppStatusChanged $e) => app(WhatsAppChats::class)->status($e));
        Event::listen(WhatsAppSent::class, fn (WhatsAppSent $e) => app(WhatsAppChats::class)->sent($e)); // 21.5
        // 88: coexistence — the owner's replies from the WhatsApp Business app, its contacts and past chats.
        Event::listen(WhatsAppEchoed::class, fn (WhatsAppEchoed $e) => app(CoexistenceSync::class)->echoed($e));
        Event::listen(WhatsAppContactsSynced::class, fn (WhatsAppContactsSynced $e) => app(CoexistenceSync::class)->contacts($e));
        Event::listen(WhatsAppHistorySynced::class, fn (WhatsAppHistorySynced $e) => app(CoexistenceSync::class)->history($e));
        Event::listen(ContactRemembered::class, function (ContactRemembered $e): void {
            $host = strtolower(request()->getHost());
            $root = strtolower((string) config('wurk.domains.root'));
            $ownDomain = is_string(request()->attributes->get(CustomDomains::REQUEST_HOST)); // 73: the visitor stays on the business's own domain
            if ($ownDomain || str_ends_with($host, '.'.$root) && ! in_array($host, [strtolower((string) config('wurk.domains.app')), strtolower((string) config('wurk.domains.admin'))], true)) {
                app(SiteVisits::class)->convert(request(), $e->sourceType, $e->sourceId);
                app(HeadlineTests::class)->recordLead(request()); // 137: counted for the headline this visitor saw
            }
        });
        $this->callAfterResolving(BusinessReports::class, function (BusinessReports $r): void {
            $r->register('website', 500, fn (ReportPeriod $p) => ($p->forOwners || Gate::allows('reports.view'))
                && app(Entitlements::class)->entitled(app(TenantContext::class)->id(), 'website')
                ? app(WebsiteSection::class)->build($p) : null);
            // Reports → Website chat assistant (19.4b).
            $r->register('website.assistant', 510, fn (ReportPeriod $p) => ($p->forOwners || Gate::allows('reports.view'))
                && app(Entitlements::class)->entitled(app(TenantContext::class)->id(), 'website')
                ? app(AssistantSection::class)->build($p) : null);
        });
        $this->app->bindIf(ProductCatalog::class, NoProductCatalog::class); // Shop provides the real one
        $this->app->bind(MediaLibrary::class, SiteMediaLibrary::class);
        $this->app->bind(MediaLibrary::class, SiteMediaLibrary::class);
        Event::listen(CatalogChanged::class, RerenderShopPages::class);
        Event::listen(CatalogChanged::class, MakeShopPage::class); // 116.1: the Shop page appears with the first product
        // Sprint 107: once customers can pay, product pages get Add to cart (they kept "Ask about this product").
        Event::listen(PaymentMethodsChanged::class, fn (PaymentMethodsChanged $e) => RerenderShopPages::dispatchFor($e->tenantId));
        // Sprint 112: jobs switched on — "Track my job" in the footer, and the pages re-rendered with it.
        Event::listen(JobsSwitchedOn::class, function (JobsSwitchedOn $e): void {
            $site = Site::query()->first(); // saved in the business, so its own site
            if ($site !== null && app(FooterLinks::class)->add($site)) {
                foreach (Page::query()->whereNotNull('published_version_id')->pluck('published_version_id') as $version) {
                    RenderPublishedPage::dispatch($e->tenantId, (string) $version);
                }
            }
        });
        Event::listen(ReviewsChanged::class, RerenderReviewPages::class); // 25.3b
        Event::listen(BadgeChanged::class, RerenderAllPages::class); // 25.4
        Event::listen(ContactsBackfillRequested::class, function (): void { // past enquiries → contacts (the 12.1 release step)
            $book = app(ContactBook::class);
            Enquiry::query()->orderBy('id')->chunk(500, function ($rows) use ($book): void {
                foreach ($rows as $e) {
                    $contact = $book->remember($e->name, $e->phone, $e->email, 'form', $e->id, null, $e->service !== null ? 'Quote request: '.$e->service : 'Website enquiry');
                    if ($e->contact_id === null) {
                        $e->update(['contact_id' => $contact]);
                    }
                }
            });
        });
        // Quote forms: per business AND visitor (see the Bookings limiters for why).
        // The chatbot: per business AND visitor (never one counter across businesses).
        RateLimiter::for('chat', fn (Request $r) => Limit::perMinute(60)->by('chat|'.(string) $r->route('handle').'|'.$r->ip()));
        RateLimiter::for('chat-handoff', fn (Request $r) => Limit::perMinutes(10, 5)->by('chat-handoff|'.(string) $r->route('handle').'|'.$r->ip()));
        // The AI receptionist (19.2): a person types, at most about one message every 3 seconds.
        RateLimiter::for('chat-ai', fn (Request $r) => Limit::perMinute(20)->by('chat-ai|'.(string) $r->route('handle').'|'.$r->ip()));
        RateLimiter::for('quote-form', fn (Request $r) => Limit::perMinutes(10, 10)->by('quote-form|'.(string) $r->route('handle').'|'.$r->ip()));
        // Dated content (promotions, expiring specials) refreshed just after midnight.
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('website:describe-photos')->dailyAt('02:20')->onOneServer()->withoutOverlapping(); // 82
            $schedule->command('website:publish-scheduled')->everyFiveMinutes()->onOneServer()->withoutOverlapping(); // 81
            $schedule->command('website:headline-tests')->dailyAt('07:10')->timezone('Africa/Johannesburg')->onOneServer()->withoutOverlapping(); // 137
            $schedule->command('website:render-products')->weeklyOn(1, '03:40')->onOneServer()->withoutOverlapping(); // 89: often bought together
            $schedule->command('website:write-posts')->weeklyOn(1, '06:20')->timezone('Africa/Johannesburg')->onOneServer()->withoutOverlapping(); // 32
            $schedule->command('website:rerender-dated')->dailyAt('00:05')->timezone('Africa/Johannesburg')->onOneServer()->withoutOverlapping();
            $schedule->command('website:expire-form-files')->dailyAt('03:15')->onOneServer()->withoutOverlapping();
            $schedule->command('website:sweep-conversations')->dailyAt('03:25')->onOneServer()->withoutOverlapping(); // 19.2
        });
        $this->loadViewsFrom($this->modulePath('resources/views'), 'website');
        if ($this->app->runningInConsole()) {
            $this->commands([ExpireFormFilesCommand::class, WritePostsCommand::class, PublishScheduledCommand::class, HeadlineTestsCommand::class, RenderProductsCommand::class, FooterLinksCommand::class, RetireSampleClaimsCommand::class, DescribePhotosCommand::class,
                SweepConversationsCommand::class, SeedCategoriesCommand::class, SeedSampleTemplatesCommand::class, InstallTemplatesCommand::class, ImportTemplatePhotosCommand::class, RerenderDatedPagesCommand::class, DemoSitesCommand::class]);
        }
    }
}
