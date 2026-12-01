<?php

declare(strict_types=1);

namespace Wurk\Marketing\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Ai\Contracts\AiUnavailable;
use Wurk\Marketing\Models\Guide;
use Wurk\Marketing\Support\Guides;
use Wurk\Marketing\Support\IndustryPages;
use Wurk\Platform\Support\ArticleText;

/** Admin → Guides (Sprint 32): check WURK AI's drafts, change anything, publish or reject; how many a day; publish by itself. */
final readonly class GuidesController
{
    public function __construct(private Guides $guides) {}

    public function index(): Response
    {
        $rows = Guide::query()->orderByRaw("case status when 'draft' then 0 when 'published' then 1 else 2 end")->latest()->limit(200)->get();

        return Inertia::render('Marketing::Admin/Guides', [
            'guides' => $rows->map(fn (Guide $g) => ['id' => $g->id, 'title' => $g->title, 'description' => $g->description, 'slug' => $g->slug, 'status' => $g->status,
                'industry' => $g->industry, 'topic' => $g->topic, 'body' => $g->body, 'faq' => $g->faq ?? [], 'source' => $g->source,
                'created_at' => $g->created_at?->toIso8601String(), 'published_at' => $g->published_at?->toIso8601String()])->all(),
            'settings' => $this->guides->settings(),
            'next' => $this->guides->nextTopics(5),
            'industries' => array_map(fn (array $p) => ['slug' => $p['slug'], 'name' => $p['name']], IndustryPages::all()),
            'publicBase' => 'https://'.config('wurk.domains.root').'/guides/',
        ]);
    }

    public function settings(Request $request): RedirectResponse
    {
        $d = $request->validate(['daily' => ['required', 'integer', 'min:0', 'max:5'], 'auto_publish' => ['required', 'boolean']]);
        $this->guides->saveSettings(['daily' => (int) $d['daily'], 'auto_publish' => (bool) $d['auto_publish']], (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', $d['auto_publish'] ? 'Saved. New guides now publish themselves.' : 'Saved. New guides wait for you to publish them.');
    }

    /** "Write one now" about a topic of the staff member's choosing. */
    public function write(Request $request): RedirectResponse
    {
        $d = $request->validate(['topic' => ['required', 'string', 'min:8', 'max:200'], 'industry' => ['nullable', 'string', 'in:'.implode(',', IndustryPages::slugs())]]);
        try {
            $guide = $this->guides->write($d['topic'], $d['industry'] ?? null, 'staff');
        } catch (AiUnavailable) {
            return back()->with('warning', 'WURK AI couldn’t write it just now. Try again in a minute.');
        }

        return back()->with($guide === null ? 'warning' : 'status', $guide === null ? 'The draft came back too thin to use. Try a more specific topic.' : 'Draft ready: “'.$guide->title.'”.');
    }

    public function update(Request $request, string $guide): RedirectResponse
    {
        $g = Guide::query()->findOrFail($guide);
        $d = $request->validate(['title' => ['required', 'string', 'max:120'], 'description' => ['required', 'string', 'max:170'], 'body' => ['required', 'string', 'min:200', 'max:'.ArticleText::MAX],
            'faq' => ['array', 'max:8'], 'faq.*.q' => ['required', 'string', 'max:200'], 'faq.*.a' => ['required', 'string', 'max:800']]);
        $g->update(['title' => trim(strip_tags($d['title'])), 'description' => trim(strip_tags($d['description'])), 'body' => ArticleText::clean($d['body']),
            'faq' => array_values(array_map(fn ($f) => ['q' => trim(strip_tags($f['q'])), 'a' => trim(strip_tags($f['a']))], (array) ($d['faq'] ?? [])))]);

        return back()->with('status', 'Saved.');
    }

    public function publish(Request $request, string $guide): RedirectResponse
    {
        $this->guides->publish(Guide::query()->findOrFail($guide), (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', 'Published. Search engines have been told.');
    }

    public function reject(Request $request, string $guide): RedirectResponse
    {
        $this->guides->reject(Guide::query()->findOrFail($guide), (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', 'Rejected. The topic won’t be written again.');
    }
}
