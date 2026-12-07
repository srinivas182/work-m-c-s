<?php

declare(strict_types=1);

namespace Wurk\Website\Console;

use Illuminate\Console\Command;
use Wurk\Tenancy\Contracts\TenantDirectory;
use Wurk\Website\Jobs\RenderProductPages;

/**
 * Weekly (Sprint 89): product pages are rendered ahead of time, so what changes with orders rather than edits — "Often
 * bought together" — is refreshed once a week for every business.
 */
final class RenderProductsCommand extends Command
{
    protected $signature = 'website:render-products';

    protected $description = 'Re-render every business’s product pages (weekly: keeps "Often bought together" fresh)';

    public function handle(TenantDirectory $tenants): int
    {
        $n = 0;
        foreach ($tenants->activeIds() as $id) {
            RenderProductPages::dispatch($id);
            $n++;
        }
        $this->info("Queued product pages for {$n} businesses.");

        return self::SUCCESS;
    }
}
