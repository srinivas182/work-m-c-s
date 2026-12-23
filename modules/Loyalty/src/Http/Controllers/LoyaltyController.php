<?php

declare(strict_types=1);

namespace Wurk\Loyalty\Http\Controllers;

use Illuminate\Database\Connection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Loyalty\Support\Loyalty;
use Wurk\Platform\Contracts\PublicBrand;
use Wurk\Tenancy\Contracts\TenantContext;

/** Customers → Loyalty card (Sprint 26.5): the owner sets it up and sees how it's going. */
final class LoyaltyController
{
    public function __construct(private Loyalty $loyalty, private TenantContext $context) {}

    public function show(): Response
    {
        $db = DB::connection($this->context->connectionName());
        $t = $this->context->id();

        return Inertia::render('Loyalty::Settings', [
            'settings' => $this->loyalty->settings(),
            'stats' => ['cards' => $db->table('loyalty_cards')->where('tenant_id', $t)->count(), 'ready' => $db->table('loyalty_rewards')->where('tenant_id', $t)->where('status', 'ready')->count(),
                'used' => $db->table('loyalty_rewards')->where('tenant_id', $t)->where('status', 'used')->count()],
            'example' => Loyalty::line(max(0, $this->loyalty->settings()['stamps'] - 2), $this->loyalty->settings()['stamps'], 0, $this->loyalty->settings()['reward']),
            // 126.2: the card in the business's own look, how close customers are, and stamps given month by month.
            'brand' => app(PublicBrand::class)->current(),
            'progress' => $db->table('loyalty_cards')->where('tenant_id', $t)->selectRaw('stamps, count(*) as n')->groupBy('stamps')->orderBy('stamps')->get()
                ->map(fn ($r) => ['stamps' => (int) $r->stamps, 'cards' => (int) $r->n])->all(),
            'stampsByMonth' => $this->stampsByMonth($db, $t),
        ]);
    }

    /** @return list<array{label: string, value: int}> stamps given in each of the last 6 months, oldest first */
    private function stampsByMonth(Connection $db, string $tenant): array
    {
        $from = now()->startOfMonth()->subMonths(5);
        $months = [];
        for ($m = $from->copy(); $m <= now(); $m->addMonth()) {
            $months[$m->format('Y-m')] = ['label' => $m->format('M'), 'value' => 0];
        }
        foreach ($db->table('loyalty_purchases')->where('tenant_id', $tenant)->where('stamped', true)->where('updated_at', '>=', $from)->pluck('updated_at') as $at) {
            $key = Carbon::parse((string) $at)->format('Y-m');
            if (isset($months[$key])) {
                $months[$key]['value']++;
            }
        }

        return array_values($months);
    }

    public function update(Request $request): RedirectResponse
    {
        $d = $request->validate(['on' => ['required', 'boolean'], 'reward' => ['required', 'string', 'max:80'], 'kind' => ['required', 'in:percent,amount'], 'value' => ['required', 'numeric', 'min:0'],
            'max' => ['nullable', 'numeric', 'min:0'], 'stamps' => ['required', 'integer'], 'min_spend' => ['nullable', 'numeric', 'min:0'], 'counts' => ['array'], 'counts.*' => ['in:booking,order,sale']]);
        $this->loyalty->save(['on' => (bool) $d['on'], 'reward' => (string) $d['reward'], 'kind' => (string) $d['kind'],
            'value' => (int) round((float) $d['value'] * 100), 'max_cents' => isset($d['max']) && (float) $d['max'] > 0 ? (int) round((float) $d['max'] * 100) : null,
            'stamps' => (int) $d['stamps'], 'min_spend_cents' => (int) round((float) ($d['min_spend'] ?? 0) * 100), 'counts' => array_values($d['counts'] ?? [])],
            (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', __('Saved.'));
    }
}
