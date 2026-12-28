<?php

declare(strict_types=1);

namespace Wurk\Reviews;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Wurk\Messaging\Events\WhatsAppReceived;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\MenuCounts;
use Wurk\Platform\Contracts\NeedsYouNow;
use Wurk\Platform\Contracts\PublicReviews;
use Wurk\Platform\Contracts\RetentionTools;
use Wurk\Platform\Modules\ModuleServiceProvider;
use Wurk\Reviews\Console\AskForReviewsCommand;
use Wurk\Reviews\Console\GoogleSyncCommand;
use Wurk\Reviews\Models\Review;
use Wurk\Reviews\Support\Reviews;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Reviews (Sprint 25.3): after a visit or an order one message asks "How was it?". Everyone who answers is offered
 * the same Google link and a private word with the owner — no gating. Reviews show on the site in date order.
 */
final class ReviewsServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PublicReviews::class, Reviews::class); // the website's Reviews block (25.3b)
    }

    public function boot(): void
    {
        parent::boot();
        // 131: recent reviews still waiting for a reply.
        $this->callAfterResolving(MenuCounts::class, fn (MenuCounts $c) => $c->register('tenant.reviews', fn (): int => Review::query()
            ->whereNull('replied_at')->where('created_at', '>', now()->subDays(30))->count()));
        $this->loadViewsFrom($this->modulePath('resources/views'), 'reviews');
        // 142: reviews waiting for a reply on Home — the unhappy ones first, while a quick answer can still win them back.
        $this->callAfterResolving(NeedsYouNow::class, fn (NeedsYouNow $n) => $n->register('reviews', function (): array {
            if (! Gate::allows('reviews.manage') || ! app(Entitlements::class)->entitled(app(TenantContext::class)->id(), 'reviews') || ! Route::has('tenant.reviews')) {
                return [];
            }

            return Review::query()->whereNull('replied_at')->whereNull('hidden_at')->where('created_at', '>', now()->subDays(30))
                ->orderBy('rating')->latest('created_at')->limit(3)->get()
                ->map(fn (Review $r) => ['id' => 'review:'.$r->id, 'kind' => __('Review to answer'),
                    'title' => __(':name gave you :stars★', ['name' => $r->name, 'stars' => $r->rating]),
                    'detail' => $r->rating <= 3 ? __('Reply kindly and offer to make it right — others read how you answer.') : __('Say thank you — it shows new customers you care.'),
                    'at' => $r->rating <= 3 ? now()->toIso8601String() : $r->created_at->toIso8601String(), // unhappy customers at the top
                    'url' => route('tenant.reviews'), 'actions' => [['label' => __('Reply'), 'url' => route('tenant.reviews'), 'data' => [], 'tone' => 'primary', 'link' => true]]])
                ->values()->all();
        }));
        // Sprint 121.1: on "Bring customers back".
        $this->callAfterResolving(RetentionTools::class, fn (RetentionTools $r) => $r->register('reviews', 30, [
            'title' => __('Review requests'), 'why' => __('After each visit WURK asks happy customers for a review — good reviews bring new customers and remind old ones.'),
            'url' => fn (): ?string => Route::has('tenant.reviews') ? route('tenant.reviews') : null, 'on' => fn (): bool => app(Reviews::class)->settings()['requests_on'],
            'result' => fn (): ?string => ($n = Review::query()->count()) > 0 ? trans_choice('{1} :count review|[2,*] :count reviews', $n, ['count' => $n]) : null,
            'applies' => fn (): bool => app(Entitlements::class)->entitled(app(TenantContext::class)->id(), 'reviews'), 'suggest' => fn (?string $industry): bool => true,
            'step' => __('2 to 26 hours after each visit: “How was it?” — happy customers go to your Google page, unhappy ones tell you privately'), // 145
            'enable' => function (?string $by): bool {
                if (! Gate::allows('reviews.manage')) {
                    return false;
                }
                app(Reviews::class)->saveSettings(true, app(Reviews::class)->settings()['google_url'], $by);

                return true;
            }]));
        // STOP to the business's WhatsApp number: no more review requests to that customer.
        Event::listen(WhatsAppReceived::class, fn (WhatsAppReceived $e) => strtoupper(trim($e->text)) === 'STOP' ? $this->app->make(Reviews::class)->stop('+'.ltrim($e->from, '+')) : null);
        $this->callAfterResolving(Schedule::class, function (Schedule $s): void {
            $s->command('reviews:ask')->hourlyAt(20)->onOneServer()->withoutOverlapping();
            $s->command('reviews:google-sync')->hourlyAt(35)->onOneServer()->withoutOverlapping(); // 31
        });
        if ($this->app->runningInConsole()) {
            $this->commands([AskForReviewsCommand::class, GoogleSyncCommand::class]);
        }
    }

    public function permissions(): array
    {
        return [['key' => 'reviews.manage', 'label' => 'Reviews: read, reply and settings']];
    }

    /**
     * @return list<array{label: string, route: string, icon?: string, section?: string, permission?: string, entitlement?: string, order?: int}>
     */
    public function menu(): array
    {
        return [
            ['label' => 'Reviews', 'route' => 'tenant.reviews', 'icon' => 'star', 'section' => 'Customers', 'permission' => 'reviews.manage', 'entitlement' => 'reviews', 'order' => 430],
            ['label' => 'Google profile', 'route' => 'tenant.google', 'icon' => 'map-pin', 'section' => 'Customers', 'permission' => 'reviews.manage', 'entitlement' => 'reviews', 'order' => 435], // 31
        ];
    }
}
