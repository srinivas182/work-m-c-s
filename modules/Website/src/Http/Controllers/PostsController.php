<?php

declare(strict_types=1);

namespace Wurk\Website\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Ai\Contracts\AiUnavailable;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Ai\PostWriter;
use Wurk\Website\Models\Page;
use Wurk\Website\Support\ScheduledPublishing;

/** Website → Blog posts (Sprint 32): ideas, a post written by WURK AI as a draft to check, and a draft every week if wanted. */
final readonly class PostsController
{
    public function __construct(private PostWriter $writer) {}

    public function index(Request $request): Response
    {
        $ideas = [];
        $ideasError = null;
        $ai = self::aiIncluded();
        if ($ai && $request->boolean('ideas')) {
            try {
                $ideas = $this->writer->ideas();
            } catch (AiUnavailable) {
                $ideasError = 'WURK AI couldn’t suggest ideas just now. Try again, or type your own topic.';
            }
        }

        $posts = Page::query()->where('kind', 'post')->orderByRaw('posted_at is null desc')->orderByDesc('posted_at')->orderByDesc('created_at')->get();
        $scheduled = app(ScheduledPublishing::class)->forPages(array_values(array_map('strval', $posts->pluck('id')->all()))); // 81

        return Inertia::render('Website::Posts', [
            'posts' => $posts->map(fn (Page $p) => ['id' => $p->id, 'title' => $p->title, 'slug' => $p->slug, 'published' => $p->published_version_id !== null,
                'date' => ($p->posted_at ?? $p->created_at)?->toIso8601String(), 'scheduled_at' => $scheduled[$p->id] ?? null])->all(),
            'settings' => $this->writer->settings(),
            'ideas' => $ideas,
            'ideasError' => $ideasError,
            'aiIncluded' => $ai, // Sprint 67: posts written by WURK AI are their own switch (Grow and Pro)
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! self::aiIncluded()) {
            return back()->with('warning', 'Posts written by WURK AI aren’t in your package. You can still write your own posts.');
        }
        $d = $request->validate(['topic' => ['required', 'string', 'min:8', 'max:200'], 'notes' => ['nullable', 'string', 'max:3000']], ['topic.min' => 'Say a bit more about what the post is about.']);
        try {
            $page = $this->writer->write((string) $d['topic'], (string) $request->user()?->getAuthIdentifier(), isset($d['notes']) ? (string) $d['notes'] : null); // 121.4: the owner's own words
        } catch (AiUnavailable) {
            return back()->with('warning', 'WURK AI couldn’t write it just now. Try again in a minute.');
        }
        if ($page === null) {
            return back()->with('warning', 'The post came back too short to use. Try a more specific topic.');
        }

        // 81: straight to Easy edit, where they tap to change anything, then publish now or later.
        return redirect()->route('tenant.website.easy', ['page' => $page->id])->with('status', 'Your post is ready to check. Change anything, then publish it now or later.');
    }

    public function settings(Request $request): RedirectResponse
    {
        if (! self::aiIncluded()) {
            return back()->with('warning', 'Weekly posts by WURK AI aren’t in your package.');
        }
        $d = $request->validate(['weekly' => ['required', 'boolean'], 'auto_publish' => ['required', 'boolean']]);
        $this->writer->saveSettings(['weekly' => (bool) $d['weekly'], 'auto_publish' => (bool) $d['weekly'] && (bool) $d['auto_publish']], (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', ! $d['weekly'] ? 'Saved. No weekly posts.' : ($d['auto_publish'] ? 'Saved. A new post publishes itself every week.' : 'Saved. Every Monday a new post waits for you to check.'));
    }

    /** Whether posts written by WURK AI are in the business's package (Sprint 67). */
    public static function aiIncluded(): bool
    {
        return app(Entitlements::class)->entitled(app(TenantContext::class)->id(), 'ai-posts');
    }
}
