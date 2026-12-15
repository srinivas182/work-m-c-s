<?php

declare(strict_types=1);

namespace Wurk\Loyalty;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Wurk\Crm\Contracts\PurchaseMade;
use Wurk\Loyalty\Support\Loyalty;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\LoyaltyCards;
use Wurk\Platform\Contracts\RetentionTools;
use Wurk\Platform\Modules\ModuleServiceProvider;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Loyalty (Sprint 26.5): stamp cards on WhatsApp — stamped after each paid visit, order or sale, with one reward per
 * full card, offered at the next booking or checkout and used once.
 */
final class LoyaltyServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(LoyaltyCards::class, Loyalty::class);
    }

    protected function bootModule(): void
    {
        // Sprint 121.1: on "Bring customers back".
        $this->callAfterResolving(RetentionTools::class, fn (RetentionTools $r) => $r->register('loyalty', 10, [
            'title' => __('Loyalty card'), 'why' => __('A stamp for each visit or order, and a reward when the card is full — customers come back to finish it.'),
            'url' => fn (): ?string => Route::has('tenant.loyalty') ? route('tenant.loyalty') : null, 'on' => fn (): bool => app(Loyalty::class)->settings()['on'],
            'applies' => fn (): bool => app(Entitlements::class)->entitled(app(TenantContext::class)->id(), 'loyalty'),
            'suggest' => fn (?string $industry): bool => in_array($industry, ['salon-beauty', 'barbershop', 'spa-wellness', 'car-wash', 'hospitality', 'catering', 'spaza-grocery', 'fitness'], true)]));
        Event::listen(PurchaseMade::class, function (PurchaseMade $e): void {
            $loyalty = app(Loyalty::class);
            if (($line = $loyalty->purchased($e->sourceType, $e->sourceId, $e->paidCents)) !== null) {
                $loyalty->tell($e->sourceType, $e->sourceId, $line);
            }
        });
    }

    public function permissions(): array
    {
        return [['key' => 'loyalty.manage', 'label' => 'Loyalty card: the reward, stamps and what counts']];
    }

    /**
     * @return list<array{label: string, route: string, icon?: string, section?: string, permission?: string, entitlement?: string, order?: int}>
     */
    public function menu(): array
    {
        return [['label' => 'Loyalty card', 'route' => 'tenant.loyalty', 'icon' => 'gift', 'section' => 'Customers', 'permission' => 'loyalty.manage', 'entitlement' => 'loyalty', 'order' => 335]];
    }
}
