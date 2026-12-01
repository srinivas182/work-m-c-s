<?php

declare(strict_types=1);

namespace Wurk\Calls\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Http;
use Wurk\Calls\Models\Call;
use Wurk\Calls\Support\MissedCalls;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/** A caller's voice message (Sprint 35): fetched from the provider, turned into text and a summary for the owner. */
final class TranscribeVoicemail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public function __construct(public string $tenantId, public string $callId) {}

    public function handle(TenantDirectory $tenants, TenantContext $context): void
    {
        $tenant = $tenants->find($this->tenantId);
        if ($tenant === null) {
            return;
        }
        $context->run($tenant, function (): void {
            $call = Call::query()->find($this->callId);
            if ($call === null || $call->recording === null || $call->transcript !== null) {
                return;
            }
            $r = Http::timeout(30)->get($call->recording)->throw();
            app(MissedCalls::class)->voicemail($call, $r->body(), (string) ($r->header('Content-Type') ?: 'audio/mpeg'));
        });
    }
}
