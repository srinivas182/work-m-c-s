<?php

declare(strict_types=1);

namespace Wurk\Agents\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Wurk\Agents\Models\Agent;
use Wurk\Identity\Contracts\PeopleDirectory;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Tenancy\Contracts\TenantDirectory;

/** The agent's own figures (Sprint 14.6a): their businesses, their commission, their next payout. Nobody else's. */
final readonly class AgentDashboard
{
    public function __construct(private AgentCommission $commission, private AgentPayouts $payouts, private Catalog $catalog, private TenantDirectory $tenants) {}

    /** @return list<array{id: string, name: string, joined: string, package: string|null, status: string, monthly_cents: int, earned_cents: int}> at-risk first */
    public function businesses(Agent $agent): array
    {
        $earned = DB::table('agent_ledger')->where('agent_id', $agent->id)->whereIn('kind', ['earned', 'reversed'])->whereNotNull('tenant_id')
            ->selectRaw('tenant_id, sum(cents) as cents')->groupBy('tenant_id')->pluck('cents', 'tenant_id');
        $rows = [];
        foreach (DB::table('agent_businesses')->where('agent_id', $agent->id)->orderBy('attributed_at')->get() as $b) {
            $t = $this->tenants->find((string) $b->tenant_id);
            $sub = $this->catalog->subscriptionOf((string) $b->tenant_id);
            $status = match ($sub['status'] ?? null) { // Plans: trial | pending_payment | active | past_due | suspended
                'trial' => 'trial',
                'pending_payment' => 'new',       // signed up; first payment due
                'active' => 'active',
                'past_due' => 'at_risk',
                default => 'churned',              // suspended, or no subscription
            };
            $rows[] = ['id' => (string) $b->tenant_id, 'name' => $t?->displayName() ?? 'A business', 'joined' => substr((string) $b->attributed_at, 0, 10),
                'package' => $sub['package'] ?? null, 'status' => $status,
                'monthly_cents' => $sub === null ? 0 : ($sub['period'] === 'yearly' ? intdiv($sub['period_cents'], 12) : $sub['period_cents']),
                'earned_cents' => (int) ($earned[$b->tenant_id] ?? 0)];
        }
        usort($rows, fn ($a, $b) => ($b['status'] === 'at_risk') <=> ($a['status'] === 'at_risk')); // at risk first; otherwise as they joined

        return $rows;
    }

    /** @return array<string, mixed> */
    public function summary(Agent $agent): array
    {
        $businesses = $this->businesses($agent);
        $counts = array_count_values(array_column($businesses, 'status'));
        $monthStart = now()->startOfMonth();
        $lines = DB::table('agent_ledger')->where('agent_id', $agent->id)->whereIn('kind', ['earned', 'reversed'])->get(['cents', 'created_at', 'available_at']);

        // Next payout — the same rules finance's preview uses.
        $preview = $this->payouts->preview();
        $next = ['state' => 'nothing', 'reason' => null];
        foreach (['included' => 'included', 'held' => 'held', 'skipped' => 'skipped'] as $group => $state) {
            foreach ($preview[$group] as $row) {
                if ($row['agent_id'] === $agent->id) {
                    $next = ['state' => $state, 'reason' => $row['reason'] ?? null];
                }
            }
        }

        $upcoming = [];
        foreach ($lines->filter(fn ($l) => now()->lt($l->available_at) && now()->addDays(30)->gte($l->available_at)) as $l) {
            $day = substr((string) $l->available_at, 0, 10);
            $upcoming[$day] = ($upcoming[$day] ?? 0) + (int) $l->cents;
        }
        ksort($upcoming);
        $months = [];
        for ($i = 11; $i >= 0; $i--) {
            $months[now()->startOfMonth()->subMonths($i)->format('Y-m')] = 0;
        }
        foreach ($lines as $l) {
            $m = substr((string) $l->created_at, 0, 7);
            if (array_key_exists($m, $months)) {
                $months[$m] += (int) $l->cents;
            }
        }

        return [
            'businesses' => ['total' => count($businesses), 'this_month' => count(array_filter($businesses, fn ($b) => $b['joined'] >= $monthStart->toDateString())),
                'active' => ($counts['active'] ?? 0) + ($counts['trial'] ?? 0) + ($counts['new'] ?? 0), 'at_risk' => $counts['at_risk'] ?? 0, 'churned' => $counts['churned'] ?? 0],
            'commission' => $this->commission->balance($agent->id),
            'this_month_cents' => (int) $lines->filter(fn ($l) => $monthStart->lte($l->created_at))->sum('cents'),
            'next_payout' => $next + ['minimum_cents' => $this->payouts->minimum()],
            'upcoming' => array_map(fn ($d, $c) => ['date' => $d, 'cents' => $c], array_keys($upcoming), array_values($upcoming)),
            'months' => array_map(fn ($m, $c) => ['month' => $m, 'cents' => $c], array_keys($months), array_values($months)),
        ];
    }

    /** @return list<array{at: string, business: string, level: int, kind: string, cents: int, payable: string, pending: bool}> newest first */
    public function earnings(Agent $agent, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $lines = DB::table('agent_ledger')->where('agent_id', $agent->id)->whereIn('kind', ['earned', 'reversed'])->whereBetween('created_at', [$from, $to])
            ->orderByDesc('created_at')->get(['tenant_id', 'level', 'kind', 'cents', 'available_at', 'created_at']);
        $names = [];
        foreach ($lines->pluck('tenant_id')->filter()->unique() as $t) {
            $names[(string) $t] = $this->tenants->find((string) $t)?->displayName() ?? 'A business';
        }

        return array_values($lines->map(fn ($l) => ['at' => substr((string) $l->created_at, 0, 10), 'business' => $names[(string) $l->tenant_id] ?? 'A business',
            'level' => (int) $l->level, 'kind' => (string) $l->kind, 'cents' => (int) $l->cents, 'payable' => substr((string) $l->available_at, 0, 10),
            'pending' => now()->lt($l->available_at)])->all());
    }

    /** @return list<array{id: string, sponsor_id: string, level: int, name: string, code: string, status: string, businesses: int, joined: string, team: int}> the downline by level — counts only, never their earnings */
    public function team(Agent $agent): array
    {
        $out = [];
        $level = [$agent->id];
        for ($depth = 1; $depth <= AgentCommission::MAX_LEVELS && $level !== []; $depth++) {
            $members = Agent::query()->whereIn('sponsor_id', $level)->orderBy('created_at')->get();
            $names = app(PeopleDirectory::class)->names(array_values(array_map('strval', $members->pluck('identity_id')->all())));
            $counts = DB::table('agent_businesses')->whereIn('agent_id', $members->pluck('id'))->selectRaw('agent_id, count(*) as n')->groupBy('agent_id')->pluck('n', 'agent_id');
            foreach ($members as $m) {
                $out[] = ['id' => (string) $m->id, 'sponsor_id' => (string) $m->sponsor_id, 'level' => $depth, 'name' => $names[$m->identity_id] ?? 'Agent', 'code' => $m->code,
                    'status' => $m->status, 'businesses' => (int) ($counts[$m->id] ?? 0), 'joined' => (string) $m->created_at?->toDateString(), 'team' => 0]; // 132: the tree
            }
            $level = array_values(array_map('strval', $members->pluck('id')->all()));
        }
        // 132: how many are in each member's own team, below them.
        $below = [];
        foreach (array_reverse($out) as $m) {
            $below[$m['sponsor_id']] = ($below[$m['sponsor_id']] ?? 0) + 1 + ($below[$m['id']] ?? 0);
        }
        $out = array_map(fn (array $m): array => [...$m, 'team' => $below[$m['id']] ?? 0], $out);

        return array_values($out);
    }

    /**
     * 134c "Who joined": the businesses that signed up through this agent and the people who joined their team — newest
     * first, with the post that brought them.
     *
     * @return list<array{kind: string, id: string, name: string, date: string, status: string, source: string, post: string|null}>
     */
    public function joined(Agent $agent): array
    {
        $titles = DB::table('agent_posts')->pluck('title', 'id');
        $sources = DB::table('agent_businesses')->where('agent_id', $agent->id)->get(['tenant_id', 'source', 'post_id'])->keyBy('tenant_id');
        $rows = [];
        foreach ($this->businesses($agent) as $b) {
            $s = $sources[$b['id']] ?? null;
            $rows[] = ['kind' => 'business', 'id' => $b['id'], 'name' => $b['name'], 'date' => $b['joined'], 'status' => $b['status'],
                'source' => (string) ($s->source ?? 'link'), 'post' => $s?->post_id !== null ? ($titles[$s->post_id] ?? null) : null];
        }
        $members = Agent::query()->where('sponsor_id', $agent->id)->orderByDesc('created_at')->get();
        $names = app(PeopleDirectory::class)->names(array_values(array_map('strval', $members->pluck('identity_id')->all())));
        foreach ($members as $m) {
            $rows[] = ['kind' => 'agent', 'id' => (string) $m->id, 'name' => $names[$m->identity_id] ?? 'Agent', 'date' => (string) $m->created_at?->toDateString(),
                'status' => (string) $m->status, 'source' => (string) $m->source, 'post' => $m->via_post_id !== null ? ($titles[$m->via_post_id] ?? null) : null];
        }
        usort($rows, fn ($a, $b) => strcmp($b['date'], $a['date']));

        return $rows;
    }

    /**
     * 134c "Network": per level — how many people, how many businesses they brought, and what this agent earned from it.
     * Level 0 is the agent's own businesses.
     *
     * @return list<array{level: int, people: int, businesses: int, earned_cents: int}>
     */
    public function levels(Agent $agent): array
    {
        $team = $this->team($agent);
        $earned = DB::table('agent_ledger')->where('agent_id', $agent->id)->whereIn('kind', ['earned', 'reversed'])
            ->selectRaw('level, sum(cents) as cents')->groupBy('level')->pluck('cents', 'level');
        $out = [['level' => 0, 'people' => 1, 'businesses' => DB::table('agent_businesses')->where('agent_id', $agent->id)->count(), 'earned_cents' => (int) ($earned[0] ?? 0)]];
        for ($l = 1; $l <= AgentCommission::MAX_LEVELS; $l++) {
            $at = array_filter($team, fn ($m) => $m['level'] === $l);
            if ($at === [] && (int) ($earned[$l] ?? 0) === 0) {
                break;
            }
            $out[] = ['level' => $l, 'people' => count($at), 'businesses' => array_sum(array_column($at, 'businesses')), 'earned_cents' => (int) ($earned[$l] ?? 0)];
        }

        return $out;
    }

    /**
     * 134c "Leaderboard": this month's top agents by businesses brought, then team members — first name and initial only,
     * never earnings. Includes this agent's own place.
     *
     * @return array{top: list<array{rank: int, name: string, businesses: int, team: int, me: bool}>, me: array{rank: int|null, businesses: int, team: int}}
     */
    public function leaderboard(Agent $agent): array
    {
        $from = now()->startOfMonth();
        $biz = DB::table('agent_businesses')->where('attributed_at', '>=', $from)->selectRaw('agent_id, count(*) as n')->groupBy('agent_id')->pluck('n', 'agent_id');
        $team = Agent::query()->whereNotNull('sponsor_id')->where('created_at', '>=', $from)->selectRaw('sponsor_id, count(*) as n')->groupBy('sponsor_id')->pluck('n', 'sponsor_id');
        $ids = $biz->keys()->merge($team->keys())->unique()->values();
        $active = Agent::query()->whereIn('id', $ids)->where('status', 'active')->get(['id', 'identity_id']);
        $rows = $active->map(fn (Agent $a) => ['id' => (string) $a->id, 'identity' => (string) $a->identity_id, 'businesses' => (int) ($biz[$a->id] ?? 0), 'team' => (int) ($team[$a->id] ?? 0)])
            ->sort(fn ($a, $b) => [$b['businesses'], $b['team']] <=> [$a['businesses'], $a['team']])->values()->all();
        $names = app(PeopleDirectory::class)->names(array_column(array_slice($rows, 0, 10), 'identity'));
        $top = [];
        $myRank = null;
        foreach ($rows as $i => $r) {
            if ($r['id'] === $agent->id) {
                $myRank = $i + 1;
            }
            if ($i < 10) {
                $parts = preg_split('/\s+/', trim($names[$r['identity']] ?? 'Agent')) ?: ['Agent'];
                $name = $parts[0].(count($parts) > 1 ? ' '.mb_substr((string) end($parts), 0, 1).'.' : '');
                $top[] = ['rank' => $i + 1, 'name' => $name, 'businesses' => $r['businesses'], 'team' => $r['team'], 'me' => $r['id'] === $agent->id];
            }
        }

        return ['top' => $top, 'me' => ['rank' => $myRank, 'businesses' => (int) ($biz[$agent->id] ?? 0), 'team' => (int) ($team[$agent->id] ?? 0)]];
    }

    /**
     * 134c: the overview's sharing figures for the last 30 days.
     *
     * @return array{clicks: int, businesses: int, team: int}
     */
    public function sharing(Agent $agent): array
    {
        $since = now()->subDays(30);

        return [
            'clicks' => (int) DB::table('agent_post_clicks')->where('agent_id', $agent->id)->where('day', '>=', $since->toDateString())->sum('clicks'),
            'businesses' => DB::table('agent_businesses')->where('agent_id', $agent->id)->where('attributed_at', '>=', $since)->count(),
            'team' => Agent::query()->where('sponsor_id', $agent->id)->where('created_at', '>=', $since)->count(),
        ];
    }

    /** @return list<array{reference: string, date: string, cents: int, bank: string, status: string}> newest first */
    public function payouts(Agent $agent): array
    {
        return array_values(DB::table('agent_payout_items')->join('agent_payout_batches', 'agent_payout_batches.id', '=', 'agent_payout_items.batch_id')
            ->where('agent_payout_items.agent_id', $agent->id)->where('agent_payout_batches.status', '!=', 'cancelled')->orderByDesc('agent_payout_batches.created_at')
            ->get(['agent_payout_batches.reference', 'agent_payout_batches.paid_at', 'agent_payout_batches.created_at', 'agent_payout_items.cents', 'agent_payout_items.bank',
                'agent_payout_items.account_last4', 'agent_payout_items.status'])
            ->map(fn ($r) => ['reference' => (string) $r->reference, 'date' => substr((string) ($r->paid_at ?? $r->created_at), 0, 10), 'cents' => (int) $r->cents,
                'bank' => $r->bank.' ·· '.$r->account_last4, 'status' => $r->status === 'ready' ? 'being_paid' : (string) $r->status])->all());
    }
}
