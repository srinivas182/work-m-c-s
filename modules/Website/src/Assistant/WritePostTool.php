<?php

declare(strict_types=1);

namespace Wurk\Website\Assistant;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Throwable;
use Wurk\Ai\Contracts\AiUnavailable;
use Wurk\Platform\Contracts\AssistantActionTool;
use Wurk\Platform\Contracts\AssistantRefused;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Ai\PostWriter;
use Wurk\Website\Models\Page;
use Wurk\Website\Support\Pages;
use Wurk\Website\Support\ScheduledPublishing;

/**
 * "Ask WURK" (Sprint 81): "write a post about our December specials and put it up on Friday morning". WURK AI writes
 * the post as a draft first, so the owner reads it in the preview; confirming publishes it now, at the time asked, or
 * keeps it as a draft to check. Cancelled, it simply stays in Website → Blog posts as a draft.
 */
final readonly class WritePostTool implements AssistantActionTool
{
    public function __construct(private PostWriter $writer, private Pages $pages, private ScheduledPublishing $scheduled, private TenantContext $context) {}

    public function name(): string
    {
        return 'write_post';
    }

    public function description(): string
    {
        return 'Write a blog post for the business’s website about a topic the owner gives, and publish it now, at a time they say, or keep it as a draft. '
            .'The owner reads it in a preview first.';
    }

    public function parameters(): array
    {
        return [
            'topic' => 'what the post is about, in the owner’s words, with every detail they gave',
            'when' => '"now", "draft" (they want to check it first), or the date and time to publish as YYYY-MM-DD HH:MM in the business’s time',
        ];
    }

    public function permission(): string
    {
        return 'website.edit';
    }

    public function entitlement(): string
    {
        return 'ai-posts';
    }

    public function preview(array $params): array
    {
        $topic = trim(mb_substr((string) ($params['topic'] ?? ''), 0, 200));
        if (mb_strlen($topic) < 8) {
            throw new AssistantRefused('What should the post be about? Say a bit more — for example “how to make braids last longer”.');
        }
        $when = $this->when($params);
        $page = $this->post($params, $topic);

        $line = $when instanceof CarbonImmutable ? 'Goes live by itself on '.$when->setTimezone($this->context->current()->timezone())->format('l j F, H:i')
            : ($when === 'now' ? 'Goes live on your website as soon as you publish' : 'Kept as a draft for you to check in Website → Blog posts');

        return [
            'summary' => 'A new post: '.$page->title,
            'changes' => [
                $line,
                'Read it in the preview. If you cancel, it stays in Website → Blog posts as a draft.',
            ],
            'preview' => route('tenant.website.preview', ['page' => $page->slug], false),
        ];
    }

    public function apply(array $params): array
    {
        $topic = trim(mb_substr((string) ($params['topic'] ?? ''), 0, 200));
        $when = $this->when($params);
        $page = $this->post($params, $topic);
        $by = Auth::id() === null ? null : (string) Auth::id();
        if ($when === 'now') {
            $this->pages->publish($page, 'Written with Ask WURK', $by);

            return ['done' => 'Done — “'.$page->title.'” is on your website.', 'link' => route('tenant.website.preview', ['page' => $page->slug, 'mode' => 'published'], false),
                'undo' => ['page' => $page->id, 'was' => 'published']];
        }
        if ($when instanceof CarbonImmutable) {
            try {
                $this->scheduled->schedule($page, $when, $by);
            } catch (ValidationException $e) {
                throw new AssistantRefused((string) collect($e->errors())->flatten()->first());
            }

            return ['done' => 'Done — “'.$page->title.'” goes live by itself on '.$when->setTimezone($this->context->current()->timezone())->format('l j F, H:i').'.',
                'link' => route('tenant.website.easy', ['page' => $page->id], false), 'undo' => ['page' => $page->id, 'was' => 'scheduled']];
        }

        return ['done' => 'Done — your draft is in Website → Blog posts. Change anything, then publish it.', 'link' => route('tenant.website.easy', ['page' => $page->id], false),
            'undo' => ['page' => $page->id, 'was' => 'draft']];
    }

    public function undo(array $undo): bool
    {
        $page = Page::query()->whereKey((string) ($undo['page'] ?? ''))->first();
        if ($page === null) {
            return true;
        }
        match ($undo['was'] ?? '') {
            'published' => $this->pages->unpublish($page),
            'scheduled' => $this->scheduled->schedule($page, null, null),
            default => null,
        };

        return true; // the post stays as a draft either way
    }

    /**
     * "now", "draft", or the time to publish.
     *
     * @param  array<string, mixed>  $params
     */
    private function when(array $params): string|CarbonImmutable
    {
        $when = trim((string) ($params['when'] ?? 'draft'));
        if (in_array(strtolower($when), ['now', 'today', 'immediately'], true)) {
            return 'now';
        }
        if ($when === '' || in_array(strtolower($when), ['draft', 'check', 'later'], true)) {
            return 'draft';
        }
        try {
            $at = CarbonImmutable::parse($when, $this->context->current()->timezone())->utc();
        } catch (Throwable) {
            throw new AssistantRefused('When should it go live? Say a day and time — for example “Friday at 8am”.');
        }
        if ($at->lt(now()->addMinutes(4)) || $at->gt(now()->addDays(ScheduledPublishing::MAX_DAYS))) {
            throw new AssistantRefused('Choose a time from a few minutes from now up to '.ScheduledPublishing::MAX_DAYS.' days ahead.');
        }

        return $at;
    }

    /**
     * The post for this request: written once (preview and confirm see the same post).
     *
     * @param  array<string, mixed>  $params
     */
    private function post(array $params, string $topic): Page
    {
        $key = 'ask-wurk-post:'.$this->context->id().':'.substr(hash('sha256', (string) json_encode([$topic])), 0, 32);
        $id = Cache::get($key);
        $page = is_string($id) ? Page::query()->whereKey($id)->first() : null;
        if ($page !== null) {
            return $page;
        }
        try {
            $page = $this->writer->write($topic, Auth::id() === null ? null : (string) Auth::id());
        } catch (AiUnavailable) {
            throw new AssistantRefused('WURK AI couldn’t write it just now. Please try again in a minute.');
        }
        if ($page === null) {
            throw new AssistantRefused('The post came back too short to use. Try a more specific topic.');
        }
        Cache::put($key, $page->id, now()->addHour());

        return $page;
    }
}
