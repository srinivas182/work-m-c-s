<?php

declare(strict_types=1);

namespace Wurk\Experience\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Wurk\Experience\Models\UxSignal;
use Wurk\Experience\Models\UxSurvey;
use Wurk\Experience\Models\UxTaskEvent;
use Wurk\Experience\Models\UxTaskTest;

/**
 * HQ's UX health (Sprint 127): each KPI from WURK's own data against the target that would make it a 9 out of 10.
 * Status per KPI: good (meets the target), watch (close), poor, or none (not enough data yet — never a guess).
 */
final class UxHealth
{
    /** The fewest answers before a number is shown at all. */
    public const MIN = 5;

    /** @return array<string, mixed> */
    public function summary(int $days = 30): array
    {
        $since = CarbonImmutable::now()->subDays($days);
        $tasks = $this->tasks($since);
        $speed = $this->speed($since);
        $dead = $this->deadEnds($since);
        $active = $this->activeBusinesses();
        $ttfv = $this->timeToFirstValue();
        $sus = $this->sus();
        $scores = UxTaskEvent::query()->where('created_at', '>=', $since)->whereNotNull('score')->pluck('score');
        $rated = $scores->count();
        $ease = $rated >= self::MIN ? round((float) $scores->avg(), 2) : null;
        $withTime = array_filter($tasks, fn ($t) => $t['within'] !== null);
        $within = $withTime === [] ? null : (int) round(array_sum(array_column($withTime, 'within')) / count($withTime));
        $tickets = DB::table('support_tickets')->where('created_at', '>=', $since)->count();
        // Only once a full week has been counted: a week that started today would read as nobody active.
        $counting = DB::table('ux_active_days')->min('day');
        $weekly = $counting !== null && $counting <= CarbonImmutable::now()->subDays(7)->toDateString()
            ? DB::table('ux_active_days')->where('day', '>=', CarbonImmutable::now()->subDays(7)->toDateString())->distinct()->count('tenant_id') : null;

        $kpis = [
            $this->kpi('ease', 'Ease after key tasks', $ease === null ? null : $ease.' / 5', $ease, '≥ 4.5 / 5', fn ($v) => $v >= 4.5, fn ($v) => $v >= 4.0, $rated.' answers'),
            $this->kpi('time', 'Key tasks done within target time', $within === null ? null : $within.'%', $within, '≥ 90%', fn ($v) => $v >= 90, fn ($v) => $v >= 75, 'median time against each task’s target'),
            $this->kpi('ttfv', 'Sign-up to first value (median)', $ttfv['median'] === null ? null : self::minutes($ttfv['median']), $ttfv['median'], '< 15 min', fn ($v) => $v < 15, fn ($v) => $v < 60, $ttfv['count'].' new businesses; '.$ttfv['none'].' not there yet'),
            $this->kpi('sus', 'SUS survey score', $sus['score'] === null ? null : (string) $sus['score'], $sus['score'], '≥ 80', fn ($v) => $v >= 80, fn ($v) => $v >= 68, $sus['count'].' answers'),
            $this->kpi('dead', 'Saves that came back with a problem', $dead['rate'] === null ? null : $dead['rate'].'%', $dead['rate'], '< 5%', fn ($v) => $v < 5, fn ($v) => $v < 10, $dead['crashes'].' screens crashed'),
            $this->kpi('tickets', 'Support tickets per 100 businesses', $active > 0 ? (string) round($tickets / $active * 100, 1) : null, $active > 0 ? $tickets / $active * 100 : null, '< 5 a month', fn ($v) => $v < 5, fn ($v) => $v < 10, $tickets.' tickets, '.$active.' businesses'),
            $this->kpi('weekly', 'Businesses active this week', $active > 0 && $weekly !== null ? round($weekly / $active * 100).'%' : null, $active > 0 && $weekly !== null ? $weekly / $active * 100 : null, '≥ 80%', fn ($v) => $v >= 80, fn ($v) => $v >= 60, $weekly === null ? 'counts once a full week has been seen' : $weekly.' of '.$active),
            $this->kpi('load', 'Page shows on a phone (75% of visits)', $speed['load'] === null ? null : self::ms($speed['load']), $speed['load'], '< 2.5 s', fn ($v) => $v < 2500, fn ($v) => $v < 4000, 'first page of a visit'),
            $this->kpi('nav', 'Next page on a phone (75% of moves)', $speed['nav'] === null ? null : self::ms($speed['nav']), $speed['nav'], '< 1 s', fn ($v) => $v < 1000, fn ($v) => $v < 2000, 'moving between pages'),
            $this->kpi('tap', 'Tap gets an answer on a phone (75%)', $speed['tap'] === null ? null : self::ms($speed['tap']), $speed['tap'], '< 0.2 s', fn ($v) => $v < 200, fn ($v) => $v < 500, 'slowest tap on each page'),
        ];

        return [
            'days' => $days,
            'kpis' => $kpis,
            'tasks' => array_values($tasks),
            'slowPages' => $speed['pages'],
            'badSaves' => $dead['pages'],
            'adoption' => $this->adoption($active),
            'sus' => $sus,
            'tests' => $this->tests(),
            'comments' => UxTaskEvent::query()->whereNotNull('comment')->where('created_at', '>=', $since)->latest('created_at')->limit(20)
                ->get(['task', 'score', 'comment', 'created_at'])
                ->map(fn (UxTaskEvent $e) => ['task' => Tasks::label($e->task), 'score' => $e->score, 'comment' => $e->comment, 'at' => $e->created_at->toDateString()])->all(),
        ];
    }

