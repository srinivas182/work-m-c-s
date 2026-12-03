<?php

declare(strict_types=1);

namespace Wurk\Website\Support;

use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Contracts\SampleSites;
use Wurk\Website\Models\Page;
use Wurk\Website\Models\Site;

final readonly class DesignSampleSites implements SampleSites
{
    public function publish(string $design, bool $refill = false): void
    {
        $live = Page::query()->where('is_home', true)->whereNotNull('published_version_id')->exists();
        if ($live && ! $refill) {
            return;
        }
        if (! $live) {
            app(SiteBuilder::class)->apply($design);
        }
        // 70: a sample business shows the design's example business (its prices, team and words), as the preview does,
        // not the empty placeholders a real owner fills in.
        $published = app(Templates::class)->published($design);
        $sample = (array) ($published['definition']['sample']['blocks'] ?? []);
        if ($published !== null && $sample !== []) {
            // 71: and its opening hours — the design's sample booking hours — shown as confirmed, as an owner would.
            $hours = TemplateBooking::for($published['template'], (array) $published['definition'])['hours'];
            foreach ((array) $published['definition']['pages'] as $def) {
                foreach ((array) ($def['content']['blocks'] ?? []) as $i => $block) {
                    if (($block['type'] ?? '') === 'OpeningHours') {
                        $def['content']['blocks'][$i]['props']['hours'] = $hours;
                    }
                }
                $filled = TemplateDefinition::withSample(LegalPages::fill($def, ['business' => app(TenantContext::class)->current()->displayName()]), $sample);
                Page::query()->where('slug', $def['slug'])->update(['draft' => json_encode($filled)]);
            }
            $site = Site::query()->find(app(TenantContext::class)->id());
            $site?->update(['settings' => [...(array) $site->settings, 'checklist' => [...(array) ($site->settings['checklist'] ?? []), 'hours' => true], 'hours' => $hours]]);
        }
        foreach (Page::query()->get() as $page) {
            app(Pages::class)->publish($page, 'Sample', null);
        }
    }
}
