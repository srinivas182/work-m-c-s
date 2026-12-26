<?php

declare(strict_types=1);

namespace Wurk\Campaigns\Listeners;

use Illuminate\Support\Facades\DB;
use Wurk\Campaigns\Support\CampaignSender;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Security\Contracts\TrustFlags;
use Wurk\Security\Events\TrustFlagResolved;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/** Sprint 130: WURK HQ checked a first big campaign — approved, it sends now; rejected, it goes back to the drafts. The owner hears either way. */
final readonly class FinishCampaignReview
{
    public function __construct(private TenantDirectory $tenants, private TenantContext $context) {}

    public function handle(TrustFlagResolved $event): void
    {
        if ($event->kind !== TrustFlags::CAMPAIGN_REVIEW || $event->tenantId === null || $event->subjectId === null) {
            return;
        }
        $tenant = $this->tenants->find($event->tenantId);
        if ($tenant === null) {
            return;
        }
        $this->context->run($tenant, function () use ($event, $tenant): void {
            $campaigns = fn () => DB::connection($this->context->connectionName())->table('campaigns')->where('tenant_id', $this->context->id())->where('id', $event->subjectId);
            $row = $campaigns()->first();
            if ($row === null || $row->status !== 'review') {
                return;
            }
            $campaigns()->update(['status' => 'draft', 'updated_at' => now()]);
            $link = 'https://'.config('wurk.domains.app').'/'.$tenant->handle().'/campaigns';
            if (! $event->approved) {
                app(PushNotifications::class)->notify('campaign', __('“:name” wasn’t approved', ['name' => $row->name]),
                    __('WURK didn’t approve this campaign, so it hasn’t been sent. It’s back in your drafts — contact WURK support to find out why.'), $link, 'campaigns.manage');

                return;
            }
            try {
                $n = app(CampaignSender::class)->send((string) $event->subjectId, reviewed: true);
                app(PushNotifications::class)->notify('campaign', __('“:name” is sending', ['name' => $row->name]), __('WURK checked it. Sending to :n customers now.', ['n' => $n]), $link, 'campaigns.manage');
            } catch (\DomainException $e) {
                app(PushNotifications::class)->notify('campaign', __('“:name” didn’t send', ['name' => $row->name]), $e->getMessage(), $link, 'campaigns.manage');
            }
        });
    }
}
