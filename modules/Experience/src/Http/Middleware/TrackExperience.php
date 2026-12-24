<?php

declare(strict_types=1);

namespace Wurk\Experience\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Wurk\Experience\Models\UxSurvey;
use Wurk\Experience\Models\UxTaskEvent;
use Wurk\Experience\Support\Tasks;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Sprint 127, in a business's back office:
 * - a key task saved without errors is noted (with "first value" the first time), and the next page asks once
 *   "Was that easy?" — never twice in a week for the same task and person;
 * - each part of WURK used counts once a day for adoption and weekly active businesses;
 * - the SUS survey is offered once, after the business's first 14 days.
 * Never fails the request: measuring must not get in an owner's way.
 */
final readonly class TrackExperience
{
    public function __construct(private TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->context->has() || $request->user() === null) {
            return $next($request);
        }
        $tenant = $this->context->id();
        $who = Tasks::who((string) $request->user()->getAuthIdentifier());
        // Before the page is drawn: its props read this (a task done on the last request arrives as a flash).
        $request->attributes->set('wurk.ux', fn () => $this->props($request, $tenant, $who));
        $response = $next($request);
        try {
            if ($request->isMethod('GET')) {
                $this->countDay($tenant, (string) $request->route()?->getName());
            } elseif ($response instanceof RedirectResponse && ! $request->session()->has('errors')
                && ($task = Tasks::forRoute($request->route()?->getName())) !== null) {
                $this->done($request, $tenant, $who, $task);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $response;
    }

    /** @param array{key: string, label: string, target: int, first_value: bool} $task */
    private function done(Request $request, string $tenant, string $who, array $task): void
    {
        $event = UxTaskEvent::query()->create(['tenant_id' => $tenant, 'task' => $task['key'], 'who' => $who, 'created_at' => now()]);
        // The first time a business does each task (time to first value reads the ones marked first_value).
        $first = DB::table('ux_firsts')->insertOrIgnore(['tenant_id' => $tenant, 'task' => $task['key'], 'at' => now()]) === 1;
        $asked = UxTaskEvent::query()->where('who', $who)->where('task', $task['key'])->whereNotNull('rated_at')
            ->where('rated_at', '>=', now()->subDays(7))->exists();
        // 128.3: the first time, "First one done — next: …" leads on to the natural next step.
        $request->session()->flash('ux.task', ['id' => $event->id, 'task' => $task['key'], 'label' => $task['label'], 'ask' => ! $asked,
            'first' => $first, 'next' => $first ? Tasks::next($task['key']) : null]);
    }

    /** Once a day per business and part of WURK (tenant.shop.products → shop). */
    private function countDay(string $tenant, string $route): void
    {
        $module = explode('.', $route)[1] ?? '';
        if ($module === '' || ! preg_match('/^[a-z-]{2,30}$/', $module)) {
            return;
        }
        $day = now($this->context->current()->timezone())->toDateString();
        if (Cache::add("ux:day:$tenant:$day:$module", 1, 90_000)) {
            DB::table('ux_active_days')->insertOrIgnore(['tenant_id' => $tenant, 'day' => $day, 'module' => $module]);
        }
    }

    /** @return array{task: mixed, rate_url: string, signals_url: string, sus: bool, sus_url: string} */
    private function props(Request $request, string $tenant, string $who): array
    {
        $task = $request->session()->get('ux.task');

        return [
            'task' => is_array($task) ? $task : null,
            'rate_url' => route('tenant.ux.rate', [], false),
            'signals_url' => route('tenant.ux.signals', [], false),
            // Not on the same page as a task question: one question at a time.
            'sus' => ! is_array($task) && $this->offerSurvey($tenant, $who),
            'sus_url' => route('tenant.ux.survey', [], false),
        ];
    }

    /** After the business's first 14 days; once answered never again, and "not now" waits 30 days. */
    private function offerSurvey(string $tenant, string $who): bool
    {
        $created = $this->context->current()->createdAt();
        if ($this->context->current()->isDemo() || $created === null || $created > now()->subDays(14)) {
            return false;
        }

        return Cache::remember("ux:sus:$who", 3600, fn (): bool => ! UxSurvey::query()->where('who', $who)
            ->where(fn ($q) => $q->whereNotNull('score')->orWhere('created_at', '>=', now()->subDays(30)))->exists());
    }
}
