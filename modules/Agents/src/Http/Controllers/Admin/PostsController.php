<?php

declare(strict_types=1);

namespace Wurk\Agents\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Agents\Models\AgentPost;
use Wurk\Agents\Support\AgentLibrary;
use Wurk\Agents\Support\AgentPosts;
use Wurk\Audit\Contracts\AuditLog;

/** Admin → Agent posts (Sprint 132; 134b the library's tabs): the ready-made posts agents share, with the clicks and sign-ups each brought. */
final class PostsController
{
    public function __construct(private AuditLog $audit) {}

    public function index(): Response
    {
        Gate::authorize('agents.manage');
        $clicks = DB::table('agent_post_clicks')->where('day', '>=', now()->subDays(30)->toDateString())->whereNotNull('post_id')
            ->selectRaw('post_id, sum(clicks) as n')->groupBy('post_id')->pluck('n', 'post_id');

        $joined = app(AgentPosts::class)->joinedByPost(); // 134b: sign-ups per post, all agents

        return Inertia::render('Agents::Admin/Posts', ['posts' => AgentPost::query()->orderBy('position')->orderBy('created_at')->get()->map(fn (AgentPost $p) => [
            'id' => $p->id, 'title' => $p->title, 'caption' => $p->caption, 'audience' => $p->audience, 'published' => $p->published,
            'image' => $p->image_path === null ? null : Storage::disk('public')->url($p->image_path), 'clicks' => (int) ($clicks[$p->id] ?? 0),
            'tab' => $p->tab, 'group' => $p->industry_group, 'reply' => $p->reply, 'design' => $p->image_path === null ? $p->design : null,
            'library' => $p->seed_key !== null, 'joined' => $joined[$p->id] ?? 0,
        ])->all(), 'groups' => AgentLibrary::industries()['groups']]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('agents.manage');
        $d = $this->validated($request, true, null);
        $post = AgentPost::query()->create([...$d, 'image_path' => $this->image($request), 'position' => (int) AgentPost::query()->max('position') + 1]);
        $this->audit->record('agents.post_created', 'agent_post', $post->id, ['title' => $post->title]);

        return back()->with('status', $post->published ? 'Post added — agents can share it now.' : 'Post saved as a draft.');
    }

    public function update(Request $request, string $post): RedirectResponse
    {
        Gate::authorize('agents.manage');
        $p = AgentPost::query()->findOrFail($post);
        $d = $this->validated($request, false, $p);
        if ($request->hasFile('image')) {
            if ($p->image_path !== null) {
                Storage::disk('public')->delete($p->image_path);
            }
            $d['image_path'] = $this->image($request);
        }
        $p->update($d);
        $this->audit->record('agents.post_updated', 'agent_post', $p->id, ['title' => $p->title, 'published' => $p->published]);

        return back()->with('status', 'Saved.');
    }

    public function destroy(string $post): RedirectResponse
    {
        Gate::authorize('agents.manage');
        $p = AgentPost::query()->findOrFail($post);
        if ($p->image_path !== null) {
            Storage::disk('public')->delete($p->image_path);
        }
        DB::table('agent_post_clicks')->where('post_id', $p->id)->delete();
        $p->delete();
        $this->audit->record('agents.post_deleted', 'agent_post', $post, ['title' => $p->title]);

        return back()->with('status', 'Post deleted.');
    }

    /** @return array{title: string, caption: string, audience: string, tab: string, reply: string|null, published: bool} */
    private function validated(Request $request, bool $new, ?AgentPost $post): array
    {
        $tabs = array_values(array_diff(AgentLibrary::TABS, ['spotlight'])); // spotlight posts are made from businesses
        $d = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'caption' => ['required', 'string', 'max:2000'],
            'audience' => ['nullable', 'in:businesses,agents'],
            'tab' => ['nullable', 'in:'.implode(',', $tabs)], // 134b
            'reply' => ['nullable', 'string', 'max:60'],
            'published' => ['required', 'boolean'],
            // A library post is a drawn design, so it needs no picture; HQ's own posts do.
            'image' => [$new ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=600,min_height=600'],
        ], ['image.required' => 'Add an image — posts with a picture get far more clicks.', 'image.dimensions' => 'Use an image at least 600 × 600 pixels.']);
        $tab = is_string($d['tab'] ?? null) ? $d['tab'] : (($d['audience'] ?? $post?->audience) === 'agents' ? 'agents' : ($post !== null && $post->tab !== 'agents' ? $post->tab : 'business'));

        return ['title' => (string) $d['title'], 'caption' => (string) $d['caption'], 'audience' => $tab === 'agents' ? 'agents' : 'businesses', 'tab' => $tab,
            'reply' => array_key_exists('reply', $d) ? (is_string($d['reply']) && trim($d['reply']) !== '' ? trim($d['reply']) : null) : $post?->reply,
            'published' => (bool) $d['published']];
    }

    private function image(Request $request): ?string
    {
        $file = $request->file('image');

        return $file === null ? null : (string) $file->store('agent-posts', 'public');
    }
}
