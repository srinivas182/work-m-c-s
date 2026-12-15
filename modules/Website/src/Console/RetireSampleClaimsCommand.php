<?php

declare(strict_types=1);

namespace Wurk\Website\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;
use Wurk\Website\Jobs\RenderPublishedPage;
use Wurk\Website\Models\Page;
use Wurk\Website\Models\PageVersion;
use Wurk\Website\Models\Site;

/**
 * Sprint 113 (S-02, T-03): designs once came with claims a business never made — "Open Saturdays from 07:00" next to
 * its real hours, "Premium braiding hair included" — and the braids design's menu said "Menu" then "The menu". Those
 * exact sample texts are replaced on existing sites (text the owner changed is left alone), and on-site quote forms
 * get the street address question the designs gained in Sprint 110. Published pages are re-rendered as they were
 * published (no drafts go live). Safe to run again.
 */
final class RetireSampleClaimsCommand extends Command
{
    /** Old sample text → what the designs say now. Whole texts only: an owner's own wording never matches. */
    public const CLAIMS = [
        'Open Saturdays from 07:00' => 'Open on Saturdays — see our hours',
        'Premium braiding hair included' => 'Ask us about braiding hair',
        'Premium braiding hair is included unless you bring your own.' => 'Tell us if you’re bringing your own braiding hair — we’ll confirm what’s included when you book.',
        'Open until 20:00 Thu & Fri' => 'Open late some evenings — see our hours',
        'Open 06:00–21:00 daily' => 'Open every day — see our hours',
    ];

    /** The designs whose quote form asks for a street address (Sprint 110): the job is at the customer's place. */
    public const ON_SITE_DESIGNS = ['cleaning-home', 'cleaning-specialist', 'trades-home-services', 'trades-builder-renovations', 'trades-solar-electrical'];

    protected $signature = 'website:retire-sample-claims';

    protected $description = 'Replace old design sample claims on existing sites, and add the street address to on-site quote forms';

    private TenantContext $context;

    public function handle(TenantDirectory $tenants, TenantContext $context): int
    {
        $this->context = $context;
        $changed = 0;
        foreach ($tenants->activeIds() as $id) {
            $tenant = $tenants->find($id);
            if ($tenant === null) {
                continue;
            }
            try {
                $done = (bool) $context->run($tenant, function () use ($tenant): bool {
                    $site = Site::query()->first();
                    if ($site === null) {
                        return false;
                    }
                    $onSite = in_array((string) $site->template_key, self::ON_SITE_DESIGNS, true);
                    $any = $this->menus($site);
                    foreach (Page::query()->get() as $page) {
                        $draft = self::fix((string) $page->draft, $onSite);
                        if ($draft !== null) {
                            $page->forceFill(['draft' => $draft])->save();
                            $any = true;
                        }
                        $version = $page->published_version_id === null ? null : PageVersion::query()->find($page->published_version_id);
                        $published = $version === null ? null : self::fix((string) $version->content, $onSite);
                        if ($version !== null && $published !== null) {
                            // Sprint 114: published versions can't be changed (113 tried, and the live pages kept the old
                            // lines) — the corrected copy goes live as a new version. Only what was live changes: the
                            // owner's unpublished draft edits are not published.
                            DB::connection($this->context->connectionName())->transaction(function () use ($page, $version, $published): void {
                                $new = PageVersion::query()->create([
                                    'page_id' => $page->id,
                                    'number' => (int) PageVersion::query()->where('page_id', $page->id)->max('number') + 1,
                                    'title' => $version->title, 'content' => $published, 'note' => 'Sample lines updated by WURK', 'published_by' => null,
                                ]);
                                Page::query()->whereKey($page->id)->update(['published_version_id' => $new->id]);
                            });
                            $any = true;
                        }
                    }
                    if ($any) {
                        foreach (Page::query()->whereNotNull('published_version_id')->pluck('published_version_id') as $v) {
                            RenderPublishedPage::dispatch($tenant->tenantId(), (string) $v);
                        }
                    }

                    return $any;
                });
                if ($done) {
                    $changed++;
                    $this->line('  '.$tenant->handle().': updated');
                }
            } catch (Throwable $e) {
                report($e);
                $this->warn('  '.$tenant->handle().': not updated — '.$e->getMessage());
            }
        }
        $this->info("Sample lines retired on {$changed} website".($changed === 1 ? '' : 's').'.');

        return self::SUCCESS;
    }

    /** The page's content with old claims replaced and the street address asked — or null when nothing changes. */
    public static function fix(string $json, bool $onSite): ?string
    {
        $doc = json_decode($json, true);
        if (! is_array($doc)) {
            return null;
        }
        $changed = false;
        $walk = function (mixed &$node) use (&$walk, &$changed, $onSite): void {
            if (is_string($node) && isset(self::CLAIMS[$node])) {
                $node = self::CLAIMS[$node];
                $changed = true;

                return;
            }
            if (! is_array($node)) {
                return;
            }
            // Obs 29: "Buy a gift card / voucher" buttons open the gift voucher page, not the visit or booking page.
            foreach ([['primaryLabel', 'primaryHref'], ['secondaryLabel', 'secondaryHref'], ['buttonLabel', 'buttonHref']] as [$label, $href]) {
                if (str_starts_with((string) ($node[$label] ?? ''), 'Buy a gift') && in_array($node[$href] ?? null, ['/visit', '/booking', '/contact'], true)) {
                    $node[$href] = '/gift';
                    $changed = true;
                }
            }
            if ($onSite && ($node['type'] ?? null) === 'QuoteForm' && is_array($node['props']['questions'] ?? null)) {
                $labels = array_map(fn ($q) => mb_strtolower((string) ($q['label'] ?? '')), $node['props']['questions']);
                $suburb = array_search('suburb', $labels, true);
                if ($suburb !== false && ! in_array('street address', $labels, true)) {
                    array_splice($node['props']['questions'], (int) $suburb, 0, [['label' => 'Street address', 'type' => 'short', 'choices' => '', 'required' => 'yes']]);
                    $changed = true;
                }
            }
            foreach ($node as &$child) {
                $walk($child);
            }
        };
        $walk($doc);

        return $changed ? (string) json_encode($doc, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
    }

    /** The braids design's "Menu" → "The menu" (one page twice) reads "Services" → "Price list". */
    private function menus(Site $site): bool
    {
        $menus = (array) $site->menus;
        $header = array_values((array) ($menus['header'] ?? []));
        $changed = false;
        foreach ($header as $i => $item) {
            $first = $item['children'][0] ?? null;
            // A site's menu items point at pages by page_id (the design's by page key); 113 compared the wrong key.
            $target = fn (array $i) => $i['page_id'] ?? $i['page'] ?? null;
            if (($item['label'] ?? null) === 'Menu' && is_array($first) && ($first['label'] ?? null) === 'The menu' && $target($first) !== null && $target($first) === $target($item)) {
                $header[$i]['label'] = 'Services';
                $header[$i]['children'][0]['label'] = 'Price list';
                $changed = true;
            }
        }
        if ($changed) {
            $site->update(['menus' => [...$menus, 'header' => $header]]);
        }

        return $changed;
    }
}
