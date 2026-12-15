<?php

declare(strict_types=1);

namespace Wurk\Growth;

use Illuminate\Console\Scheduling\Schedule;
use Wurk\Growth\Assistant\MoneyFindersTool;
use Wurk\Growth\Console\BriefCommand;
use Wurk\Growth\Console\CoachCommand;
use Wurk\Growth\Support\DailyBrief;
use Wurk\Growth\Support\MonthlyValue;
use Wurk\Growth\Support\ReadyChecklist;
use Wurk\Platform\Contracts\AssistantTools;
use Wurk\Platform\Contracts\HouseRules;
use Wurk\Platform\Contracts\QuickWins;
use Wurk\Platform\Contracts\ReadySteps;
use Wurk\Platform\Contracts\TodayList;
use Wurk\Platform\Modules\ModuleServiceProvider;

/** Growth (Sprint 39): funding, the weekly coach and prices near you. */
final class GrowthServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();
        $this->loadViewsFrom($this->modulePath('resources/views'), 'growth');
        $this->callAfterResolving(Schedule::class, function (Schedule $s): void {
            $s->command('growth:coach')->hourlyAt(5)->onOneServer()->withoutOverlapping();
            $s->command('growth:brief')->everyFifteenMinutes()->onOneServer()->withoutOverlapping(); // 85
        });
        if ($this->app->runningInConsole()) {
            $this->commands([CoachCommand::class, BriefCommand::class]);
        }
        // Sprint 115.1: the owner's skips of optional "Get your business ready" steps are kept here.
        $this->callAfterResolving(ReadySteps::class, fn (ReadySteps $r) => $r->skipsFrom(fn (): array => app(ReadyChecklist::class)->skipped()));
        // Sprint 85: Today opens with the brief (the day ahead, or how it went), the first week's quick wins, and what WURK brought.
        $this->callAfterResolving(TodayList::class, function (TodayList $t): void {
            $t->register('brief', 5, fn (string $identityId) => app(DailyBrief::class)->section($identityId));
            $t->register('ready', 6, fn (string $identityId) => app(ReadyChecklist::class)->section($identityId)); // 115.1
            $t->register('month_value', 7, fn (string $identityId) => app(MonthlyValue::class)->section($identityId)); // 121.2
            $t->register('quick_wins', 8, fn (string $identityId) => app(DailyBrief::class)->quickWinsSection($identityId));
            $t->register('money_finders', 9, fn (string $identityId) => app(DailyBrief::class)->findersSection($identityId)); // 87
            $t->register('wurk_results', 950, fn (string $identityId) => app(DailyBrief::class)->resultsSection($identityId));
        });
        $this->callAfterResolving(AssistantTools::class, fn (AssistantTools $t) => $t->register(MoneyFindersTool::class)); // 87: "where can I make more money?"
        $this->callAfterResolving(QuickWins::class, function (QuickWins $w): void {
            $w->register('review_page', 30, ['title' => __('Let WURK check your home page'), 'detail' => __('Ideas that bring more customers, each with why. You choose which go live.'),
                'ask' => __('Review my home page and suggest changes to get more customers.')]);
            $w->register('house_rule', 40, ['title' => __('Tell WURK one rule for your business'), 'detail' => __('E.g. “we never discount colour” — WURK follows it in everything it writes.'),
                'ask' => __('I want to add a house rule.'), 'done' => fn (): bool => app(HouseRules::class)->all() !== []]);
            $w->register('share_link', 60, ['title' => __('Share your website on WhatsApp status'), 'detail' => __('The quickest way to tell everyone you know that you take bookings online.'),
                'ask' => __('Write a short WhatsApp status message inviting people to my website.')]);
        });
    }

    public function permissions(): array
    {
        return [
            ['key' => 'growth.funding', 'label' => 'Funding: see the business’s figures and ask partners for funding'],
            ['key' => 'growth.coach', 'label' => 'The weekly coach and prices near you'],
            ['key' => 'growth.partners', 'label' => 'Funding partners and requests', 'scope' => 'platform'],
        ];
    }

    /**
     * @return list<array{label: string, route: string, icon?: string, section?: string, permission?: string, entitlement?: string, order?: int}>
     */
    public function menu(): array
    {
        return [
            ['label' => 'Bring customers back', 'route' => 'tenant.retention', 'icon' => 'heart', 'section' => 'Customers', 'permission' => 'growth.coach', 'order' => 399], // 121.1
            ['label' => 'Weekly coach', 'route' => 'tenant.coach', 'icon' => 'sparkles', 'section' => 'Reports', 'permission' => 'growth.coach', 'order' => 610],
            ['label' => 'Prices near you', 'route' => 'tenant.prices', 'icon' => 'tag', 'section' => 'Reports', 'permission' => 'growth.coach', 'order' => 611],
            ['label' => 'Funding', 'route' => 'tenant.funding', 'icon' => 'hand-coins', 'section' => 'Money', 'permission' => 'growth.funding', 'order' => 540],
            ['label' => 'Funding partners', 'route' => 'admin.funding', 'icon' => 'hand-coins', 'section' => 'Platform', 'permission' => 'growth.partners', 'order' => 63],
        ];
    }
}
