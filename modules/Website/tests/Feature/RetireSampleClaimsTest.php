<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Queue;
use Tests\Support\InteractsWithShards;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Jobs\RenderPublishedPage;
use Wurk\Website\Models\Page;
use Wurk\Website\Models\PageVersion;
use Wurk\Website\Models\Site;
use Wurk\Website\Support\Pages;
use Wurk\Website\Support\SiteBuilder;

uses(InteractsWithShards::class);

/**
 * Sprint 114 (S-02 retest): a site made from the braids design before Sprint 112 has the old sample lines published.
 * Published versions can't change, so the corrected copy goes live as a new version — the owner's unpublished draft
 * edits stay unpublished — and the "Menu → The menu" dropdown (menu items point at pages by page_id) is renamed.
 */
it('takes old sample lines off the LIVE pages of an existing site, and fixes the braids menu', function () {
    $this->artisan('website:install-templates', ['--only' => ['salon-hair-braids']]);
    $this->createShards(1);
    $glow = $this->createTenant('glow-hair-studio');
    $ctx = app(TenantContext::class);
    $ctx->run($glow, function () {
        app(SiteBuilder::class)->apply('salon-hair-braids');
        // As the site was before Sprint 112: the old lines and the old menu, published.
        // (Sprint 133b: the braids design was rebuilt, so the old lines and menu are put back by hand.)
        $home = Page::query()->where('is_home', true)->firstOrFail();
        $doc = json_decode($home->draft, true);
        $at = collect($doc['blocks'])->search(fn (array $b) => $b['type'] === 'Hero');
        $doc['blocks'][$at]['props']['facts'] = [['text' => 'Open Saturdays from 07:00'], ['text' => 'Premium braiding hair included'], ['text' => 'R150 deposit, off your total']];
        $home->forceFill(['draft' => json_encode($doc, JSON_UNESCAPED_UNICODE)])->save();
        app(Pages::class)->publish($home, null, null);
        $site = Site::query()->first();
        $menus = $site->menus;
        $first = $menus['header'][0];
        $menus['header'][0] = [...$first, 'label' => 'Menu', 'children' => [[...$first, 'label' => 'The menu']]];
        $site->update(['menus' => $menus]);
        // The owner's later, unpublished edit.
        $home->refresh()->forceFill(['draft' => str_replace('R150 deposit, off your total', 'Owner draft edit', $home->draft)])->save();
    });
    Queue::fake();

    $this->artisan('website:retire-sample-claims')->expectsOutputToContain('glow-hair-studio: updated')->assertSuccessful();

    $ctx->run($glow, function () {
        $home = Page::query()->where('is_home', true)->firstOrFail();
        $live = (string) PageVersion::query()->findOrFail($home->published_version_id)->content;
        expect($live)->not->toContain('Open Saturdays from 07:00')->not->toContain('Premium braiding hair included')
            ->and(json_decode($live, true))->not->toBeNull()
            ->and($live)->not->toContain('Owner draft edit') // the owner's draft isn't published
            ->and(PageVersion::query()->findOrFail($home->published_version_id)->note)->toBe('Sample lines updated by WURK')
            ->and($home->draft)->toContain('Owner draft edit')->not->toContain('Open Saturdays from 07:00');
        $header = Site::query()->first()->menus['header'][0];
        expect($header['label'])->toBe('Services')->and($header['children'][0]['label'])->toBe('Price list');
    });
    Queue::assertPushed(RenderPublishedPage::class);

    $this->artisan('website:retire-sample-claims')->expectsOutputToContain('Sample lines retired on 0 websites')->assertSuccessful(); // nothing left
});
