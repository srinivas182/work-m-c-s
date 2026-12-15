<?php

declare(strict_types=1);

namespace Wurk\Regulars;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Wurk\Payments\Contracts\BusinessPaymentReceived;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\RetentionTools;
use Wurk\Platform\Modules\ModuleServiceProvider;
use Wurk\Regulars\Console\RegularsDailyCommand;
use Wurk\Regulars\Models\Member;
use Wurk\Regulars\Models\MemberPlan;
use Wurk\Regulars\Models\RegularsSettings;
use Wurk\Regulars\Support\Regulars;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/** Regular income (Sprint 36). */
final class RegularsServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();
        $this->loadViewsFrom($this->modulePath('resources/views'), 'regulars');
        // Sprint 121.1: on "Bring customers back".
        $this->callAfterResolving(RetentionTools::class, fn (RetentionTools $r) => $r->register('regulars', 20, [
            'title' => __('Memberships & vouchers'), 'why' => __('A monthly membership keeps regulars booked in; gift vouchers bring their friends.'),
            'url' => fn (): ?string => Route::has('tenant.regulars') ? route('tenant.regulars') : null,
            'on' => fn (): bool => MemberPlan::query()->where('active', true)->exists() || (bool) (RegularsSettings::query()->first()->vouchers_on ?? false),
            'result' => fn (): ?string => ($n = Member::query()->where('status', 'active')->count()) > 0 ? trans_choice('{1} :count active member|[2,*] :count active members', $n, ['count' => $n]) : null,
            'applies' => fn (): bool => app(Entitlements::class)->entitled(app(TenantContext::class)->id(), 'memberships'),
            'suggest' => fn (?string $industry): bool => in_array($industry, ['fitness', 'salon-beauty', 'barbershop', 'spa-wellness', 'car-wash'], true)]));
        // The provider's notification is only a hint: Regulars::confirm() asks the provider before acting.
        Event::listen(BusinessPaymentReceived::class, function (BusinessPaymentReceived $e): void {
            if (! str_starts_with($e->reference, 'gv_') && ! str_starts_with($e->reference, 'mp_')) {
                return;
            }
            $tenant = $this->app->make(TenantDirectory::class)->find($e->tenantId);
            if ($tenant !== null) {
                $this->app->make(TenantContext::class)->run($tenant, fn () => $this->app->make(Regulars::class)->confirm($e->reference));
            }
        });
        $this->callAfterResolving(Schedule::class, fn (Schedule $s) => $s->command('regulars:daily')->dailyAt('08:15')->timezone('Africa/Johannesburg')->onOneServer()->withoutOverlapping());
        if ($this->app->runningInConsole()) {
            $this->commands([RegularsDailyCommand::class]);
        }
    }

    public function permissions(): array
    {
        return [['key' => 'regulars.manage', 'label' => 'Memberships, packs and gift vouchers']];
    }

    /**
     * @return list<array{label: string, route: string, icon?: string, section?: string, permission?: string, entitlement?: string, order?: int}>
     */
    public function menu(): array
    {
        return [['label' => 'Memberships & vouchers', 'route' => 'tenant.regulars', 'icon' => 'gift', 'section' => 'Customers', 'permission' => 'regulars.manage', 'entitlement' => 'memberships', 'order' => 452]];
    }
}
