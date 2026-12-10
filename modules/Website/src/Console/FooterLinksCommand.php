<?php

declare(strict_types=1);

namespace Wurk\Website\Console;

use Illuminate\Console\Command;
use Throwable;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;
use Wurk\Website\Jobs\RenderPublishedPage;
use Wurk\Website\Models\Page;
use Wurk\Website\Models\Site;
use Wurk\Website\Support\FooterLinks;

/**
 * Sprints 108 and 110: the footer links every customer needs — "Track my job" for businesses that use jobs, and
 * "My account" (bookings, their information, and asking for it to be deleted) where the customer account is on.
 * Sites made before these existed had neither. Safe to run again: links already there are left alone, and only
 * published pages are re-rendered (no drafts go live).
 */
final class FooterLinksCommand extends Command
{
    protected $signature = 'website:footer-links';

    protected $description = 'Add "Track my job" and "My account" to the website footers that should have them';

    public function handle(TenantDirectory $tenants, TenantContext $context): int
    {
        $changed = 0;
        foreach ($tenants->activeIds() as $id) {
            $tenant = $tenants->find($id);
            if ($tenant === null) {
                continue;
            }
            try {
                $changed += (int) $context->run($tenant, function () use ($tenant): bool {
                    $site = Site::query()->first();
                    if ($site === null || ! app(FooterLinks::class)->add($site)) {
                        return false;
                    }
                    foreach (Page::query()->whereNotNull('published_version_id')->pluck('published_version_id') as $version) {
                        RenderPublishedPage::dispatch($tenant->tenantId(), (string) $version);
                    }

                    return true;
                });
            } catch (Throwable $e) {
                report($e);
            }
        }
        $this->info("Footer links added to {$changed} website".($changed === 1 ? '' : 's').'.');

        return self::SUCCESS;
    }
}
