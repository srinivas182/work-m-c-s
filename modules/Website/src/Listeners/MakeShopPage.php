<?php

declare(strict_types=1);

namespace Wurk\Website\Listeners;

use Throwable;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;
use Wurk\Website\Contracts\CatalogChanged;
use Wurk\Website\Contracts\ProductCatalog;
use Wurk\Website\Models\Page;
use Wurk\Website\Models\PageVersion;
use Wurk\Website\Support\WebsiteShopPage;

/**
 * Sprint 116.1: the first product goes on sale while the website is live — the Shop page appears by itself (once: if
 * the owner removes it later, it isn't made again). A website already showing products somewhere is left as it is.
 */
final readonly class MakeShopPage
{
    public function __construct(private TenantDirectory $tenants, private TenantContext $context) {}

    public function handle(CatalogChanged $event): void
    {
        $tenant = $this->tenants->find($event->tenantId);
        if ($tenant === null) {
            return;
        }
        $this->context->run($tenant, function (): void {
            try {
                $shop = app(WebsiteShopPage::class);
                $live = Page::query()->where('is_home', true)->whereNotNull('published_version_id')->exists();
                if ($live && ! $shop->made() && ! $this->showsProducts() && app(ProductCatalog::class)->published() !== []) {
                    $shop->ensure(null);
                }
            } catch (Throwable $e) {
                report($e); // the product is saved either way; the owner can still use "Start selling online"
            }
        });
    }

    private function showsProducts(): bool
    {
        foreach (Page::query()->whereNotNull('published_version_id')->pluck('published_version_id') as $version) {
            if (str_contains((string) PageVersion::query()->whereKey($version)->value('content'), '"type":"ProductGrid"')) {
                return true;
            }
        }

        return false;
    }
}
