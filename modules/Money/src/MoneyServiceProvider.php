<?php

declare(strict_types=1);

namespace Wurk\Money;

use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Wurk\Crm\Contracts\Takings;
use Wurk\Messaging\Contracts\MessageTemplates;
use Wurk\Messaging\Events\WhatsAppReceived;
use Wurk\Messaging\Events\WurkWhatsAppReceived;
use Wurk\Money\Assistant\AddExpenseTool;
use Wurk\Money\Assistant\ProfitTool;
use Wurk\Money\Assistant\SendInvoiceTool;
use Wurk\Money\Assistant\WhatsAppSlips;
use Wurk\Money\Console\DeadlineRemindersCommand;
use Wurk\Money\Console\RemindInvoicesCommand;
use Wurk\Money\Console\WeeklySummariesCommand;
use Wurk\Money\Growth\QuotesFinder;
use Wurk\Money\Models\Invoice;
use Wurk\Money\Search\InvoiceSearch;
use Wurk\Money\Support\Invoices;
use Wurk\Money\Support\MoneyBook;
use Wurk\Money\Support\MoneyGetStarted;
use Wurk\Money\Support\MoneyJobInvoices;
use Wurk\Money\Support\WeeklySummary;
use Wurk\Payments\Contracts\BusinessPaymentReceived;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\AssistantTools;
use Wurk\Platform\Contracts\BusinessReports;
use Wurk\Platform\Contracts\DashboardTiles;
use Wurk\Platform\Contracts\DashboardTrends;
use Wurk\Platform\Contracts\ExpenseSlips;
use Wurk\Platform\Contracts\GetStarted;
use Wurk\Platform\Contracts\GlobalSearch;
use Wurk\Platform\Contracts\JobInvoices;
use Wurk\Platform\Contracts\MenuCounts;
use Wurk\Platform\Contracts\MoneyFinders;
use Wurk\Platform\Contracts\MoneyOwed;
use Wurk\Platform\Contracts\NeedsYouNow;
use Wurk\Platform\Modules\ModuleServiceProvider;
use Wurk\Platform\Money\Money;
use Wurk\Platform\Support\ReportPeriod;
use Wurk\Tenancy\Contracts\TenantContext;

