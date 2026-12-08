<?php

declare(strict_types=1);

namespace Wurk\Ideas\Http\Controllers\Admin;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Wurk\Ai\Contracts\Ai;
use Wurk\Ideas\Console\IdeasWeeklyCommand;
use Wurk\Ideas\Models\Idea;
use Wurk\Ideas\Models\IdeaReward;
use Wurk\Ideas\Models\IdeaTheme;
use Wurk\Ideas\Support\IdeaBoard;
use Wurk\Ideas\Support\IndustryQuestions;
use Wurk\Security\Contracts\PlatformSettings;
use Wurk\Tenancy\Contracts\TenantDirectory;

/** Admin → Owner ideas (Sprint 102): group owners' ideas, move them to live, pay the thank-you credits, export build requests. */
final class IdeasController
{
    public function __construct(private IdeaBoard $board, private TenantDirectory $tenants) {}

    public function index(Request $request, PlatformSettings $settings): Response
    {
        $f = $this->filters($request);
        $ideas = $this->ideaQuery($f)->with('theme')->latest('created_at')->limit(200)->get();
        $names = [];
        foreach ($ideas->pluck('tenant_id')->unique() as $id) {
            $names[(string) $id] = $id === null ? 'Prospect (website chat)' : ($this->tenants->find((string) $id)?->displayName() ?? '—');
        }
        $themes = $this->themeQuery($f)->withCount('ideas')
            ->withCount(['ideas as businesses' => fn ($q) => $q->selectRaw('count(distinct tenant_id)')])
            ->orderByRaw("case status when 'building' then 0 when 'planned' then 1 when 'new' then 2 when 'live' then 3 else 4 end")
            ->orderByDesc('businesses')->limit(200)->get();

        return Inertia::render('Ideas::Admin/Ideas', [
            'filters' => $f,
            'industries' => Idea::query()->distinct()->pluck('category_key')->map(fn ($k) => ['key' => (string) $k, 'name' => IndustryQuestions::industryName($k)])->sortBy('name')->values(),
            'areas' => Idea::AREAS,
            'statuses' => IdeaTheme::STATUSES,
            'ideas' => $ideas->map(fn (Idea $i) => [
                'id' => $i->id, 'business' => $names[(string) $i->tenant_id] ?? '—', 'source' => $i->source, 'industry' => IndustryQuestions::industryName($i->category_key),
                'category' => $i->category_key, 'template' => $i->template_key, 'area' => $i->area, 'need' => $i->need, 'why' => $i->why,
                'answers' => $i->answers ?? [], 'code' => $i->theme?->code, 'theme_id' => $i->theme_id, 'matched_by' => $i->matched_by,
                'state' => $i->state, 'reply' => $i->reply, 'follow_up' => $i->follow_up_of !== null, 'sent' => (string) $i->created_at?->toDateString(),
            ])->values(),
            'themes' => $themes->map(fn (IdeaTheme $t) => [
                'id' => $t->id, 'code' => $t->code, 'title' => $t->title, 'summary' => $t->summary, 'how_it_works' => $t->how_it_works,
                'industry' => IndustryQuestions::industryName($t->category_key), 'area' => $t->area, 'status' => $t->status,
                'ideas' => (int) $t->getAttribute('ideas_count'), 'businesses' => (int) $t->getAttribute('businesses'), 'live_in' => $t->live_in,
                'build_request' => $this->board->buildRequest($t), 'announcement' => $t->status === 'live' ? $this->board->announcement($t) : null,
            ])->values(),
            'rewards' => IdeaReward::query()->with('theme')->where('status', 'owed')->oldest()->limit(100)->get()->map(fn (IdeaReward $r) => [
                'id' => $r->id, 'business' => $this->tenants->find($r->tenant_id)?->displayName() ?? '—', 'code' => $r->theme->code,
                'title' => $r->theme->title, 'kind' => $r->kind, 'credits' => $r->credits,
            ])->values(),
            'counts' => ['new_week' => Idea::query()->where('created_at', '>=', now()->subWeek())->count(), 'loose' => Idea::query()->whereNull('theme_id')->count(), 'owed' => IdeaReward::query()->where('status', 'owed')->count()],
            'rules' => ['first' => IdeaBoard::firstCredits(), 'also' => IdeaBoard::alsoCredits(), 'cap' => IdeaBoard::monthlyCap()],
            'recipients' => IdeasWeeklyCommand::recipients($settings),
        ]);
    }