    /**
     * Each task: how often, how easy, how long — worst first.
     *
     * @return array<string, array{key: string, label: string, done: int, rated: int, ease: float|null, median: int|null, target: int, within: int|null}>
     */
    private function tasks(CarbonImmutable $since): array
    {
        $events = UxTaskEvent::query()->where('created_at', '>=', $since)->get(['task', 'score', 'seconds']);
        $out = [];
        foreach (Tasks::all() as $key => $t) {
            $mine = $events->where('task', $key);
            $scores = $mine->whereNotNull('score')->pluck('score')->map(fn ($s) => (int) $s)->all();
            $secs = $mine->whereNotNull('seconds')->pluck('seconds')->map(fn ($s) => (int) $s)->sort()->values()->all();
            $out[$key] = [
                'key' => $key, 'label' => $t['label'], 'done' => $mine->count(), 'rated' => count($scores),
                'ease' => count($scores) >= self::MIN ? round(array_sum($scores) / count($scores), 1) : null,
                'median' => count($secs) >= self::MIN ? (int) self::pct($secs, 50) : null,
                'target' => $t['target'],
                'within' => count($secs) >= self::MIN ? (int) round(count(array_filter($secs, fn ($s) => $s <= $t['target'])) / count($secs) * 100) : null,
            ];
        }
        uasort($out, fn ($a, $b) => [($a['ease'] ?? 9), ($a['within'] ?? 101), -$a['done']] <=> [($b['ease'] ?? 9), ($b['within'] ?? 101), -$b['done']]);

        return $out;
    }

    /** @return array{load: float|null, nav: float|null, tap: float|null, pages: list<array{page: string, kind: string, p75: int, visits: int}>} */
    private function speed(CarbonImmutable $since): array
    {
        $rows = UxSignal::query()->where('created_at', '>=', $since)->where('device', 'phone')->whereIn('kind', ['load', 'nav', 'tap'])
            ->whereNotNull('value')->limit(100_000)->get(['kind', 'page', 'value']);
        $out = ['pages' => []];
        foreach (['load', 'nav', 'tap'] as $k) {
            $v = $rows->where('kind', $k)->pluck('value')->map(fn ($x) => (float) $x)->sort()->values()->all();
            $out[$k] = count($v) >= self::MIN ? self::pct($v, 75) : null;
        }
        foreach ($rows->whereIn('kind', ['load', 'nav'])->groupBy(fn ($r) => $r->kind.'|'.$r->page) as $key => $group) {
            if ($group->count() < self::MIN) {
                continue;
            }
            [$kind, $page] = explode('|', (string) $key, 2);
            $vals = $group->pluck('value')->map(fn ($x) => (float) $x)->sort()->values()->all();
            $out['pages'][] = ['page' => $page, 'kind' => $kind, 'p75' => (int) self::pct($vals, 75), 'visits' => count($vals)];
        }
        usort($out['pages'], fn ($a, $b) => $b['p75'] <=> $a['p75']);
        $out['pages'] = array_slice($out['pages'], 0, 12);

        return $out;
    }

    /** @return array{rate: float|null, crashes: int, pages: list<array{page: string, bad: int, saves: int, rate: int}>} */
    private function deadEnds(CarbonImmutable $since): array
    {
        $rows = UxSignal::query()->where('created_at', '>=', $since)->whereIn('kind', ['save_ok', 'save_bad', 'crash'])
            ->selectRaw('kind, page, count(*) as n')->groupBy('kind', 'page')->get();
        $ok = (int) $rows->where('kind', 'save_ok')->sum('n');
        $bad = (int) $rows->where('kind', 'save_bad')->sum('n');
        $pages = [];
        foreach ($rows->whereIn('kind', ['save_ok', 'save_bad'])->groupBy('page') as $page => $g) {
            $b = (int) $g->where('kind', 'save_bad')->sum('n');
            $all = (int) $g->sum('n');
            if ($b > 0 && $all >= self::MIN) {
                $pages[] = ['page' => (string) $page, 'bad' => $b, 'saves' => $all, 'rate' => (int) round($b / $all * 100)];
            }
        }
        usort($pages, fn ($a, $b) => [$b['rate'], $b['bad']] <=> [$a['rate'], $a['bad']]);

        return [
            'rate' => $ok + $bad >= self::MIN ? round($bad / ($ok + $bad) * 100, 1) : null,
            'crashes' => (int) $rows->where('kind', 'crash')->sum('n'),
            'pages' => array_slice($pages, 0, 12),
        ];
    }

