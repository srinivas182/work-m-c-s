<?php

declare(strict_types=1);

namespace Wurk\Campaigns;

use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Wurk\Campaigns\Assistant\CreateCouponTool;
use Wurk\Campaigns\Assistant\DraftCampaignTool;
use Wurk\Campaigns\Console\RunJourneysCommand;
use Wurk\Campaigns\Console\SendDueCommand;
use Wurk\Campaigns\Listeners\FinishCampaignReview;
use Wurk\Campaigns\Support\CampaignResults;
use Wurk\Campaigns\Support\CouponBook;
use Wurk\Campaigns\Support\Journeys;
use Wurk\Payments\Contracts\Coupons;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\AssistantTools;
use Wurk\Platform\Contracts\CannotRestore;
use Wurk\Platform\Contracts\DataExports;
use Wurk\Platform\Contracts\RecentlyDeleted;
use Wurk\Platform\Contracts\RetentionTools;
use Wurk\Platform\Contracts\WurkResults;
use Wurk\Platform\Modules\ModuleServiceProvider;
use Wurk\Security\Events\TrustFlagResolved;
use Wurk\Tenancy\Contracts\TenantContext;

final class CampaignsServiceProvider extends ModuleServiceProvider
{
    public function menu(): array
    {
        return [
            ['label' => 'Campaigns', 'route' => 'tenant.campaigns', 'icon' => 'message-circle', 'section' => 'Customers', 'permission' => 'campaigns.manage', 'entitlement' => 'marketing', 'order' => 340],
            ['label' => 'Coupons', 'route' => 'tenant.coupons', 'icon' => 'tag', 'section' => 'Customers', 'permission' => 'campaigns.manage', 'entitlement' => 'marketing|shop', 'order' => 345],
        ];
    }

    public function permissions(): array
    {
        return [['key' => 'campaigns.manage', 'label' => 'Send email and SMS campaigns to customers', 'scope' => 'business']];
    }

    public function register(): void
    {
        parent::register();
        $this->app->bind(Coupons::class, CouponBook::class); // the real coupon book (15.3b)
    }

    protected function bootModule(): void
    {
        Event::listen(TrustFlagResolved::class, FinishCampaignReview::class); // 130: WURK's check of a first big campaign
        // Sprint 121.1: on "Bring customers back".
        $this->callAfterResolving(RetentionTools::class, fn (RetentionTools $r) => $r->register('journeys', 5, [
            'title' => __('Automatic journeys'), 'why' => __('Win back customers who stopped coming, remind them when they’re due, and send a birthday treat — by itself, each morning.'),
            'url' => fn (): ?string => Route::has('tenant.campaigns') ? route('tenant.campaigns') : null,
            'on' => fn (): bool => collect(app(Journeys::class)->all())->contains('on', true),
            'result' => fn (): ?string => ($n = (int) collect(app(Journeys::class)->all())->sum('reached')) > 0 ? trans_choice('{1} :count customer reached|[2,*] :count customers reached', $n, ['count' => $n]) : null,
            'applies' => fn (): bool => app(Entitlements::class)->entitled(app(TenantContext::class)->id(), 'marketing'), 'suggest' => fn (?string $industry): bool => true,
            'step' => __('Then, each morning: “Time to rebook” when they’re due, “We miss you” after 60 days away, and a birthday treat'), // 145
            'enable' => function (?string $by): bool {
                if (! Gate::allows('campaigns.manage')) {
                    return false;
                }
                app(Journeys::class)->enableAll();

                return true;
            }]));
        // Recently deleted (16.6b): draft campaigns.
        $this->callAfterResolving(RecentlyDeleted::class, function (RecentlyDeleted $d): void {
            $table = fn () => DB::connection(app(TenantContext::class)->connectionName())->table('campaigns')->where('tenant_id', app(TenantContext::class)->id());
            $d->register('campaigns', 'Campaign drafts', 'campaigns.manage',
                fn (\DateTimeInterface $since) => $table()->where('deleted_at', '>', $since)->orderByDesc('deleted_at')->get(['id', 'name', 'deleted_at'])
                    ->map(fn ($c) => ['id' => (string) $c->id, 'name' => (string) $c->name, 'deleted_at' => CarbonImmutable::parse((string) $c->deleted_at)])->all(),
                function (string $id) use ($table): string {
                    $c = $table()->where('id', $id)->whereNotNull('deleted_at')->first() ?? throw new CannotRestore('That draft isn’t in Recently deleted any more.');
                    $table()->where('id', $id)->update(['deleted_at' => null, 'updated_at' => now()]);

                    return "Draft “{$c->name}” is back in Campaigns.";
                },
                fn (\DateTimeInterface $before) => $table()->whereNotNull('deleted_at')->where('deleted_at', '<', $before)->where('status', 'draft')->delete(),
            );
        });
        // Your data (16.6): what this module keeps, for the full export.
        $this->callAfterResolving(DataExports::class, function (DataExports $x): void {
            $rows = fn (string $table, string $order) => fn () => DB::connection(app(TenantContext::class)->connectionName())->table($table)
                ->where('tenant_id', app(TenantContext::class)->id())->orderBy($order)->lazy(500)->map(fn ($r) => (array) $r);
            $x->table('campaigns', 'Campaigns', 'campaigns.manage', $rows('campaigns', 'created_at'));
            $x->table('coupons', 'Coupons', 'campaigns.manage', $rows('coupons', 'created_at'));
        });
        $this->loadViewsFrom($this->modulePath('resources/views'), 'campaigns');
        if ($this->app->runningInConsole()) {
            $this->commands([SendDueCommand::class, RunJourneysCommand::class]);
        }
        $this->callAfterResolving(AssistantTools::class, function (AssistantTools $t): void {
            $t->register(CreateCouponTool::class);
            $t->register(DraftCampaignTool::class);
        });
        $this->callAfterResolving(Schedule::class, fn (Schedule $s) => $s->command('campaigns:send-due')->everyFiveMinutes()->onOneServer()->withoutOverlapping());
        // Sprint 119.4: what WURK brought — customers campaigns and journeys brought back (money is already counted with the bookings and orders).
        $this->callAfterResolving(WurkResults::class, fn (WurkResults $r) => $r->register('campaigns', function (CarbonImmutable $from, CarbonImmutable $to): array {
            if (! app(Entitlements::class)->entitled(app(TenantContext::class)->id(), 'marketing')) {
                return [];
            }

            return [['label' => __('Customers your campaigns brought back'), 'count' => app(CampaignResults::class)->between($from, $to)['back'], 'cents' => 0]];
        }));
        $this->callAfterResolving(Schedule::class, fn (Schedule $s) => $s->command('campaigns:journeys')->dailyAt('09:10')->timezone('Africa/Johannesburg')->onOneServer()->withoutOverlapping()); // 119.3
    }
}
