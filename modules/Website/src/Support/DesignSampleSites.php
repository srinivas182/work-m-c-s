<?php

declare(strict_types=1);

namespace Wurk\Website\Support;

use Wurk\Tenancy\Contracts\TenantContext;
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
        // 70: a sample business shows the design's example business (its prices, team and words), as the preview does,
        // not the empty placeholders a real owner fills in.
        $published = app(Templates::class)->published($design);
        $sample = (array) ($published['definition']['sample']['blocks'] ?? []);
        if ($published !== null && $sample !== []) {
            foreach ((array) $published['definition']['pages'] as $def) {
                $filled = TemplateDefinition::withSample(LegalPages::fill($def, ['business' => app(TenantContext::class)->current()->displayName()]), $sample);
                Page::query()->where('slug', $def['slug'])->update(['draft' => json_encode($filled)]);
            }
        }
        foreach (Page::query()->get() as $page) {
            app(Pages::class)->publish($page, 'Sample', null);
        }
    }
}
