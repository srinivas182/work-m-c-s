<?php

declare(strict_types=1);

namespace Wurk\Calls\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Wurk\Calls\Models\Call;
use Wurk\Calls\Support\MissedCalls;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/** The WhatsApp (or SMS) to someone whose call wasn't taken (Sprint 35), sent while they're still on the line. */
final class FollowUpCall implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public function __construct(public string $tenantId, public string $callId) {}

    public function handle(TenantDirectory $tenants, TenantContext $context): void
    {
        $tenant = $tenants->find($this->tenantId);
        if ($tenant !== null) {
            $context->run($tenant, function (): void {
                $call = Call::query()->find($this->callId);
                if ($call !== null && $call->followed_up === null) {
                    app(MissedCalls::class)->followUp($call);
                }
            });
        }
    }
}
