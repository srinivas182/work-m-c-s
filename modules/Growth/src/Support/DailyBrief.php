<?php

declare(strict_types=1);

namespace Wurk\Growth\Support;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Throwable;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Crm\Contracts\Takings;
use Wurk\Platform\Contracts\MoneyFinders;
use Wurk\Platform\Contracts\MoneyOwed;
use Wurk\Platform\Contracts\NeedsYouNow;
use Wurk\Platform\Contracts\OwnerDigest;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Platform\Contracts\QuickWins;
use Wurk\Platform\Contracts\WurkResults;
use Wurk\Platform\Money\Money;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * The daily habit (Sprint 85). Three things on Today, for the people who run the business (`growth.coach`):
 *
 *  - the brief: in the morning, the day ahead (bookings today, money owed, what needs you) and one thing to do; from 17:00,
 *    the end-of-day check (what came in today against the same day last week, tomorrow's bookings, cash up);
 *  - what WURK brought you: the last seven days' bookings, orders and answers that came through WURK, with their value;
 *  - the first week's quick wins, for a business's first two weeks.
 *
 * A push at 07:30 (the day ahead), at 18:00 (how the day went) and on Monday morning (what WURK brought last week), once
 * each, to the phones of the people who want them. Everything is worked out from the business's own figures — no AI, so
 * it costs nothing and is never wrong about a number. "One thing to do" opens Ask WURK with the words already in.
 */
final readonly class DailyBrief
{
    public const MORNING = '07:30';

    public const EVENING = '18:00';

    /** From this hour Today shows the end-of-day check instead of the day ahead. */
    public const EVENING_FROM = 17;

    /** Quick wins show for a business's first days. */
    public const QUICK_WIN_DAYS = 14;

    public function __construct(private TenantContext $context, private OwnerDigest $digest, private Takings $takings, private AuditLog $audit) {}

    public function enabled(): bool
    {
        $row = $this->db()->table('growth_coach_settings')->where('tenant_id', $this->context->id())->first();

        return (bool) ($row->brief ?? true);
    }

    public function setEnabled(bool $on): void
    {
        $this->db()->table('growth_coach_settings')->updateOrInsert(['tenant_id' => $this->context->id()], ['brief' => $on, 'updated_at' => now()]);
    }

    /** Whether this person runs the business enough to see the brief. */
    public function isFor(string $identityId): ?Authenticatable
    {
        $user = Auth::getProvider()->retrieveById($identityId);

        return $user !== null && Gate::forUser($user)->allows('growth.coach') ? $user : null;
    }

    /**
     * The business's figures for a day, from every module's digest: `$day`'s new orders and money in, and the bookings
     * of the day after it (that's what the digest reports), plus chats waiting.
     *
     * @return array<string, int>
     */
    public function figures(CarbonImmutable $day): array
    {
        $figures = [];
        foreach ($this->digest->sources() as $source) {
            try {
                foreach ($source->figures($day) as $key => $value) {
                    $figures[$key] = ($figures[$key] ?? 0) + $value;
                }
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $figures;
    }

    /** @return array<string, mixed>|null the Today section: the day ahead, or (from 17:00) how the day went */
    public function section(string $identityId): ?array
    {
        if ($this->isFor($identityId) === null || ! $this->enabled()) {
            return null;
        }
        $now = $this->now();

        return $now->hour >= self::EVENING_FROM ? $this->evening($now) : $this->morning($now);
    }

    /** @return array<string, mixed> */
    private function morning(CarbonImmutable $now): array
    {
        $today = $now->startOfDay();
        $yesterday = $this->figures($today->subDay());
        $items = [];
        if (array_key_exists('tomorrow_bookings', $yesterday)) {
            $n = (int) $yesterday['tomorrow_bookings'];
            $items[] = self::item('today', trans_choice('{0} No bookings today|{1} 1 booking today|[2,*] :count bookings today', $n, ['count' => $n]),
                self::yesterdayLine($yesterday), $this->link('tenant.bookings.calendar'));
        } elseif (($yesterday['new_orders'] ?? 0) > 0 || ($yesterday['received_cents'] ?? 0) > 0) {
            $items[] = self::item('yesterday', __('Yesterday'), self::yesterdayLine($yesterday), null);
        }
        if (Gate::allows('money.manage')) {
            $owed = collect(app(MoneyOwed::class)->all());
            if ($owed->isNotEmpty()) {
                $items[] = self::item('owed', __(':amount owed to you', ['amount' => Money::format((int) $owed->sum('amount_cents'))]),
                    trans_choice('{1} By 1 customer.|[2,*] By :count customers.', $owed->count(), ['count' => $owed->count()]), $this->link('tenant.money.owed'),
                    [['label' => __('See who owes'), 'url' => (string) $this->link('tenant.money.owed'), 'data' => [], 'tone' => 'secondary', 'link' => true]]);
            }
        }
        $waiting = count(app(NeedsYouNow::class)->all());
        if ($waiting > 0) {
            $items[] = self::item('needs', trans_choice('{1} 1 thing needs you|[2,*] :count things need you', $waiting, ['count' => $waiting]),
                __('Deposits, chats, orders and more, each with its button.'), $this->link('tenant.home'));
        }
        $next = $this->nextStep((int) ($yesterday['tomorrow_bookings'] ?? -1), $now, $this->bestFinding());
        $items[] = self::item('next', __('One thing to do today'), $next['why'], null, [['label' => $next['label'], 'url' => '', 'data' => [], 'tone' => 'primary', 'ask' => $next['ask']]]);

        return ['title' => __('Good morning — your day'), 'items' => $items];
    }

    /** @return array<string, mixed> */
    private function evening(CarbonImmutable $now): array
    {
        $today = $now->startOfDay();
        $took = $this->takings->net($today, $now, null);
        $lastWeek = $this->takings->net($today->subWeek(), $now->subWeek(), null);
        $figures = $this->figures($today);
        $compare = $lastWeek === 0 ? __('Nothing came in by this time on the same day last week.')
            : __('Same day last week: :amount (:change).', ['amount' => Money::format($lastWeek), 'change' => self::change($took, $lastWeek)]);
        $cashUp = Gate::allows('money.cashup') ? $this->link('tenant.money.cash-up') : null;
        $items = [self::item('took', __('Today you took :amount', ['amount' => Money::format($took)]), $compare, $cashUp,
            $cashUp === null ? [] : [['label' => __('Cash up'), 'url' => $cashUp, 'data' => [], 'tone' => 'secondary', 'link' => true]])];
        if (array_key_exists('tomorrow_bookings', $figures)) {
            $n = (int) $figures['tomorrow_bookings'];
            $items[] = self::item('tomorrow', trans_choice('{0} No bookings tomorrow yet|{1} 1 booking tomorrow|[2,*] :count bookings tomorrow', $n, ['count' => $n]),
                $n <= 2 ? __('Room for more — a special tonight can fill tomorrow.') : __('Reminders go out to customers on their own.'), $this->link('tenant.bookings.calendar'),
                $n <= 2 ? [['label' => __('Fill tomorrow with WURK'), 'url' => '', 'data' => [], 'tone' => 'primary', 'ask' => __('Tomorrow is quiet. Write a special for tomorrow and post it on my website.')]] : []);
        }
        if (($figures['chats_waiting'] ?? 0) > 0) {
            $n = (int) $figures['chats_waiting'];
            $items[] = self::item('chats', trans_choice('{1} 1 chat still waiting|[2,*] :count chats still waiting', $n, ['count' => $n]),
                __('Answer before you close so nobody waits overnight.'), $this->link('tenant.website.chats'));
        }

        return ['title' => __('End of day'), 'items' => $items];
    }

    /**
     * One thing to do, worked out from the day: a quiet day gets a special; otherwise the most valuable money waiting to
     * be found that Ask WURK can go after (Sprint 87); otherwise it rotates through the habits that bring customers back.
     *
     * @param  array{key: string, title: string, detail: string, cents: int, label: string, ask: string|null, url: string|null}|null  $finding
     * @return array{label: string, why: string, ask: string}
     */
    public function nextStep(int $bookingsToday, CarbonImmutable $now, ?array $finding = null): array
    {
        if ($bookingsToday >= 0 && $bookingsToday <= 2) {
            return ['label' => __('Write today’s special'), 'why' => __('Today is quiet. A special on your website and WhatsApp status brings people in.'),
                'ask' => __('Today is quiet. Write a special for today and post it on my website.')];
        }
        if ($finding !== null && $finding['ask'] !== null) {
            return ['label' => $finding['label'], 'why' => $finding['title'].'. '.$finding['detail'], 'ask' => $finding['ask']];
        }
        $ideas = [
            ['label' => __('Check my home page'), 'why' => __('WURK reads your home page and suggests changes that bring more customers.'),
                'ask' => __('Review my home page and suggest changes to get more customers.')],
            ['label' => __('Write a post'), 'why' => __('A short tip for your customers keeps you in front of them and helps Google find you.'),
                'ask' => __('Write a short post with a useful tip for my customers.')],
            ['label' => __('Plan this week’s special'), 'why' => __('A special with an end date gives customers a reason to come now.'),
                'ask' => __('Plan a special for this week that ends on Sunday and put it on my website.')],
        ];

        return $ideas[$now->dayOfYear % count($ideas)];
    }

    /**
     * Money waiting for you (Sprint 87): what the modules found, most valuable first, each with its one tap.
     *
     * @return array<string, mixed>|null
     */
    public function findersSection(string $identityId): ?array
    {
        if ($this->isFor($identityId) === null) {
            return null;
        }
        $found = array_slice(app(MoneyFinders::class)->all(), 0, 5);
        if ($found === []) {
            return null;
        }
        $total = array_sum(array_column($found, 'cents'));

        return ['title' => $total > 0 ? __('Money waiting for you — about :amount', ['amount' => Money::format($total)]) : __('Money waiting for you'),
            'items' => array_map(fn (array $f) => self::item('find:'.$f['key'], $f['title'], $f['detail'], null, [$f['ask'] !== null
                ? ['label' => $f['label'], 'url' => '', 'data' => [], 'tone' => 'primary', 'ask' => $f['ask']]
                : ['label' => $f['label'], 'url' => (string) $f['url'], 'data' => [], 'tone' => 'primary', 'link' => true]],
                $f['cents'] > 0 ? Money::format($f['cents']) : null), $found)];
    }

    /** @return array{key: string, title: string, detail: string, cents: int, label: string, ask: string|null, url: string|null}|null the most valuable finding Ask WURK can go after */
    public function bestFinding(): ?array
    {
        foreach (app(MoneyFinders::class)->all() as $f) {
            if ($f['ask'] !== null) {
                return $f;
            }
        }

        return null;
    }

    /**
     * What WURK brought the business in the seven days to now — Today's card, when there's something to show.
     *
     * @return array<string, mixed>|null
     */
    public function resultsSection(string $identityId): ?array
    {
        if ($this->isFor($identityId) === null) {
            return null;
        }
        $now = $this->now();
        $results = app(WurkResults::class)->between($now->subDays(7), $now);
        if ($results === []) {
            return null;
        }
        $total = array_sum(array_column($results, 'cents'));

        return ['title' => $total > 0 ? __('WURK brought you :amount this week', ['amount' => Money::format($total)]) : __('What WURK did for you this week'),
            'items' => array_map(fn (array $r) => self::item('wurk:'.$r['key'].':'.Str::slug($r['label']), $r['label'],
                $r['cents'] > 0 ? Money::format($r['cents']) : '', null, [], (string) $r['count']), $results)];
    }

    /**
     * The first week's quick wins, for a business's first two weeks, until they're all done.
     *
     * @return array<string, mixed>|null
     */
    public function quickWinsSection(string $identityId): ?array
    {
        $created = $this->context->current()->createdAt();
        if ($this->isFor($identityId) === null || $created === null || CarbonImmutable::instance($created)->addDays(self::QUICK_WIN_DAYS)->isPast()) {
            return null;
        }
        $wins = $this->quickWins();
        $done = count(array_filter($wins, fn (array $w) => $w['done']));
        if ($wins === [] || $done === count($wins)) {
            return null;
        }
        $items = [];
        foreach ($wins as $w) {
            if ($w['done']) {
                continue;
            }
            $actions = [];
            if ($w['ask'] !== null) {
                $actions[] = ['label' => __('Do it with WURK'), 'url' => '', 'data' => [], 'tone' => 'primary', 'ask' => $w['ask']];
            }
            if ($w['url'] !== null) {
                $actions[] = ['label' => __('Open'), 'url' => $w['url'], 'data' => [], 'tone' => $w['ask'] === null ? 'primary' : 'secondary', 'link' => true];
            }
            $actions[] = ['label' => __('Done'), 'url' => route('tenant.growth.wins.done', ['key' => $w['key']]), 'data' => [], 'tone' => 'secondary'];
            $items[] = self::item('win:'.$w['key'], $w['title'], $w['detail'], null, $actions);
        }

        return ['title' => __('Your first week: :done of :total done', ['done' => $done, 'total' => count($wins)]), 'items' => $items];
    }

    /** @return list<array{key: string, title: string, detail: string, ask: string|null, url: string|null, done: bool}> */
    public function quickWins(): array
    {
        $ticked = $this->db()->table('growth_quick_wins')->where('tenant_id', $this->context->id())->pluck('key')->all();

        return array_map(fn (array $w) => [...$w, 'done' => $w['done'] || in_array($w['key'], $ticked, true)], app(QuickWins::class)->all());
    }

    public function tick(string $key, ?string $by): bool
    {
        if (! collect(app(QuickWins::class)->all())->contains('key', $key)) {
            return false;
        }
        $this->db()->table('growth_quick_wins')->insertOrIgnore(['id' => (string) Str::ulid(), 'tenant_id' => $this->context->id(), 'key' => $key, 'done_by' => $by,
            'created_at' => now(), 'updated_at' => now()]);
        $this->audit->record('growth.quick_win_done', 'quick_win', $key, []);

        return true;
    }

    /**
     * The pushes that are due for the current business now: the day ahead from 07:30, how the day went from 18:00, and on
     * Mondays what WURK brought last week. Each once a day. Returns the kinds sent.
     *
     * @return list<string>
     */
    public function pushDue(): array
    {
        if (! $this->enabled()) {
            return [];
        }
        $now = $this->now();
        $time = $now->format('H:i');
        $sent = [];
        if ($time >= self::MORNING && $now->hour < self::EVENING_FROM && $this->claim('morning', $now)) {
            $f = $this->figures($now->startOfDay()->subDay());
            $parts = [];
            if (array_key_exists('tomorrow_bookings', $f)) {
                $parts[] = trans_choice('{0} No bookings today|{1} 1 booking today|[2,*] :count bookings today', (int) $f['tomorrow_bookings'], ['count' => (int) $f['tomorrow_bookings']]);
            }
            $waiting = count(app(NeedsYouNow::class)->all());
            if ($waiting > 0) {
                $parts[] = trans_choice('{1} 1 thing needs you|[2,*] :count things need you', $waiting, ['count' => $waiting]);
            }
            $parts[] = __('One thing to do: :what', ['what' => $this->nextStep((int) ($f['tomorrow_bookings'] ?? -1), $now, $this->bestFinding())['label']]);
            $this->push(__('Your day at :business', ['business' => $this->context->current()->displayName()]), implode(' · ', $parts));
            $sent[] = 'morning';
            // Sprint 121.2: on the 1st, last month next to what WURK cost.
            if ($now->day === 1 && $this->claim('monthly', $now)) {
                $v = app(MonthlyValue::class)->lastMonth($now);
                if ($v['results'] !== []) {
                    $count = array_sum(array_column($v['results'], 'count'));
                    $this->push(app(MonthlyValue::class)->headline($v), __(':count bookings, orders, customers back and answers. See Today.', ['count' => $count]));
                    $sent[] = 'monthly';
                }
            }
            if ($now->isMonday() && $this->claim('weekly', $now)) {
                $results = app(WurkResults::class)->between($now->startOfDay()->subWeek(), $now->startOfDay());
                if ($results !== []) {
                    $count = array_sum(array_column($results, 'count'));
                    $cents = array_sum(array_column($results, 'cents'));
                    $this->push(__('What WURK brought you last week'), $cents > 0
                        ? __(':count bookings, orders and answers, worth :amount.', ['count' => $count, 'amount' => Money::format($cents)])
                        : __(':count bookings, orders and answers.', ['count' => $count]));
                    $sent[] = 'weekly';
                }
            }
        }
        if ($time >= self::EVENING && $this->claim('evening', $now)) {
            $today = $now->startOfDay();
            $took = $this->takings->net($today, $now, null);
            $f = $this->figures($today);
            $body = __('You took :amount today.', ['amount' => Money::format($took)]);
            if (array_key_exists('tomorrow_bookings', $f)) {
                $body .= ' '.trans_choice('{0} No bookings tomorrow yet.|{1} 1 booking tomorrow.|[2,*] :count bookings tomorrow.', (int) $f['tomorrow_bookings'], ['count' => (int) $f['tomorrow_bookings']]);
            }
            $this->push(__('End of day at :business', ['business' => $this->context->current()->displayName()]), $body);
            $sent[] = 'evening';
        }

        return $sent;
    }

    /** Every 15 minutes, across businesses. Returns pushes sent. */
    public static function pushAll(): int
    {
        $tenants = app(TenantDirectory::class);
        $context = app(TenantContext::class);
        $sent = 0;
        foreach ($tenants->activeIds() as $id) {
            $tenant = $tenants->find($id);
            if ($tenant === null || $tenant->isDemo()) {
                continue;
            }
            try {
                $sent += count((array) $context->run($tenant, fn () => app(self::class)->pushDue()));
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $sent;
    }

    /** Takes today's turn for this kind; false when it was already taken (by an earlier run or another server). */
    private function claim(string $kind, CarbonImmutable $now): bool
    {
        return $this->db()->table('growth_brief_sends')->insertOrIgnore(['id' => (string) Str::ulid(), 'tenant_id' => $this->context->id(), 'kind' => $kind,
            'sent_on' => $now->toDateString(), 'created_at' => now()]) === 1;
    }

    private function push(string $title, string $body): void
    {
        app(PushNotifications::class)->notify('brief', $title, $body, route('tenant.today'), 'growth.coach');
    }

    private function now(): CarbonImmutable
    {
        return CarbonImmutable::now($this->context->current()->timezone());
    }

    private function link(string $route): ?string
    {
        return Route::has($route) ? route($route) : null;
    }

    /** @param array<string, int> $f */
    private static function yesterdayLine(array $f): string
    {
        $parts = [];
        if (($f['new_orders'] ?? 0) > 0) {
            $parts[] = trans_choice('{1} 1 new order|[2,*] :count new orders', (int) $f['new_orders'], ['count' => (int) $f['new_orders']]);
        }
        if (($f['received_cents'] ?? 0) > 0) {
            $parts[] = __(':amount paid online', ['amount' => Money::format((int) $f['received_cents'])]);
        }

        return $parts === [] ? '' : __('Yesterday: :what.', ['what' => implode(', ', $parts)]);
    }

    private static function change(int $now, int $before): string
    {
        $pct = (int) round(($now - $before) / $before * 100);

        return $pct === 0 ? __('the same') : ($pct > 0 ? __('up :pct%', ['pct' => $pct]) : __('down :pct%', ['pct' => abs($pct)]));
    }

    /**
     * @param  list<array<string, mixed>>  $actions
     * @return array<string, mixed>
     */
    private static function item(string $id, string $title, string $detail, ?string $url, array $actions = [], ?string $badge = null): array
    {
        return ['id' => $id, 'title' => $title, 'detail' => $detail, 'time' => null, 'badge' => $badge, 'url' => $url, 'actions' => $actions];
    }

    private function db(): Connection
    {
        return DB::connection($this->context->connectionName());
    }
}
