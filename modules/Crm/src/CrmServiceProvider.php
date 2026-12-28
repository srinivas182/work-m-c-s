<?php

declare(strict_types=1);

namespace Wurk\Crm;

use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Wurk\Access\Contracts\BranchRestriction;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Crm\Console\FollowUpsCommand;
use Wurk\Crm\Console\LinkExistingCommand;
use Wurk\Crm\Contracts\Audiences;
use Wurk\Crm\Contracts\ContactBook;
use Wurk\Crm\Contracts\CustomerIdentity;
use Wurk\Crm\Contracts\LeadBook;
use Wurk\Crm\Contracts\PurchaseMade;
use Wurk\Crm\Contracts\PurchaseRefunded;
use Wurk\Crm\Contracts\Takings;
use Wurk\Crm\Growth\BirthdayFinder;
use Wurk\Crm\Growth\WinBackFinder;
use Wurk\Crm\Models\Contact;
use Wurk\Crm\Models\Lead;
use Wurk\Crm\Reports\CustomersSection;
use Wurk\Crm\Reports\LeadsSection;
use Wurk\Crm\Search\LeadSearch;
use Wurk\Crm\Support\Birthdays;
use Wurk\Crm\Support\Contacts;
use Wurk\Crm\Support\CrmMenuCounts;
use Wurk\Crm\Support\Leads;
use Wurk\Crm\Support\LeadsGetStarted;
use Wurk\Crm\Support\MarketingAudiences;
use Wurk\Crm\Support\Phone;
use Wurk\Crm\Support\SignedCustomerIdentity;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\AudienceFilters;
use Wurk\Platform\Contracts\AudienceSegments;
use Wurk\Platform\Contracts\BusinessReports;
use Wurk\Platform\Contracts\CannotRestore;
use Wurk\Platform\Contracts\DashboardTrends;
use Wurk\Platform\Contracts\DataExports;
use Wurk\Platform\Contracts\GetStarted;
use Wurk\Platform\Contracts\GlobalSearch;
use Wurk\Platform\Contracts\MenuCounts;
use Wurk\Platform\Contracts\MoneyFinders;
use Wurk\Platform\Contracts\NeedsYouNow;
use Wurk\Platform\Contracts\RecentlyDeleted;
use Wurk\Platform\Modules\ModuleServiceProvider;
use Wurk\Platform\Support\ReportPeriod;
use Wurk\Tenancy\Contracts\TenantContext;