    public function group(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ideas' => ['required', 'array', 'min:1', 'max:200'], 'ideas.*' => ['string', 'size:26'],
            'theme_id' => ['nullable', 'string', 'size:26', 'exists:idea_themes,id'],
            'title' => ['required_without:theme_id', 'nullable', 'string', 'max:160'],
            'area' => ['nullable', Rule::in(Idea::AREAS)],
        ]);
        $ids = array_values($data['ideas']);
        if (! empty($data['theme_id'])) {
            $this->board->assign($ids, $data['theme_id']);
            Idea::query()->whereIn('id', $ids)->update(['matched_by' => 'hq']);

            return back()->with('status', __('Added to the idea.'));
        }
        $first = Idea::query()->whereIn('id', $ids)->first();
        $theme = $this->board->createTheme((string) $data['title'], null, $first?->category_key, (string) ($data['area'] ?? $first->area ?? 'other'), $ids, (string) $request->user()?->getAuthIdentifier());
        Idea::query()->whereIn('id', $ids)->update(['matched_by' => 'hq']);

        return back()->with('status', __('Grouped as :code.', ['code' => $theme->code]));
    }

    public function autoGroup(Ai $ai): RedirectResponse
    {
        $r = $this->board->autoGroup($ai);
        if ($r['error'] !== null) {
            return back()->with('warning', $r['error']);
        }

        return back()->with('status', __(':n ideas grouped (:new new).', ['n' => $r['grouped'], 'new' => $r['new_themes']]));
    }

    public function update(Request $request, IdeaTheme $theme): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'], 'summary' => ['nullable', 'string', 'max:2000'],
            'how_it_works' => ['nullable', 'string', 'max:2000'], 'status' => ['required', Rule::in(IdeaTheme::STATUSES)],
        ]);
        $this->board->update($theme, $data['title'], $data['summary'] ?? null, $data['status'], (string) $request->user()?->getAuthIdentifier(), $data['how_it_works'] ?? null);

        return back()->with('status', __('Saved.'));
    }

    public function unmatch(Idea $idea): RedirectResponse
    {
        $this->board->unmatch($idea);

        return back()->with('status', __('Taken out of the idea. It waits for you again.'));
    }

    public function pay(Request $request, IdeaReward $reward): RedirectResponse
    {
        $this->board->pay($reward, (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', __(':n credits paid.', ['n' => $reward->credits]));
    }

    public function skip(Request $request, IdeaReward $reward): RedirectResponse
    {
        $this->board->skip($reward, 'Skipped by HQ', (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', __('Skipped.'));
    }

    public function recipients(Request $request, PlatformSettings $settings): RedirectResponse
    {
        $emails = array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', (string) $request->input('recipients', '')) ?: [])));
        validator(['emails' => $emails], ['emails.*' => ['email:rfc', 'max:190']])->validate();
        $settings->set('ideas.recipients', $emails, (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', __('Saved.'));
    }

    /** The filtered ideas as a spreadsheet (one row per numbered idea, with its build request) or the build requests as text. */
    public function export(Request $request): StreamedResponse
    {
        $f = $this->filters($request);
        $themes = $this->themeQuery($f)->withCount(['ideas as businesses' => fn ($q) => $q->selectRaw('count(distinct tenant_id)')])->orderByDesc('businesses')->get();
        $stamp = now()->format('Y-m-d');
        if ($request->query('format') === 'md') {
            $md = "# WURK owners’ ideas — {$stamp} (".$themes->count().")\n\n".$themes->map(fn (IdeaTheme $t) => $this->board->buildRequest($t))->implode("\n\n---\n\n")."\n";

            return response()->streamDownload(fn () => print ($md), "wurk-ideas-{$stamp}.md", ['Content-Type' => 'text/markdown; charset=UTF-8']);
        }

        return response()->streamDownload(function () use ($themes): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\u{FEFF}");
            fputcsv($out, ['Reference', 'Idea', 'Industry', 'Area', 'Status', 'Businesses', 'Build request'], escape: '');
            foreach ($themes as $t) {
                fputcsv($out, array_map(fn ($v) => self::cell((string) $v), [$t->code, $t->title, IndustryQuestions::industryName($t->category_key), $t->area, $t->status, (int) $t->getAttribute('businesses'), $this->board->buildRequest($t)]), escape: '');
            }
            fclose($out);
        }, "wurk-ideas-{$stamp}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Owners' words never become spreadsheet formulas. */
    private static function cell(string $v): string
    {
        return $v !== '' && str_contains('=+-@', $v[0]) ? "'".$v : $v;
    }

    /** @return array{industry: string, area: string, status: string, q: string} */
    private function filters(Request $request): array
    {
        return [
            'industry' => Str::limit((string) $request->query('industry', ''), 60, ''),
            'area' => in_array($request->query('area'), Idea::AREAS, true) ? (string) $request->query('area') : '',
            'status' => in_array($request->query('status'), [...IdeaTheme::STATUSES, 'loose'], true) ? (string) $request->query('status') : '',
            'q' => Str::limit(trim((string) $request->query('q', '')), 80, ''),
        ];
    }

    /**
     * @param  array{industry: string, area: string, status: string, q: string}  $f
     * @return Builder<Idea>
     */
    private function ideaQuery(array $f): Builder
    {
        return Idea::query()
            ->when($f['industry'] !== '', fn ($q) => $q->where('category_key', $f['industry']))
            ->when($f['area'] !== '', fn ($q) => $q->where('area', $f['area']))
            ->when($f['status'] === 'loose', fn ($q) => $q->whereNull('theme_id'))
            ->when(! in_array($f['status'], ['', 'loose'], true), fn ($q) => $q->whereHas('theme', fn ($t) => $t->where('status', $f['status'])))
            ->when($f['q'] !== '', fn ($q) => $q->where('need', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $f['q']).'%'));
    }

    /**
     * @param  array{industry: string, area: string, status: string, q: string}  $f
     * @return Builder<IdeaTheme>
     */
    private function themeQuery(array $f): Builder
    {
        return IdeaTheme::query()
            ->when($f['industry'] !== '', fn ($q) => $q->where('category_key', $f['industry']))
            ->when($f['area'] !== '', fn ($q) => $q->where('area', $f['area']))
            ->when(! in_array($f['status'], ['', 'loose'], true), fn ($q) => $q->where('status', $f['status']))
            ->when($f['q'] !== '', fn ($q) => $q->where('title', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $f['q']).'%'));
    }
}
