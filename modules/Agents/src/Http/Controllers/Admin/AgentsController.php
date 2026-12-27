<?php

declare(strict_types=1);

namespace Wurk\Agents\Http\Controllers\Admin;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Agents\Mail\AgentApprovedMail;
use Wurk\Agents\Models\Agent;
use Wurk\Agents\Support\AgentCommission;
use Wurk\Agents\Support\AgentRoster;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Identity\Contracts\PeopleDirectory;
use Wurk\Security\Contracts\PlatformSettings;

/** Admin → Agents: the sponsor hierarchy (Sprint 14.1). */
final class AgentsController
{
    public function __construct(private AgentRoster $roster, private PeopleDirectory $people) {}

    public function index(): Response
    {
        Gate::authorize('agents.view');
        $agents = Agent::query()->orderBy('created_at')->get();
        $names = $this->people->names(array_values(array_map('strval', $agents->pluck('identity_id')->all())));
        $byId = $agents->keyBy('id');
        $team = $agents->countBy('sponsor_id');
        $businesses = DB::table('agent_businesses')->selectRaw('agent_id, count(*) as n')->groupBy('agent_id')->pluck('n', 'agent_id');

        return Inertia::render('Agents::Admin/Agents', [
            'canManage' => Gate::allows('agents.manage'),
            'approveJoins' => self::approveJoins(), // 132
            'pending' => $agents->where('status', 'pending')->count(),
            'agents' => $agents->map(fn (Agent $a) => [
                'id' => $a->id, 'name' => $names[$a->identity_id] ?? 'Agent', 'code' => $a->code, 'status' => $a->status, 'source' => $a->source ?? 'hq',
                'joined' => $a->created_at?->toDateString(), 'months' => $a->commission_months,
                'sponsor_id' => $a->sponsor_id, 'sponsor' => $a->sponsor_id === null ? null : ($names[$byId[$a->sponsor_id]->identity_id ?? ''] ?? 'Agent'),
                'direct' => (int) ($team[$a->id] ?? 0), 'team' => count($this->roster->downline($a->id)), 'businesses' => (int) ($businesses[$a->id] ?? 0),
                'link' => route('agents.link', ['code' => $a->code]), 'commission' => app(AgentCommission::class)->balance($a->id),
                'owes_since' => app(AgentCommission::class)->owesSince($a->id)?->toDateString(), 'owes_flag' => (app(AgentCommission::class)->owesSince($a->id)?->lt(now()->subDays(90)) ?? false),
            ])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('agents.manage');
        $d = $request->validate([
            'first_name' => ['required', 'string', 'max:60'], 'last_name' => ['required', 'string', 'max:60'],
            'contact' => ['required', 'string', 'max:120'], 'sponsor_id' => ['nullable', 'string', 'max:26'],
            'months' => ['nullable', 'integer', 'min:1', 'max:600'],
        ], ['contact.required' => 'Their phone number or email — they sign in with it.', 'months.min' => 'Leave empty for lifetime.']);

        return $this->act(fn () => $this->roster->create($d['contact'], $d['first_name'], $d['last_name'], $d['sponsor_id'] ?? null, isset($d['months']) ? (int) $d['months'] : null),
            'Agent added.');
    }

    public function update(Request $request, string $agent): RedirectResponse
    {
        Gate::authorize('agents.manage');
        $a = Agent::query()->findOrFail($agent);
        $d = $request->validate(['status' => ['required', Rule::in(['active', 'suspended', 'pending'])], 'months' => ['nullable', 'integer', 'min:1', 'max:600'],
            'sponsor_id' => ['nullable', 'string', 'max:26']]);

        return $this->act(function () use ($a, $d) {
            if (($d['sponsor_id'] ?? null) !== $a->sponsor_id) {
                $this->roster->move($a, $d['sponsor_id'] ?? null);
            }
            $this->roster->update($a->refresh(), $d['status'], isset($d['months']) ? (int) $d['months'] : null);
        }, 'Saved.');
    }

    /** 132: lets someone who joined from a join page start (their link works from now). */
    public function approve(string $agent, AuditLog $audit): RedirectResponse
    {
        Gate::authorize('agents.manage');
        $a = Agent::query()->where('status', 'pending')->findOrFail($agent);
        $a->update(['status' => 'active']);
        $audit->record('agents.approved', 'agent', $a->id);
        $person = $this->people->contacts([$a->identity_id])[$a->identity_id] ?? null;
        if (($person['email'] ?? null) !== null) {
            Mail::to((string) $person['email'])->queue(new AgentApprovedMail((string) $person['name'], 'https://'.config('wurk.domains.app').'/agent'));
        }

        return back()->with('status', 'Approved — their link works now, and they’ve been emailed.');
    }

    /** 132: whether people who join from a join page wait for HQ's approval (on by default). */
    public function joining(Request $request, PlatformSettings $settings): RedirectResponse
    {
        Gate::authorize('agents.manage');
        $on = (bool) $request->validate(['approve' => ['required', 'boolean']])['approve'];
        $settings->set('agents', [...(array) $settings->get('agents', []), 'approve_joins' => $on], (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', $on ? 'New agents now wait for approval.' : 'New agents can start straight away.');
    }

    public static function approveJoins(): bool
    {
        return (bool) (((array) app(PlatformSettings::class)->get('agents', []))['approve_joins'] ?? true);
    }

    /** The agent's link as a QR code (SVG), for their marketing. */
    public function qr(string $agent): \Symfony\Component\HttpFoundation\Response
    {
        Gate::authorize('agents.view');
        $a = Agent::query()->findOrFail($agent);
        $svg = (new Writer(new ImageRenderer(new RendererStyle(320, 2), new SvgImageBackEnd)))
            ->writeString(route('agents.link', ['code' => $a->code]));

        return response($svg, 200, ['Content-Type' => 'image/svg+xml', 'Content-Disposition' => 'attachment; filename="agent-'.$a->code.'.svg"']);
    }

    private function act(\Closure $fn, string $done): RedirectResponse
    {
        try {
            $fn();
        } catch (\DomainException $e) {
            throw ValidationException::withMessages(['agent' => $e->getMessage()]);
        }

        return back()->with('status', $done);
    }
}