final class MoneyServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        // 131: sent invoices past their due date.
        $this->callAfterResolving(MenuCounts::class, fn (MenuCounts $c) => $c->register('tenant.money.owed', fn (): int => Invoice::query()
            ->where('status', 'sent')->where('due_on', '<', now()->toDateString())->count()));
        // 128.2: search across everything — this module's records in the top bar.
        $this->callAfterResolving(GlobalSearch::class, function (GlobalSearch $s): void {
            $s->register('business', 'Invoices', 35, fn (string $q, Request $r): array => app(InvoiceSearch::class)($q, $r));
        });
        $this->callAfterResolving(GetStarted::class, fn (GetStarted $g) => MoneyGetStarted::register($g)); // 128.3: "Get started" on this module's pages
        // 125.2: takings day by day on the business's home, for those who see the money.
        $this->callAfterResolving(DashboardTrends::class, fn (DashboardTrends $t) => $t->register('money.took', 10, 'Takings', 'money',
            fn (): bool => app(TenantContext::class)->has() && Gate::allows('money.manage') && app(Entitlements::class)->entitled(app(TenantContext::class)->id(), 'money'),
            fn (CarbonImmutable $from, CarbonImmutable $to): int => app(Takings::class)->net($from, $to, null)));
        parent::boot();
        $this->app->bind(JobInvoices::class, MoneyJobInvoices::class); // 103: a job becomes an invoice
        $this->app->bind(ExpenseSlips::class, WhatsAppSlips::class); // 88: a till slip sent to WURK's WhatsApp number
        // 87: money waiting in unanswered quotes and overdue invoices.
        $this->callAfterResolving(MoneyFinders::class, function (MoneyFinders $f): void {
            $on = fn (): bool => Gate::allows('money.manage') && app(Entitlements::class)->entitled(app(TenantContext::class)->id(), 'money');
            $f->register('quotes', fn () => $on() ? app(QuotesFinder::class)->quotes() : null);
            $f->register('overdue', fn () => $on() ? app(QuotesFinder::class)->overdue() : null);
        });
        $this->callAfterResolving(AssistantTools::class, function (AssistantTools $t): void { // 86: run the money by voice
            $t->register(SendInvoiceTool::class);
            $t->register(AddExpenseTool::class);
            $t->register(ProfitTool::class);
        });
        $this->loadViewsFrom($this->modulePath('resources/views'), 'money');
        // Who owes me (23.5a): invoices sent and not yet paid.
        // Home's "Needs you now" (26.3): what customers owe, with "Paid: cash" right there when it can be settled in person.
        $this->callAfterResolving(MessageTemplates::class, fn (MessageTemplates $t) => $t->define('money.receipt', Invoices::RECEIPT)); // 144
        $this->callAfterResolving(NeedsYouNow::class, fn (NeedsYouNow $n) => $n->register('owed', function (): array {
            if (! Gate::allows('money.manage')) {
                return [];
            }
            $base = '/'.app(TenantContext::class)->current()->handle();

            return array_map(fn (array $o) => ['id' => $o['key'], 'kind' => __('Owed to you'), 'title' => $o['customer'].' · '.Money::format((int) $o['amount_cents']),
                'detail' => $o['title'].($o['due'] !== null && $o['due'] < now()->toDateString() ? ' · '.__('overdue') : ''), 'at' => $o['since'].'T00:00:00Z', 'url' => $base.$o['link'],
                'actions' => isset($o['settle']) ? [['label' => __('Paid: cash'), 'url' => $base.$o['settle'], 'data' => ['how' => 'cash', 'to' => 'paid'], 'tone' => 'secondary']] : []],
                array_slice(app(MoneyOwed::class)->all(), 0, 8));
        }));
        $this->callAfterResolving(MoneyOwed::class, fn (MoneyOwed $o) => $o->register('money', fn () => Invoice::query()->where('status', 'sent')->orderBy('due_on')->get()
            ->map(fn (Invoice $i) => ['key' => 'invoice:'.$i->id, 'kind' => 'invoice', 'title' => 'Invoice '.$i->label(), 'customer' => $i->customer_name,
                'phone' => $i->customer_phone, 'email' => $i->customer_email, 'amount_cents' => $i->total_cents, 'since' => $i->issued_on->toDateString(),
                'due' => $i->due_on->toDateString(), 'link' => '/money/owed#invoice-'.$i->id, 'settle' => '/money/invoices/'.$i->id.'/paid'])->values()->all()));
        // Paid by link: confirmed with the provider before it counts.
        Event::listen(BusinessPaymentReceived::class, fn (BusinessPaymentReceived $e) => str_starts_with($e->reference, 'inv_') ? $this->app->make(Invoices::class)->confirm($e->reference) : null);
        // A customer replying STOP to a payment reminder on the business's WhatsApp.
        Event::listen(WhatsAppReceived::class, fn (WhatsAppReceived $e) => strtoupper(trim($e->text)) === 'STOP' ? $this->app->make(Invoices::class)->stop('+'.ltrim($e->from, '+')) : null);
        // An owner's STOP to the Monday summary on WURK's number (23.5b).
        Event::listen(WurkWhatsAppReceived::class, fn (WurkWhatsAppReceived $e) => strtoupper(trim($e->text)) === 'STOP' ? WeeklySummary::stop($e->from) : null);
        // Profit in plain words, in Reports and on Home (23.5b).
        $this->callAfterResolving(BusinessReports::class, fn (BusinessReports $r) => $r->register('money.profit', 650, function (ReportPeriod $p): ?array {
            if (! $p->forOwners && ! Gate::allows('money.manage')) {
                return null;
            }
            $now = app(MoneyBook::class)->profit($p->from, $p->to);
            $before = app(MoneyBook::class)->profit($p->previousFrom(), $p->previousTo());

            return ['title' => 'Profit', 'metrics' => [
                ['label' => 'Took', 'value' => $now['took'], 'previous' => $before['took'], 'format' => 'money'],
                ['label' => 'Spent', 'value' => $now['spent'], 'previous' => $before['spent'], 'format' => 'money'],
                ['label' => 'Made (about)', 'value' => $now['made'], 'previous' => $before['made'], 'format' => 'money'],
            ], 'chart' => null, 'rows' => null, 'extra' => null,
                'highlights' => ['You took '.MoneyBook::rand($now['took']).', spent '.MoneyBook::rand($now['spent']).', so you made about '.MoneyBook::rand($now['made']).'.'],
                'note' => 'Spent is the expenses added in Money → Expenses.'];
        }));
        $this->callAfterResolving(DashboardTiles::class, fn (DashboardTiles $t) => $t->register('money.profit', 400, function (): ?array {
            $context = app(TenantContext::class);
            if (! $context->has() || ! Gate::allows('money.manage')) {
                return null;
            }
            $month = CarbonImmutable::now($context->current()->timezone())->startOfMonth();
            $p = app(MoneyBook::class)->profit($month->utc(), $month->addMonth()->utc());

            return ['label' => 'This month', 'value' => 'Made about '.MoneyBook::rand($p['made']), 'hint' => 'Took '.MoneyBook::rand($p['took']).', spent '.MoneyBook::rand($p['spent']),
                'href' => route('tenant.money.expenses', ['tenant' => $context->current()->handle()])];
        }));
        $this->callAfterResolving(Schedule::class, function (Schedule $s): void {
            $s->command('money:remind-invoices')->dailyAt('09:00')->timezone('Africa/Johannesburg')->onOneServer()->withoutOverlapping();
            $s->command('money:deadlines')->dailyAt('07:40')->timezone('Africa/Johannesburg')->onOneServer()->withoutOverlapping(); // 37
            $s->command('money:weekly-summaries')->weeklyOn(1, '08:20')->timezone('Africa/Johannesburg')->onOneServer()->withoutOverlapping();
        });
        if ($this->app->runningInConsole()) {
            $this->commands([RemindInvoicesCommand::class, WeeklySummariesCommand::class, DeadlineRemindersCommand::class]);
        }
    }

    public function menu(): array
    {
        return [
            ['label' => 'Who owes me', 'route' => 'tenant.money.owed', 'icon' => 'hand-coins', 'section' => 'Money', 'permission' => 'money.manage', 'entitlement' => 'money', 'order' => 650],
            ['label' => 'Cash-up', 'route' => 'tenant.money.cash-up', 'icon' => 'wallet', 'section' => 'Money', 'permission' => 'money.cashup', 'entitlement' => 'money', 'order' => 651],
            ['label' => 'Tax and deadlines', 'route' => 'tenant.money.paperwork', 'icon' => 'calendar', 'section' => 'Money', 'permission' => 'money.manage', 'entitlement' => 'money', 'order' => 653], // 37
            ['label' => 'Expenses and profit', 'route' => 'tenant.money.expenses', 'icon' => 'receipt', 'section' => 'Money', 'permission' => 'money.manage', 'entitlement' => 'money', 'order' => 652],
        ];
    }

    public function permissions(): array
    {
        return [
            ['key' => 'money.manage', 'label' => 'Money: who owes me, invoices, expenses and profit'],
            ['key' => 'money.cashup', 'label' => 'Count the till at the end of the day (cash-up)'],
        ];
    }
}
