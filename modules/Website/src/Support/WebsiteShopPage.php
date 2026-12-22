<?php

declare(strict_types=1);

namespace Wurk\Website\Support;

use Illuminate\Support\Str;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Contracts\ShopPage;
use Wurk\Website\Models\Page;
use Wurk\Website\Models\Site;

/** Sprint 116.1: the website's Shop page — made once, when the business starts selling online. */
final readonly class WebsiteShopPage implements ShopPage
{
    public const SLUG = 'shop';

    public function __construct(private TenantContext $context, private Pages $pages) {}

    public function url(): ?string
    {
        $page = Page::query()->where('slug', self::SLUG)->whereNotNull('published_version_id')->first();

        return $page === null ? null : $this->base().'/'.self::SLUG;
    }

    public function ensure(?string $by): array
    {
        $this->pages->ensureSite();
        $page = Page::query()->where('slug', self::SLUG)->first();
        $created = $page === null;
        if ($page === null) {
            $page = $this->pages->create(__('Shop'), self::SLUG, $by);
            // 123.1: the template's own header (its button, its layout) and footer, so the Shop page looks like every other page.
            [$header, $footer] = $this->frameFromHome();
            $doc = ContentDocument::starter([$header, ['ProductGrid', [
                'heading' => __('Shop'), 'intro' => __('Choose what you like and order online — pay securely, then collect or have it delivered.'),
                'category' => '', 'limit' => 'all', 'layout' => 'grid', 'kicker' => '', 'linkLabel' => '', 'linkHref' => '',
            ]], $footer]);
            $this->pages->saveDraft($page, $doc, $page->refresh()->draft_revision, $by);
        }
        $inMenu = $this->addToMenu($page);
        if ($page->refresh()->published_version_id === null) {
            $this->pages->publish($page, __('Shop page made when you started selling online'), $by);
        }
        $this->markMade();

        return ['url' => $this->base().'/'.self::SLUG, 'created' => $created, 'in_menu' => $inMenu];
    }

    /** Whether the Shop page was made before (the owner may have removed it since: then it isn't made again by itself). */
    public function made(): bool
    {
        return (bool) (Site::query()->find($this->context->id())?->settings['shop_page_made'] ?? false);
    }

    /**
     * The home page's Header and Footer sections with their settings (or plain ones when there's no home page yet).
     *
     * @return array{0: string|array{0: string, 1: array<string, mixed>}, 1: string|array{0: string, 1: array<string, mixed>}}
     */
    private function frameFromHome(): array
    {
        $home = Page::query()->where('is_home', true)->where('kind', 'page')->first();
        $blocks = $home === null ? [] : (array) (json_decode($home->draft, true)['blocks'] ?? []);
        $pick = function (string $type) use ($blocks): string|array {
            foreach ($blocks as $b) {
                if (is_array($b) && ($b['type'] ?? null) === $type && is_array($b['props'] ?? null)) {
                    return [$type, $b['props']];
                }
            }

            return $type;
        };

        return [$pick('Header'), $pick('Footer')];
    }

    private function addToMenu(Page $page): bool
    {
        $site = Site::query()->findOrFail($this->context->id());
        $menus = (array) $site->menus;
        $header = (array) ($menus['header'] ?? []);
        $has = fn (array $items): bool => collect($items)->contains(fn ($i) => ($i['page_id'] ?? null) === $page->id
            || (is_array($i['children'] ?? null) && collect($i['children'])->contains(fn ($c) => ($c['page_id'] ?? null) === $page->id)));
        if ($has($header)) {
            return true;
        }
        if (count($header) >= Menus::LIMITS['header']) {
            return false; // a full menu: the owner chooses what to swap (the Shop page still works, and grids link to it)
        }
        $menus['header'] = [...$header, ['type' => 'page', 'page_id' => $page->id, 'label' => Str::limit(__('Shop'), 40, '')]];
        $site->update(['menus' => $menus]);
        $this->pages->rerenderPublished(); // menus are part of every published page

        return true;
    }

    private function markMade(): void
    {
        $site = Site::query()->findOrFail($this->context->id());
        $site->update(['settings' => [...(array) $site->settings, 'shop_page_made' => true]]);
    }

    private function base(): string
    {
        $scheme = parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https';

        return $scheme.'://'.$this->context->current()->handle().'.'.config('wurk.domains.root');
    }
}
