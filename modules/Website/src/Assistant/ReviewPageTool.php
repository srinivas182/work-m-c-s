<?php

declare(strict_types=1);

namespace Wurk\Website\Assistant;

use Wurk\Platform\Contracts\AssistantActionTool;
use Wurk\Platform\Contracts\AssistantRefused;
use Wurk\Website\Models\Page;
use Wurk\Website\Support\Pages;

/**
 * "Ask WURK" (Sprint 83): "check this page and make it better for our December specials" — with a link or the page's
 * name. WURK AI reviews it for that goal and suggests a few separate improvements, each with why. The owner ticks the
 * ones they want, sees them in the preview, then publishes now, later, keeps a draft to finish in Easy edit, or
 * discards. Undo puts the page back.
 */
final readonly class ReviewPageTool implements AssistantActionTool
{
    public function __construct(private SiteEdits $edits, private Pages $pages, private ProposalPublisher $publisher) {}

    public function name(): string
    {
        return 'review_page';
    }

    public function description(): string
    {
        return 'Review one page or post of the business’s website for a goal the owner gives (more bookings, a special, being found on Google, clearer '
            .'prices, more trust…) and suggest improvements, each with why; the owner picks which to make. Use when they ask to check, review or improve a page, '
            .'including when they paste a link to it.';
    }

    public function parameters(): array
    {
        return [
            'page' => 'the link they gave, or the page’s or post’s title ("home" for the home page)',
            'goal' => 'what the page should do better, in the owner’s own words (any language); "more bookings" when they didn’t say',
        ];
    }

    public function permission(): string
    {
        return 'website.edit';
    }

    public function entitlement(): string
    {
        return 'website';
    }

    public function preview(array $params): array
    {
        $this->pages->ensureSite();
        $wanted = trim((string) ($params['page'] ?? ''));
        $found = $this->edits->pagesFor($wanted === '' ? 'home' : $wanted);
        if ($found === null || count($found) !== 1) {
            throw new AssistantRefused($found === null ? 'I couldn’t find that page on your website. Your pages are: '.$this->edits->titles().'.' : 'Which page should I review?');
        }
        $page = $found[0];
        $goal = trim((string) ($params['goal'] ?? '')) ?: 'more bookings';
        $proposal = $this->edits->propose([$page->slug => ['title' => $page->title, 'doc' => $this->edits->current($page), 'page_id' => $page->id, 'revision' => $page->draft_revision]],
            $goal, $this->key($params), true);

        return [
            'summary' => 'Ideas for “'.$page->title.'”: '.mb_substr($goal, 0, 80),
            'changes' => $proposal['changes'],
            'preview' => route('tenant.website.preview', ['page' => $page->is_home ? '' : $page->slug, 'proposal' => $proposal['key']], false),
            'choosable' => $proposal['choosable'],
            'modes' => true,
        ];
    }

    public function apply(array $params): array
    {
        $key = $this->key($params);
        $how = $this->publisher->options($params);
        $proposal = $this->edits->proposal($key, $how['only']) ?? throw new AssistantRefused('The page changed since I reviewed it, or it’s more than an hour old. Ask again and I’ll look at it as it is now.');
        if ($proposal['pages'] === []) {
            throw new AssistantRefused('Tick at least one idea to make.');
        }
        $undo = $this->publisher->finish($proposal['pages'], $how, 'Improved with Ask WURK');
        $this->edits->forget($key);
        $page = Page::query()->whereKey((string) array_values($proposal['pages'])[0]['page_id'])->first();

        return ['done' => $this->publisher->done($how, 'your page'),
            'link' => $how['mode'] === 'draft' && $page !== null ? route('tenant.website.easy', ['page' => $page->id], false)
                : route('tenant.website.preview', ['page' => $page?->is_home ? '' : (string) $page?->slug, 'mode' => $how['mode'] === 'now' ? 'published' : null], false),
            'undo' => ['pages' => $undo]];
    }

    public function undo(array $undo): bool
    {
        return $this->publisher->undo(array_values((array) ($undo['pages'] ?? [])));
    }

    /** @param array<string, mixed> $params */
    private function key(array $params): string
    {
        return substr(hash('sha256', (string) json_encode([$this->name(), $params['page'] ?? '', $params['goal'] ?? ''])), 0, 32);
    }
}
