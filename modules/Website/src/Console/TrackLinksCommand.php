<?php

declare(strict_types=1);

namespace Wurk\Website\Console;

use Illuminate\Console\Command;
use Throwable;
use Wurk\Platform\Contracts\JobRequests;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;
use Wurk\Website\Jobs\RenderPublishedPage;
use Wurk\Website\Models\Page;
use Wurk\Website\Models\Site;

/**
 * Sprint 108: "Track my job" in the footer of every business that uses jobs. Sites made before the designs carried the
 * link (Sprint 105), or from designs installed before then, had no way for a customer to find the page. Safe to run
 * again: a footer that already links to /track is left alone, and only published pages are re-rendered (no drafts go live).
 */
final class TrackLinksCommand extends Command
{
    protected $signature = 'website:track-links';

    protected $description = 'Add "Track my job" to the website footer of every business that uses jobs';

    public function handle(TenantDirectory $tenants, TenantContext $context): int
    {
        if (! app()->bound(JobRequests::class)) {
            return self::SUCCESS;
        }
        $added = 0;
        foreach ($tenants->activeIds() as $id) {
            $tenant = $tenants->find($id);
            if ($tenant === null) {
                continue;
            }
            try {
                $added += (int) $context->run($tenant, function () use ($tenant): bool {
                    $site = Site::query()->first();
                    if ($site === null || ! app(JobRequests::class)->usesJobs()) {
                        return false;
                    }
                    $menus = (array) $site->menus;
                    $footer = array_values((array) ($menus['footer'] ?? []));
                    if (collect($footer)->contains(fn ($i) => ($i['href'] ?? null) === '/track')) {
                        return false;
                    }
                    array_unshift($footer, ['label' => 'Track my job', 'type' => 'link', 'href' => '/track']);
                    $site->update(['menus' => [...$menus, 'footer' => array_slice($footer, 0, 12)]]);
                    foreach (Page::query()->whereNotNull('published_version_id')->pluck('published_version_id') as $version) {
                        RenderPublishedPage::dispatch($tenant->tenantId(), (string) $version);
                    }

                    return true;
                });
            } catch (Throwable $e) {
                report($e);
            }
        }
        $this->info("Track my job added to {$added} website".($added === 1 ? '' : 's').'.');

        return self::SUCCESS;
    }
}
