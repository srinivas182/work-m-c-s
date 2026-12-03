<?php

declare(strict_types=1);

namespace Wurk\Website\Support;

use Wurk\Website\Contracts\SampleSites;
use Wurk\Website\Models\Page;

final readonly class DesignSampleSites implements SampleSites
{
    public function publish(string $design): void
    {
        if (Page::query()->where('is_home', true)->whereNotNull('published_version_id')->exists()) {
            return;
        }
        app(SiteBuilder::class)->apply($design);
        foreach (Page::query()->get() as $page) {
            app(Pages::class)->publish($page, 'Sample', null);
        }
    }
}
