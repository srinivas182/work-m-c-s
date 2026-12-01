<?php

declare(strict_types=1);

namespace Wurk\Website\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Ai\Contracts\AiUnavailable;
use Wurk\Website\Ai\PostWriter;
use Wurk\Website\Models\Page;

/** Website → Posts (Sprint 32): ideas, a post written by WURK AI as a draft to check, and a draft every week if wanted. */
final readonly class PostsController
{
    public function __construct(private PostWriter $writer) {}

    public function index(Request $request): Response
    {
        $ideas = [];
        $ideasError = null;
        if ($request->boolean('ideas')) {
            try {
                $ideas = $this->writer->ideas();
            } catch (AiUnavailable) {
                $ideasError = 'WURK AI couldn’t suggest ideas just now. Try again, or type your own topic.';
            }
        }

        return Inertia::render('Website::Posts', [
            'posts' => Page::query()->where('kind', 'post')->orderByRaw('posted_at is null desc')->orderByDesc('posted_at')->orderByDesc('created_at')->get()
                ->map(fn (Page $p) => ['id' => $p->id, 'title' => $p->title, 'slug' => $p->slug, 'published' => $p->published_version_id !== null,
                    'date' => ($p->posted_at ?? $p->created_at)?->toIso8601String()])->all(),
            'settings' => $this->writer->settings(),
            'ideas' => $ideas,
            'ideasError' => $ideasError,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $topic = (string) $request->validate(['topic' => ['required', 'string', 'min:8', 'max:200']], ['topic.min' => 'Say a bit more about what the post is about.'])['topic'];
        try {
            $page = $this->writer->write($topic, (string) $request->user()?->getAuthIdentifier());
        } catch (AiUnavailable) {
            return back()->with('warning', 'WURK AI couldn’t write it just now. Try again in a minute.');
        }
        if ($page === null) {
            return back()->with('warning', 'The post came back too short to use. Try a more specific topic.');
        }

        return redirect()->route('tenant.website.editor', ['page' => $page->id])->with('status', 'Your post is ready to check. Change anything, then publish it.');
    }

    public function settings(Request $request): RedirectResponse
    {
        $d = $request->validate(['weekly' => ['required', 'boolean'], 'auto_publish' => ['required', 'boolean']]);
        $this->writer->saveSettings(['weekly' => (bool) $d['weekly'], 'auto_publish' => (bool) $d['weekly'] && (bool) $d['auto_publish']], (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', ! $d['weekly'] ? 'Saved. No weekly posts.' : ($d['auto_publish'] ? 'Saved. A new post publishes itself every week.' : 'Saved. Every Monday a new post waits for you to check.'));
    }
}
