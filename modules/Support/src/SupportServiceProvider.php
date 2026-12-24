<?php

declare(strict_types=1);

namespace Wurk\Support;

use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;
use Wurk\Messaging\Events\WurkWhatsAppReceived;
use Wurk\Platform\Contracts\GlobalSearch;
use Wurk\Platform\Contracts\HealthSignals;
use Wurk\Platform\Contracts\SupportSessions;
use Wurk\Platform\Modules\ModuleServiceProvider;
use Wurk\Support\Http\Middleware\GuardSupportSession;
use Wurk\Support\Http\Middleware\ShareSupport;
use Wurk\Support\Jobs\AnswerHelpLine;
use Wurk\Support\Search\TicketSearch;
use Wurk\Support\Support\SupportAccess;
use Wurk\Support\Support\TicketSignal;
use Wurk\Tenancy\Events\TenantEntered;

final class SupportServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        parent::register();
        // 128.2: search across everything — this module's records in the top bar.
        $this->callAfterResolving(GlobalSearch::class, function (GlobalSearch $s): void {
            $s->register('hq', 'Support tickets', 30, fn (string $q, Request $r): array => app(TicketSearch::class)($q, $r));
        });
        // One per request: the answer is asked on every permission check (and never outlives the request in Octane).
        $this->app->scoped(SupportAccess::class);
        $this->app->scoped(SupportSessions::class, fn ($app) => $app->make(SupportAccess::class));
    }

    public function menu(): array
    {
        return [
            ['label' => 'Contact support', 'route' => 'tenant.support', 'icon' => 'life-buoy', 'section' => 'Settings', 'order' => 990],
            ['label' => 'Support access', 'route' => 'tenant.support.access', 'icon' => 'shield-check', 'section' => 'Settings', 'permission' => 'support.access', 'order' => 991],
            ['label' => 'Support inbox', 'route' => 'admin.support', 'icon' => 'life-buoy', 'section' => 'Platform', 'permission' => 'support.manage', 'order' => 55],
            ['label' => 'Support settings', 'route' => 'admin.support.settings', 'icon' => 'settings', 'section' => 'Platform', 'permission' => 'support.manage', 'order' => 56],
        ];
    }

    public function permissions(): array
    {
        return [
            ['key' => 'support.tickets', 'label' => 'See and reply to every support ticket from this business'],
            ['key' => 'support.access', 'label' => 'Let WURK support into the back office (approve, decline, end)'],
            ['key' => 'support.manage', 'label' => 'Answer support tickets from businesses', 'scope' => 'platform'],
        ];
    }

    protected function bootModule(): void
    {
        $this->callAfterResolving(HealthSignals::class, fn (HealthSignals $s) => $s->register('support', fn (string $t) => $this->app->make(TicketSignal::class)($t))); // business health (16.5)
        $this->loadViewsFrom($this->modulePath('resources/views'), 'support');
        $this->app->make(Router::class)->pushMiddlewareToGroup('tenant.back-office', ShareSupport::class);
        $this->app->make(Router::class)->pushMiddlewareToGroup('tenant.back-office', GuardSupportSession::class);
        Event::listen(TenantEntered::class, fn () => $this->app->make(SupportAccess::class)->forget());
        // The WhatsApp help line (25.6): anything to WURK's number that isn't STOP or a reply to the evening summary.
        Event::listen(WurkWhatsAppReceived::class, function (WurkWhatsAppReceived $e): void {
            if (! $e->answered && strtoupper(trim($e->text)) !== 'STOP') {
                AnswerHelpLine::dispatch($e->from, $e->text, $e->mediaId, $e->mediaMime, $e->buttonId);
            }
        });
    }
}
