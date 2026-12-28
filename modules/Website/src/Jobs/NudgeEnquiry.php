<?php

declare(strict_types=1);

namespace Wurk\Website\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;
use Wurk\Website\Models\Enquiry;
use Wurk\Website\Support\FastReply;

/** Sprint 138: an enquiry nobody has opened after the owner's chosen minutes — remind the team once. */
final class NudgeEnquiry implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public function __construct(public readonly string $tenantId, public readonly string $enquiryId) {}

    public function handle(TenantDirectory $tenants, TenantContext $context): void
    {
        $tenant = $tenants->find($this->tenantId);
        if ($tenant === null) {
            return;
        }
        $context->run($tenant, function (): void {
            $enquiry = Enquiry::query()->find($this->enquiryId);
            if ($enquiry !== null) {
                app(FastReply::class)->nudge($enquiry);
            }
        });
    }
}