    /**
     * Minutes from sign-up to the first booking, sale, invoice or published page — businesses from the last 90 days.
     *
     * @return array{median: float|null, count: int, none: int}
     */
    private function timeToFirstValue(): array
    {
        $first = array_keys(array_filter(Tasks::all(), fn ($t) => $t['first_value']));
        $tenants = DB::table('tenants')->where('is_demo', false)->where('created_at', '>=', now()->subDays(90))->pluck('created_at', 'id');
        if ($tenants->isEmpty()) {
            return ['median' => null, 'count' => 0, 'none' => 0];
        }
        $firsts = DB::table('ux_firsts')->whereIn('tenant_id', $tenants->keys())->whereIn('task', $first)
            ->selectRaw('tenant_id, min(at) as at')->groupBy('tenant_id')->pluck('at', 'tenant_id');
        $mins = [];
        foreach ($firsts as $id => $at) {
            $mins[] = max(0, CarbonImmutable::parse((string) $tenants[$id])->diffInMinutes(CarbonImmutable::parse((string) $at)));
        }
        sort($mins);

        return ['median' => count($mins) >= self::MIN ? self::pct($mins, 50) : null, 'count' => count($tenants), 'none' => count($tenants) - count($mins)];
    }

    private function activeBusinesses(): int
    {
        return DB::table('tenants')->where('is_demo', false)->where('status', 'active')->count();
    }

    /** @return list<array{module: string, businesses: int, share: int}> each part of WURK, by how many businesses used it in 30 days */
    private function adoption(int $active): array
    {
        if ($active === 0) {
            return [];
        }

        return array_values(DB::table('ux_active_days')->where('day', '>=', now()->subDays(30)->toDateString())
            ->selectRaw('module, count(distinct tenant_id) as n')->groupBy('module')->orderByDesc('n')->get()
            ->map(fn ($r) => ['module' => (string) $r->module, 'businesses' => (int) $r->n, 'share' => (int) round(min(100, (int) $r->n / $active * 100))])->all());
    }

    /** @return array{score: int|null, count: int, byRole: list<array{role: string, score: int, count: int}>} */
    private function sus(): array
    {
        $rows = UxSurvey::query()->whereNotNull('score')->get(['role', 'score']);
        $byRole = $rows->groupBy(fn ($r) => $r->role ?? 'unknown')->map(fn ($g, $role) => ['role' => (string) $role, 'score' => (int) round((float) $g->avg('score')), 'count' => $g->count()])->values()->all();
        $byRole = array_values($byRole);

        return ['score' => $rows->count() >= self::MIN ? (int) round((float) $rows->avg('score')) : null, 'count' => $rows->count(), 'byRole' => $byRole];
    }

    /** @return list<array{role: string, task: string, runs: int, success: int, helped: int, median: int}> */
    private function tests(): array
    {
        return array_values(UxTaskTest::query()->get()->groupBy(fn (UxTaskTest $t) => $t->role.'|'.$t->task)->map(function ($g, $key) {
            [$role, $task] = explode('|', (string) $key, 2);
            $secs = $g->pluck('seconds')->map(fn ($s) => (int) $s)->sort()->values()->all();

            return ['role' => $role, 'task' => $task, 'runs' => $g->count(),
                'success' => (int) round($g->where('success', true)->count() / $g->count() * 100),
                'helped' => (int) round($g->where('helped', true)->count() / $g->count() * 100),
                'median' => (int) self::pct($secs, 50)];
        })->sortBy('success')->values()->all());
    }

    /**
     * @param  callable(float): bool  $good
     * @param  callable(float): bool  $watch
     * @return array{key: string, label: string, value: string|null, target: string, status: string, detail: string}
     */
    private function kpi(string $key, string $label, ?string $shown, int|float|null $value, string $target, callable $good, callable $watch, string $detail): array
    {
        $status = $value === null ? 'none' : ($good((float) $value) ? 'good' : ($watch((float) $value) ? 'watch' : 'poor'));

        return ['key' => $key, 'label' => $label, 'value' => $shown, 'target' => $target, 'status' => $status, 'detail' => $detail];
    }

    /** @param array<int|float> $sorted ascending */
    public static function pct(array $sorted, int $p): float
    {
        $sorted = array_values($sorted);
        if ($sorted === []) {
            return 0.0;
        }
        $i = (int) ceil($p / 100 * count($sorted)) - 1;

        return (float) $sorted[max(0, min(count($sorted) - 1, $i))];
    }

    private static function ms(float $v): string
    {
        return $v >= 1000 ? round($v / 1000, 1).' s' : (int) $v.' ms';
    }

    private static function minutes(float $m): string
    {
        return $m >= 120 ? round($m / 60, 1).' h' : (int) $m.' min';
    }
}