final class CrmServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        parent::register();
        $this->callAfterResolving(MenuCounts::class, fn (MenuCounts $c) => CrmMenuCounts::register($c)); // 129: new leads and customers in the menu
        // 128.2: search across everything — this module's records in the top bar.
        $this->callAfterResolving(GlobalSearch::class, function (GlobalSearch $s): void {
            $s->register('business', 'Leads', 45, fn (string $q, Request $r): array => app(LeadSearch::class)($q, $r));
        });
        $this->callAfterResolving(GetStarted::class, fn (GetStarted $g) => LeadsGetStarted::register($g)); // 128.3: "Get started" on this module's pages
        $this->app->bind(Takings::class, CustomersSection::class);
        $this->app->bind(Audiences::class, MarketingAudiences::class);
        $this->app->bind(CustomerIdentity::class, SignedCustomerIdentity::class);
        $this->app->bind(ContactBook::class, Contacts::class);
        $this->app->bind(LeadBook::class, Leads::class);
    }

    public function boot(): void
    {
        // 142: leads whose follow-up day has come, on Home — the ones the person may see.
        $this->callAfterResolving(NeedsYouNow::class, fn (NeedsYouNow $n) => $n->register('lead_follow_ups', function (): array {
            if (! Gate::allows('leads.view') || ! Route::has('tenant.leads.show')) {
                return [];
            }

            $leads = Lead::query()->whereNull('closed_at')->whereNotNull('follow_up_at')->where('follow_up_at', '<=', now()->endOfDay())->orderBy('follow_up_at')->limit(5)->get();
            $names = Contact::query()->whereIn('id', $leads->pluck('contact_id'))->pluck('name', 'id');

            return $leads
                ->map(fn (Lead $l) => ['id' => 'lead:'.$l->id, 'kind' => __('Follow up'), 'title' => (string) ($names[$l->contact_id] ?? $l->title),
                    'detail' => $l->title.' · '.($l->follow_up_at?->isPast() && ! $l->follow_up_at->isToday() ? __('due :ago', ['ago' => $l->follow_up_at->diffForHumans()]) : __('due today')),
                    'at' => (string) $l->follow_up_at?->toIso8601String(), 'url' => route('tenant.leads.show', $l->id),
                    'actions' => [['label' => __('Open'), 'url' => route('tenant.leads.show', $l->id), 'data' => [], 'tone' => 'primary', 'link' => true]]])
                ->values()->all();
        }));
        // 125.2: new customers day by day on the business's home.
        $this->callAfterResolving(DashboardTrends::class, fn (DashboardTrends $t) => $t->register('crm.new', 30, 'New customers', 'count',
            fn (): bool => app(TenantContext::class)->has() && Gate::allows('contacts.view'),
            fn (CarbonImmutable $from, CarbonImmutable $to): int => Contact::query()->where('created_at', '>=', $from)->where('created_at', '<', $to)->count()));
        parent::boot();
        // Sprint 99: customers in the top bar's search — by name, email or number, as far as this person may see.
        app(GlobalSearch::class)->register('business', 'Customers', 20, function (string $q, Request $request): array {
            if (! Gate::forUser($request->user())->allows('contacts.view')) {
                return [];
            }
            $limit = app(BranchRestriction::class)->branchRestriction((string) $request->user()?->getAuthIdentifier());
            $phone = Phone::normalise($q);
            $context = app(TenantContext::class);

            return Contact::query()->whereNull('merged_into')
                ->when($limit !== null, fn ($b) => $b->whereIn('id', DB::connection($context->connectionName())->table('contact_links')->where('tenant_id', $context->id())->whereIn('branch_id', (array) $limit)->select('contact_id')))
                ->where(fn ($w) => $w->where('name', 'like', '%'.$q.'%')->orWhere('email', 'like', '%'.mb_strtolower($q).'%')
                    ->when($phone !== null && strlen($phone) > 5, fn ($w) => $w->orWhere('phone', 'like', '%'.ltrim((string) $phone, '+').'%')))
                ->orderBy('name')->limit(6)->get()
                ->map(fn (Contact $c) => ['title' => (string) $c->name, 'detail' => $c->phone ?? $c->email, 'href' => route('tenant.contacts.show', ['contact' => $c->id], false)])->all();
        });
        // 89: birthdays this week — a campaign audience, and money waiting for a birthday treat.
        $this->callAfterResolving(MoneyFinders::class, fn (MoneyFinders $f) => $f->register('birthdays',
            fn () => Gate::allows('campaigns.manage') && app(Entitlements::class)->entitled(app(TenantContext::class)->id(), 'marketing') ? app(BirthdayFinder::class)->find() : null));
        $this->callAfterResolving(AudienceSegments::class, fn (AudienceSegments $a) => $a->register('birthdays', 'Birthdays in the next 7 days',
            fn (): ?array => app(Entitlements::class)->entitled(app(TenantContext::class)->id(), 'marketing') && app(Birthdays::class)->any()
                ? array_column(app(Birthdays::class)->upcoming(BirthdayFinder::DAYS), 'id') : null)); // offered once customers have birthdays
        // Sprint 119.1: "Choose who" — by how often they come, how long since, what they've spent and their birthday month.
        $this->callAfterResolving(AudienceFilters::class, function (AudienceFilters $f): void {
            $links = fn () => DB::connection(app(TenantContext::class)->connectionName())->table('contact_links')->where('tenant_id', app(TenantContext::class)->id());
            $f->register('visits', __('Visited at least'), null, fn (string $n): array => $links()->whereIn('source_type', ['booking', 'class', 'order', 'sale'])
                ->groupBy('contact_id')->havingRaw('count(*) >= ?', [max(1, (int) $n)])->pluck('contact_id')->map(fn ($id) => (string) $id)->values()->all(), __('times'));
            $f->register('not_seen', __('Haven’t been back for'), null, fn (string $days): array => $links()->groupBy('contact_id')
                ->havingRaw('max(occurred_at) < ?', [now()->subDays(max(1, (int) $days))->toDateTimeString()])->pluck('contact_id')->map(fn ($id) => (string) $id)->values()->all(), __('days'));
            $f->register('spent', __('Spent at least'), null, function (string $rands) use ($links): array {
                $min = (int) round((float) $rands * 100);
                $out = [];
                foreach ($links()->whereIn('source_type', ['booking', 'class', 'order', 'sale'])->get(['contact_id', 'source_type', 'source_id'])->groupBy('contact_id') as $id => $rows) {
                    $sources = [];
                    foreach ($rows as $r) {
                        $sources[] = [(string) $r->source_type, (string) $r->source_id];
                    }
                    if (app(Takings::class)->paidFor($sources) >= $min) {
                        $out[] = (string) $id;
                    }
                }

                return $out;
            }, 'R');
            $f->register('birthday_month', __('Birthday in'), fn (): array => array_map(fn (int $m) => ['value' => (string) $m, 'label' => CarbonImmutable::parse(sprintf('2000-%02d-01', $m))->translatedFormat('F')], range(1, 12)),
                fn (string $m): array => Contact::query()->where('birth_month', (int) $m)->pluck('id')->map(fn ($id) => (string) $id)->values()->all());
        });
        // 87: money waiting with customers not seen in 60 days — for the people who send campaigns.
        $this->callAfterResolving(MoneyFinders::class, fn (MoneyFinders $f) => $f->register('win_back',
            fn () => Gate::allows('campaigns.manage') && app(Entitlements::class)->entitled(app(TenantContext::class)->id(), 'marketing') ? app(WinBackFinder::class)->find() : null));
        // Recently deleted (16.6c): customers — after 30 days their details are erased, as for a customer's own request.
        $this->callAfterResolving(RecentlyDeleted::class, fn (RecentlyDeleted $d) => $d->register('customers', 'Customers', 'contacts.manage',
            fn (\DateTimeInterface $since) => Contact::onlyTrashed()->whereNull('erased_at')->where('deleted_at', '>', $since)->orderByDesc('deleted_at')->get()
                ->map(fn (Contact $c) => ['id' => $c->id, 'name' => $c->name, 'deleted_at' => $c->deleted_at ?? now()])->all(),
            function (string $id): string {
                $c = Contact::onlyTrashed()->whereNull('erased_at')->whereKey($id)->first() ?? throw new CannotRestore('That customer isn’t in Recently deleted any more.');
                $c->restore();
                $this->app->make(AuditLog::class)->record('contacts.restored', 'contact', $c->id);

                return "{$c->name} is back in your customers, with their history.";
            },
            function (\DateTimeInterface $before): int {
                $ids = Contact::onlyTrashed()->whereNull('erased_at')->where('deleted_at', '<', $before)->pluck('id')->all();
                foreach ($ids as $id) {
                    $this->app->make(Contacts::class)->erase((string) $id);
                }
                Contact::onlyTrashed()->whereIn('id', $ids)->update(['erased_at' => now()]);

                return count($ids);
            },
        ));
        // Your data (16.6): what this module keeps, for the full export.
        $this->callAfterResolving(DataExports::class, function (DataExports $x): void {
            $rows = fn (string $table, string $order) => fn () => DB::connection(app(TenantContext::class)->connectionName())->table($table)
                ->where('tenant_id', app(TenantContext::class)->id())->orderBy($order)->lazy(500)->map(fn ($r) => (array) $r);
            $x->table('customers', 'Customers', 'contacts.view', $rows('contacts', 'created_at'));
            $x->table('customer-history', 'Customer history', 'contacts.view', $rows('contact_links', 'occurred_at'));
        });
        // Reports → Leads (Sprint 15.1b).
        $this->callAfterResolving(BusinessReports::class, function (BusinessReports $r): void {
            $r->register('leads', 400, fn (ReportPeriod $p) => ($p->forOwners || Gate::allows('reports.view'))
                ? app(LeadsSection::class)->build($p) : null);
        });
        // Reports → Customers (Sprint 15.1a), with what each purchase was paid (for lifetime value).
        $this->callAfterResolving(BusinessReports::class, function (BusinessReports $r): void {
            $r->register('customers', 300, fn (ReportPeriod $p) => ($p->forOwners || Gate::allows('reports.view'))
                ? app(CustomersSection::class)->build($p) : null);
        });
        Event::listen(PurchaseMade::class, fn (PurchaseMade $e) => app(CustomersSection::class)->recordPurchase($e->sourceType, $e->sourceId, $e->paidCents, $e->branchId));
        Event::listen(PurchaseRefunded::class, fn (PurchaseRefunded $e) => app(CustomersSection::class)->recordRefund($e->sourceType, $e->sourceId, $e->refundedCents));
        $this->loadViewsFrom($this->modulePath('resources/views'), 'crm');
        if ($this->app->runningInConsole()) {
            $this->commands([LinkExistingCommand::class, FollowUpsCommand::class]);
        }
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('crm:follow-ups')->dailyAt('05:00')->onOneServer()->withoutOverlapping(); // 07:00 in South Africa
        });
    }

    public function menu(): array
    {
        return [
            ['label' => 'All customers', 'route' => 'tenant.contacts', 'icon' => 'users', 'section' => 'Customers', 'permission' => 'contacts.view', 'order' => 300],
            ['label' => 'Leads', 'route' => 'tenant.leads', 'icon' => 'columns', 'section' => 'Customers', 'permission' => 'leads.view', 'order' => 310],
        ];
    }

    public function permissions(): array
    {
        return [
            ['key' => 'contacts.view', 'label' => 'See contacts'],
            ['key' => 'contacts.manage', 'label' => 'Edit, tag, merge and export contacts'],
            ['key' => 'leads.view', 'label' => 'See leads and pipelines'],
            ['key' => 'leads.manage', 'label' => 'Add and move leads; change pipeline stages'],
        ];
    }
}
