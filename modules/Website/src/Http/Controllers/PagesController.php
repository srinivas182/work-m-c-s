<?php

declare(strict_types=1);

namespace Wurk\Website\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Platform\Support\Undo;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Models\Page;
use Wurk\Website\Models\Site;
use Wurk\Website\Support\LaunchChecklist;
use Wurk\Website\Support\Pages;
use Wurk\Website\Support\ReturnsPolicy;
use Wurk\Website\Support\Templates;
use Wurk\Website\Support\TemplateSwitcher;

/** Owners: the list of website pages. */
final class PagesController
{
    public function __construct(private readonly Pages $pages) {}

    /** Sprint 98: every page live at once — the design as it stands; any page can be edited and published again. */
    public function publishAll(Request $request, Pages $pages): RedirectResponse
    {
        $count = $pages->publishAll('Published all pages', (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', $count === 1 ? 'Your page is live.' : "All {$count} pages are live. Edit any of them whenever you like.");
    }

    public function index(Request $request): Response
    {
        $this->pages->ensureSite();

        return Inertia::render('Website::Pages', [
            'pages' => Page::query()->where('kind', 'page')->orderBy('position')->get()->map(fn (Page $p) => [ // posts are listed under Posts (32)
                'id' => $p->id, 'title' => $p->title, 'slug' => $p->slug, 'is_home' => $p->is_home,
                'published' => $p->published_version_id !== null, 'updated_at' => $p->updated_at?->toIso8601String(),
                // 121.3: a page that came with the design and was never changed — maybe a service the business doesn't offer.
                'from_design' => ! $p->is_home && $p->updated_by === null && $p->draft_revision <= 1 && $p->slug !== 'shop',
            ])->all(),
            'deleted' => Page::onlyTrashed()->where('deleted_at', '>', now()->subDays(Pages::RESTORE_DAYS))->orderByDesc('deleted_at')->get()
                ->map(fn (Page $p) => ['id' => $p->id, 'title' => $p->title, 'deleted_at' => $p->deleted_at?->toIso8601String()])->all(),
            'canPublish' => (bool) $request->user()?->can('website.publish'),
            'base' => route('tenant.website.pages', [], false),
            'design' => $this->design(),
            'checklist' => app(LaunchChecklist::class)->steps(),
            'returns' => app(ReturnsPolicy::class)->status(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:120'], 'slug' => ['nullable', 'string', 'max:80']]);
        $this->pages->create($data['title'], $data['slug'] ?? null, (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', "Page “{$data['title']}” added.");
    }

    /** Write (or rewrite) the returns policy as a draft page, from the country pack and the owner's choices. */
    public function returnsPolicy(Request $request, ReturnsPolicy $policy): RedirectResponse
    {
        $data = $request->validate(['offers' => ['array'], 'offers.*' => ['string', 'in:'.implode(',', array_keys(ReturnsPolicy::OFFERS))], 'confirmed' => ['accepted']],
            ['confirmed.accepted' => __('Tick to confirm you’ve read it — it’s a template, not legal advice.')]);
        $page = $policy->write(array_values(array_map('strval', $data['offers'] ?? [])), true, (string) $request->user()?->getAuthIdentifier());

        return redirect()->route('tenant.website.editor', ['page' => $page->id])->with('status', 'Your returns policy is ready to check. Publish it when you’re happy.');
    }

    public function update(Request $request, string $page): RedirectResponse
    {
        /** @var array{title: string, slug: string, seo_title?: string|null, seo_description?: string|null} $data Larastan 3.16 no longer reads the shape from the rules. */
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'], 'slug' => ['required', 'string', 'max:80'],
            'seo_title' => ['nullable', 'string', 'max:70'], 'seo_description' => ['nullable', 'string', 'max:170'],
        ]);
        $this->pages->update(Page::query()->findOrFail($page), $data);

        return back()->with('status', 'Page saved.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $data = $request->validate(['order' => ['required', 'array'], 'order.*' => ['string']]);
        $this->pages->reorder(array_values(array_map('strval', $data['order'])));

        return back();
    }

    public function home(string $page): RedirectResponse
    {
        $this->pages->setHome(Page::query()->findOrFail($page));

        return back()->with('status', 'Home page changed.');
    }

    public function destroy(string $page): RedirectResponse
    {
        $this->pages->delete($p = Page::query()->findOrFail($page));

        return back()->with('status', 'Page deleted.')->with('undo', Undo::restore('pages', $p->id)); // 128.4: Undo, not "Are you sure?"
    }

    public function restore(string $page): RedirectResponse
    {
        $restored = $this->pages->restoreDeleted($page);

        return back()->with('status', "“{$restored->title}” restored.");
    }

    /** Change design: switch within the category, keeping content. */
    public function switchDesign(Request $request, TemplateSwitcher $switcher): RedirectResponse
    {
        $key = (string) $request->validate(['template' => ['required', 'string']])['template'];
        $switcher->switch($key, (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', 'Design changed. Your content came across — preview it, then publish when you’re happy.');
    }

    /** @return array{current: string|null, options: list<array{key: string, name: string, description: string|null}>}|null */
    private function design(): ?array
    {
        $site = Site::query()->find(app(TenantContext::class)->id());
        if ($site?->category_key === null) {
            return null;
        }
        $category = collect(app(Templates::class)->catalogue())->firstWhere('key', $site->category_key);

        return ['current' => $site->template_key, 'options' => $category['templates'] ?? []];
    }

    /** Confirm (or un-confirm) a launch step that can't be judged from the site itself. */
    public function confirmStep(Request $request, string $step, LaunchChecklist $checklist): RedirectResponse
    {
        abort_unless(in_array($step, LaunchChecklist::CONFIRMABLE, true), 404);
        $checklist->confirm($step, (bool) $request->boolean('done', true), (string) $request->user()?->getAuthIdentifier());

        return back();
    }
}
