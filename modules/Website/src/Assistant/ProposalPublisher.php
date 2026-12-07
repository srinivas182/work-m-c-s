<?php

declare(strict_types=1);

namespace Wurk\Website\Assistant;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Throwable;
use Wurk\Platform\Contracts\AssistantRefused;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Exceptions\DraftConflict;
use Wurk\Website\Jobs\RenderProductPages;
use Wurk\Website\Jobs\RenderPublishedPage;
use Wurk\Website\Models\Page;
use Wurk\Website\Support\Pages;
use Wurk\Website\Support\ScheduledPublishing;

/**
 * Sprint 83: what happens when the owner says yes to a website change from Ask WURK — publish it now, publish it at a
 * time ("later"), or keep it as a draft to finish in Easy edit ("edit first"). Undo puts each page back exactly as it
 * was (its draft, what visitors saw, and no publishing time), if nobody has changed it since.
 */
final readonly class ProposalPublisher
{
    public function __construct(private Pages $pages, private ScheduledPublishing $scheduled, private TenantContext $context) {}

    /**
     * How the owner chose to finish: "now" (the default), "later" (with a time in the business's own time) or "draft".
     *
     * @param  array<string, mixed>  $params
     * @return array{mode: string, at: CarbonImmutable|null, only: list<int>|null}
     */
    public function options(array $params): array
    {
        $o = (array) ($params['_options'] ?? []);
        $mode = in_array($o['mode'] ?? 'now', ['now', 'later', 'draft'], true) ? (string) ($o['mode'] ?? 'now') : 'now';
        $at = null;
        if ($mode === 'later') {
            try {
                $at = CarbonImmutable::parse((string) ($o['at'] ?? ''), $this->context->current()->timezone())->utc();
            } catch (Throwable) {
                throw new AssistantRefused('When should it go live? Choose a day and time.');
            }
        }
        $only = isset($o['only']) && is_array($o['only']) ? array_values(array_unique(array_map('intval', $o['only']))) : null;

        return ['mode' => $mode, 'at' => $at, 'only' => $only];
    }

    /**
     * Saves each page's new content, then publishes, schedules or leaves it as a draft.
     *
     * @param  array<string, array{title: string, doc: array<string, mixed>, page_id: string|null, revision: int}>  $pages
     * @param  array{mode: string, at: CarbonImmutable|null, only: list<int>|null}  $how
     * @return list<array<string, mixed>> how to undo it
     */
    public function finish(array $pages, array $how, string $note): array
    {
        $by = Auth::id() === null ? null : (string) Auth::id();
        $undo = [];
        foreach ($pages as $p) {
            $page = Page::query()->whereKey((string) $p['page_id'])->first() ?? throw new AssistantRefused('The “'.$p['title'].'” page isn’t there any more.');
            $before = ['page' => $page->id, 'draft' => $page->draft, 'published' => $page->published_version_id, 'scheduled' => $this->scheduled->when($page->id)?->toIso8601String()];
            try {
                $revision = $this->pages->saveDraft($page, $p['doc'], $p['revision'], $by);
            } catch (DraftConflict) {
                throw new AssistantRefused('Someone changed the “'.$p['title'].'” page a moment ago. Ask again and I’ll start from what’s there now.');
            }
            if ($how['mode'] === 'now') {
                $this->pages->publish($page->refresh(), $note, $by);
            } elseif ($how['mode'] === 'later' && $how['at'] !== null) {
                try {
                    $this->scheduled->schedule($page, $how['at'], $by);
                } catch (ValidationException $e) {
                    throw new AssistantRefused((string) collect($e->errors())->flatten()->first());
                }
            }
            $undo[] = [...$before, 'revision' => $revision];
        }

        return $undo;
    }

    /**
     * What to tell the owner.
     *
     * @param  array{mode: string, at: CarbonImmutable|null, only: list<int>|null}  $how
     */
    public function done(array $how, string $what): string
    {
        return match ($how['mode']) {
            'later' => 'Done — '.$what.' goes live by itself on '.$how['at']?->setTimezone($this->context->current()->timezone())->format('l j F, H:i').'.',
            'draft' => 'Saved as a draft — finish it in Easy edit, then publish.',
            default => 'Done — '.$what.' is live.',
        };
    }

    /** @param list<array<string, mixed>> $undo */
    public function undo(array $undo): bool
    {
        $pages = [];
        foreach ($undo as $u) {
            $page = Page::query()->whereKey((string) ($u['page'] ?? ''))->first();
            if ($page === null || $page->draft_revision !== (int) ($u['revision'] ?? -1)) {
                return false; // changed again since: putting it back would lose that
            }
            $pages[] = [$page, $u];
        }
        foreach ($pages as [$page, $u]) {
            $page->update(['draft' => (string) $u['draft'], 'draft_revision' => $page->draft_revision + 1, 'published_version_id' => $u['published'] ?? null]);
            $at = isset($u['scheduled']) && is_string($u['scheduled']) ? CarbonImmutable::parse($u['scheduled']) : null;
            try {
                $this->scheduled->schedule($page, $at !== null && $at->isFuture() ? $at : null, null);
            } catch (ValidationException) {
                $this->scheduled->schedule($page, null, null);
            }
            if (($u['published'] ?? null) !== null) {
                RenderPublishedPage::dispatch($this->context->id(), (string) $u['published']);
            }
            if ($page->is_home) {
                RenderProductPages::dispatch($this->context->id());
            }
        }

        return true;
    }
}
