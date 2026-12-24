<?php

declare(strict_types=1);

namespace Wurk\Crm\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Wurk\Access\Contracts\BranchRestriction;
use Wurk\Crm\Models\Contact;
use Wurk\Crm\Models\Lead;
use Wurk\Platform\Contracts\MenuCounts;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * 129: small numbers in the menu — new leads and new customers since this person last opened Leads or All customers.
 * Only new ones (not every open lead), so the badge means "something came in", and opening the page clears it.
 * Branch managers count only their branches'.
 */
final class CrmMenuCounts
{
    public static function register(MenuCounts $c): void
    {
        $c->registerNew('tenant.leads', function (CarbonImmutable $since): int {
            $limit = self::limit();

            return Lead::query()->whereNull('closed_at')->where('created_at', '>', $since)
                ->when($limit !== null, fn ($b) => $b->whereIn('branch_id', $limit))->count();
        });
        $c->registerNew('tenant.contacts', function (CarbonImmutable $since): int {
            $limit = self::limit();
            $context = app(TenantContext::class);

            return Contact::query()->whereNull('merged_into')->where('created_at', '>', $since)
                ->when($limit !== null, fn ($b) => $b->whereIn('id', DB::connection($context->connectionName())->table('contact_links')
                    ->where('tenant_id', $context->id())->whereIn('branch_id', $limit)->select('contact_id')))->count();
        });
    }

    /** @return list<string>|null */
    private static function limit(): ?array
    {
        return app(BranchRestriction::class)->branchRestriction((string) auth()->id());
    }
}
