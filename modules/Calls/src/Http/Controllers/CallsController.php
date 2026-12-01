<?php

declare(strict_types=1);

namespace Wurk\Calls\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Calls\Models\Call;
use Wurk\Calls\Models\CallNumber;
use Wurk\Calls\Models\CallSettings;
use Wurk\Calls\Support\MissedCalls;
use Wurk\Tenancy\Contracts\TenantContext;

/** Customers → Missed calls (Sprint 35): the business's WURK number, how to forward to it, what callers get, and the calls. */
final readonly class CallsController
{
    public function __construct(private TenantContext $context, private MissedCalls $calls) {}

    public function show(): Response
    {
        $number = CallNumber::query()->where('tenant_id', $this->context->id())->value('number');
        $local = $number === null ? null : '0'.substr((string) $number, 3); // +2787… → 087…

        return Inertia::render('Calls::Calls', [
            'number' => $number,
            // "Forward when I don't answer / I'm busy / my phone's off" on every South African network; ##002# undoes them.
            'codes' => $local === null ? null : ['no_answer' => "**61*{$local}#", 'busy' => "**67*{$local}#", 'unreachable' => "**62*{$local}#", 'cancel' => '##002#'],
            'settings' => $this->calls->settings(),
            'calls' => Call::query()->latest('started_at')->limit(100)->get()->map(fn (Call $c) => ['id' => $c->id, 'caller' => $c->caller, 'at' => $c->started_at->toIso8601String(),
                'seconds' => $c->seconds, 'followed_up' => $c->followed_up, 'summary' => $c->summary, 'transcript' => $c->transcript, 'recording' => $c->recording !== null,
                'handled' => $c->handled_at !== null])->all(),
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $d = $request->validate(['follow_up' => ['required', 'boolean'], 'voicemail' => ['required', 'boolean'], 'greeting' => ['nullable', 'string', 'max:300']]);
        CallSettings::query()->updateOrCreate(['tenant_id' => $this->context->id()], ['follow_up' => (bool) $d['follow_up'], 'voicemail' => (bool) $d['voicemail'],
            'greeting' => ($g = trim(strip_tags((string) ($d['greeting'] ?? '')))) === '' ? null : $g]);

        return back()->with('status', 'Saved.');
    }

    public function handled(string $call): RedirectResponse
    {
        Call::query()->whereKey($call)->update(['handled_at' => now()]);

        return back()->with('status', 'Marked as done.');
    }
}
