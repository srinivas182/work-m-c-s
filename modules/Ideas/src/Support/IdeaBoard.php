<?php

declare(strict_types=1);

namespace Wurk\Ideas\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;
use Wurk\Ai\Contracts\Ai;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Credits\Contracts\CreditWallet;
use Wurk\Ideas\Mail\IdeaMail;
use Wurk\Ideas\Models\Idea;
use Wurk\Ideas\Models\IdeaReward;
use Wurk\Ideas\Models\IdeaTheme;
use Wurk\Identity\Contracts\PeopleDirectory;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * Ideas for WURK, HQ's side (Sprint 102): group owners' ideas into numbered ideas (IDEA-…), move them through
 * planned → building → live, tell the owners who asked, and reward them with credits when it ships.
 */
final readonly class IdeaBoard
{
    private const CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'; // no 0/O, 1/I/L

    public function __construct(
        private AuditLog $audit,
        private TenantDirectory $tenants,
        private PeopleDirectory $people,
        private TenantContext $context,
        private CreditWallet $wallet,
    ) {}

    public static function firstCredits(): int
    {
        return (int) config('wurk.ideas.first_credits', 100);
    }

    public static function alsoCredits(): int
    {
        return (int) config('wurk.ideas.also_credits', 20);
    }

    public static function monthlyCap(): int
    {
        return (int) config('wurk.ideas.monthly_cap', 200);
    }

    /**
     * @param  list<string>  $ideaIds
     */
    public function createTheme(string $title, ?string $summary, ?string $category, string $area, array $ideaIds, ?string $by): IdeaTheme
    {
        $theme = IdeaTheme::query()->create([
            'code' => $this->newCode(), 'title' => Str::limit(trim($title), 157), 'summary' => $summary,
            'category_key' => $category ?: null, 'area' => in_array($area, Idea::AREAS, true) ? $area : 'other',
        ]);
        $this->assign($ideaIds, $theme->id);
        $this->audit->record('ideas.theme_created', 'idea_theme', $theme->id, ['code' => $theme->code, 'ideas' => count($ideaIds), 'by' => $by], ['platform' => true]);

        return $theme;
    }

    /** @param  list<string>  $ideaIds */
    public function assign(array $ideaIds, ?string $themeId): int
    {
        return Idea::query()->whereIn('id', $ideaIds)->update(['theme_id' => $themeId]);
    }

    /**
     * Changes an idea's details or where it stands. Owners who asked are told when it's planned, being built or live.
     */
    public function update(IdeaTheme $theme, string $title, ?string $summary, string $status, ?string $by, ?string $howItWorks = null): IdeaTheme
    {
        if (! in_array($status, IdeaTheme::STATUSES, true)) {
            throw ValidationException::withMessages(['status' => 'Unknown status.']);
        }
        $was = $theme->status;
        $theme->forceFill(['title' => Str::limit(trim($title), 157), 'summary' => $summary, 'how_it_works' => $howItWorks])->save();
        if ($status === 'live' && $was !== 'live') {
            $this->ship($theme, null, $by);
        } elseif ($status !== $was) {
            $theme->forceFill(['status' => $status])->save();
            $this->audit->record('ideas.status', 'idea_theme', $theme->id, ['code' => $theme->code, 'from' => $was, 'to' => $status, 'by' => $by], ['platform' => true]);
            if (in_array($status, ['planned', 'building'], true)) {
                $this->tell($theme, $status, $status === 'planned'
                    ? "Planned: {$theme->title}"
                    : "We're building it: {$theme->title}", [
                        $status === 'planned' ? 'Good news: WURK has planned what you asked for.' : 'WURK has started building what you asked for.',
                        "{$theme->code}: {$theme->title}",
                        'We’ll tell you when it’s live.',
                    ]);
            }
        }

        return $theme->refresh();
    }

    /**
     * It's live: owed credits for each business that asked (the first to ask gets more), and everyone who asked told.
     */
    public function ship(IdeaTheme $theme, ?string $release, ?string $by): void
    {
        DB::transaction(function () use ($theme, $release): void {
            $theme->forceFill(['status' => 'live', 'live_in' => $release !== null ? Str::limit($release, 57) : null, 'live_at' => now()])->save();
            $first = true;
            foreach ($theme->ideas()->whereNotNull('tenant_id')->where('state', 'open')->orderBy('created_at')->orderBy('id')->get()->unique('tenant_id') as $idea) {
                IdeaReward::query()->firstOrCreate(['theme_id' => $theme->id, 'tenant_id' => $idea->tenant_id], [
                    'idea_id' => $idea->id, 'kind' => $first ? 'first' : 'also', 'credits' => $first ? self::firstCredits() : self::alsoCredits(),
                ]);
                $first = false;
            }
        });
        $this->audit->record('ideas.shipped', 'idea_theme', $theme->id, ['code' => $theme->code, 'release' => $release, 'by' => $by], ['platform' => true]);
        $this->tell($theme, 'live', "You asked, we built it: {$theme->title}", [
            'What you asked for is now live in WURK.',
            "{$theme->code}: {$theme->title}",
            'Thank you — a thank-you in WURK credits is on its way.',
        ]);
    }

    /** Pays one reward into the business's credits, within the monthly limit per business. */
    public function pay(IdeaReward $reward, ?string $by): void
    {
        if ($reward->status !== 'owed') {
            return;
        }
        $paid = (int) IdeaReward::query()->where('tenant_id', $reward->tenant_id)->where('status', 'paid')->where('paid_at', '>=', now()->startOfMonth())->sum('credits');
        if ($paid + $reward->credits > self::monthlyCap()) {
            throw ValidationException::withMessages(['reward' => 'This business has had '.$paid.' credits for ideas this month; this would pass the limit of '.self::monthlyCap().'. Pay it next month or skip it.']);
        }
        $tenant = $this->tenants->find($reward->tenant_id) ?? throw ValidationException::withMessages(['reward' => 'That business no longer exists.']);
        $code = $reward->theme->code;
        $this->context->run($tenant, fn () => $this->wallet->grant('adjustment', $reward->credits * 1000, 'idea:'.$reward->id, "Thank you for your idea ({$code})", $by));
        $reward->forceFill(['status' => 'paid', 'paid_at' => now(), 'paid_by' => $by])->save();
        IdeaNotices::add($reward->tenant_id, $reward->theme_id, 'rewarded', "Thank you: {$reward->credits} WURK credits for your idea",
            "Your idea helped build “{$reward->theme->title}” ({$code}). We've added {$reward->credits} credits to your account — thank you for making WURK better.");
        $this->audit->record('ideas.rewarded', 'idea_reward', $reward->id, ['tenant' => $reward->tenant_id, 'credits' => $reward->credits, 'code' => $code], ['platform' => true]);
    }

    public function skip(IdeaReward $reward, string $note, ?string $by): void
    {
        if ($reward->status === 'owed') {
            $reward->forceFill(['status' => 'skipped', 'note' => Str::limit($note, 197), 'paid_by' => $by])->save();
        }
    }

    /**
     * The text HQ pastes to have it built: the need, how many owners asked, in their words, which templates, and the
     * line that marks it live when released.
     */
    public function buildRequest(IdeaTheme $theme): string
    {
        $ideas = $theme->ideas()->orderBy('created_at')->get();
        $businesses = $ideas->pluck('tenant_id')->filter()->unique()->count();
        $prospects = $ideas->where('source', 'prospect')->count();
        $templates = $ideas->pluck('template_key')->filter()->countBy()->sortDesc()->map(fn ($n, $t) => "{$t} ({$n})")->implode(', ');
        $lines = [
            "## WURK idea {$theme->code}: {$theme->title}",
            '',
            '- Industry: '.IndustryQuestions::industryName($theme->category_key),
            '- Area: '.$theme->area,
            "- Asked for by {$businesses} business".($businesses === 1 ? '' : 'es').($prospects > 0 ? " and {$prospects} prospect".($prospects === 1 ? '' : 's').' in the website chat' : '').' ('.$ideas->count().' idea'.($ideas->count() === 1 ? '' : 's').')',
            '- Templates they use: '.($templates !== '' ? $templates : 'not known'),
        ];
        if ($theme->summary) {
            $lines = [...$lines, '', $theme->summary];
        }
        $lines = [...$lines, '', 'In the owners’ words:'];
        foreach ($ideas->take(15) as $idea) {
            $lines[] = '- “'.Str::limit(preg_replace('/\s+/', ' ', $idea->need) ?? '', 400).'”'.($idea->why ? ' — why: '.Str::limit(preg_replace('/\s+/', ' ', $idea->why) ?? '', 200) : '');
        }
        $answers = $this->answerTally($ideas);
        if ($answers !== []) {
            $lines = [...$lines, '', 'What they told us about their business:'];
            foreach ($answers as $question => $tally) {
                $lines[] = "- {$question}: {$tally}";
            }
        }

        return implode("\n", [...$lines, '',
            'Please build this into WURK — and into the templates for this industry where it belongs — following the project rules (modules talk through contracts, tests, accessibility).',
            "When it's released, put \"Ships {$theme->code}\" in the commit message: the idea is then marked live, the owners who asked are told, and their thank-you credits are queued.",
        ]);
    }

    /**
     * A draft post for WURK's social media when it ships. Only businesses that said WURK may name them are named.
     */
    public function announcement(IdeaTheme $theme): string
    {
        $named = [];
        $ideas = $theme->ideas()->whereNotNull('tenant_id')->where('may_name', true)->orderBy('created_at')->get()->unique('tenant_id')->take(3);
        $people = $this->people->names(array_values(array_map('strval', $ideas->pluck('identity_id')->filter()->all())));
        foreach ($ideas as $idea) {
            $tenant = $this->tenants->find((string) $idea->tenant_id);
            if ($tenant === null) {
                continue;
            }
            $named[] = $idea->name_as === 'first_name' && isset($people[(string) $idea->identity_id])
                ? Str::before($people[(string) $idea->identity_id], ' ')
                : $tenant->displayName();
        }
        $count = $theme->ideas()->whereNotNull('tenant_id')->distinct()->count('tenant_id');
        $industry = $theme->category_key ? Str::lower(IndustryQuestions::industryName($theme->category_key)).' businesses' : 'businesses';
        $credit = match (true) {
            $named === [] => "suggested by {$count} ".($count === 1 ? 'owner' : 'owners').' on WURK',
            default => 'suggested by '.implode(', ', $named).($count > count($named) ? ' and '.($count - count($named)).' more' : ''),
        };

        return "New on WURK for {$industry}: {$theme->title} — {$credit}. 🎉\nYou asked, we built it. Tell us what your business needs next: Account → Ideas for WURK.";
    }

    /**
     * Ask WURK groups the ideas not yet grouped, per industry: into an existing idea when it's the same need, or a new
     * one. Returns how many ideas were grouped; nothing changes when Ask WURK isn't available.
     *
     * @return array{grouped: int, new_themes: int, error: string|null}
     */
    public function autoGroup(Ai $ai): array
    {
        $grouped = 0;
        $new = 0;
        $loose = Idea::query()->whereNull('theme_id')->orderBy('created_at')->limit(200)->get()->groupBy(fn (Idea $i) => (string) $i->category_key);
        foreach ($loose as $category => $ideas) {
            $themes = IdeaTheme::query()->where(fn ($q) => $category === '' ? $q->whereNull('category_key') : $q->where('category_key', $category))
                ->whereNot('status', 'declined')->latest()->limit(60)->get(['id', 'code', 'title']);
            $prompt = (string) json_encode([
                'existing' => $themes->map(fn ($t) => ['code' => $t->code, 'title' => $t->title])->values(),
                'ideas' => $ideas->map(fn (Idea $i) => ['id' => $i->id, 'area' => $i->area, 'need' => Str::limit($i->need, 500)])->values(),
            ], JSON_UNESCAPED_UNICODE);
            try {
                $raw = $ai->run('content', self::GROUP_PROMPT, $prompt, 3000);
            } catch (Throwable $e) {
                return ['grouped' => $grouped, 'new_themes' => $new, 'error' => 'Ask WURK isn’t available right now — group them by hand.'];
            }
            $groups = json_decode((string) Str::of($raw)->after('[')->beforeLast(']')->prepend('[')->append(']'), true);
            if (! is_array($groups)) {
                continue;
            }
            $known = $ideas->pluck('id')->all();
            foreach ($groups as $g) {
                $ids = array_values(array_intersect(array_map('strval', (array) ($g['ideas'] ?? [])), $known));
                if ($ids === []) {
                    continue;
                }
                $target = is_string($g['code'] ?? null) ? $themes->firstWhere('code', $g['code']) : null;
                if ($target !== null) {
                    $grouped += $this->assign($ids, $target->id);
                } elseif (is_string($g['title'] ?? null) && trim($g['title']) !== '') {
                    $area = (string) ($ideas->firstWhere('id', $ids[0])->area ?? 'other');
                    $this->createTheme($g['title'], is_string($g['summary'] ?? null) ? $g['summary'] : null, (string) $category ?: null, $area, $ids, null);
                    $grouped += count($ids);
                    $new++;
                }
                $known = array_diff($known, $ids);
            }
        }

        return ['grouped' => $grouped, 'new_themes' => $new, 'error' => null];
    }

    private const GROUP_PROMPT = <<<'TXT'
        You group small-business owners' feature requests for WURK, a business platform. Ideas asking for the same need belong
        together even when worded differently. Put an idea in an existing group (by its code) only when it's clearly the same
        need; otherwise make a new group with a short plain title (under 80 characters, what the owner can do, e.g. "Take a
        deposit to secure a booking") and a one-sentence summary. Every idea goes in exactly one group.
        Answer with JSON only: [{"code": "IDEA-XXXXXX" or null, "title": "...", "summary": "...", "ideas": ["<idea id>", ...]}]
        TXT;

    /**
     * @param  Collection<int, Idea>  $ideas
     * @return array<string, string> question => "Always 5, No 2"
     */
    private function answerTally(Collection $ideas): array
    {
        $out = [];
        foreach ($ideas as $idea) {
            foreach ((array) $idea->answers as $key => $answer) {
                $label = IndustryQuestions::for($idea->category_key)[$key]['label'] ?? $key;
                $out[$label][$answer] = ($out[$label][$answer] ?? 0) + 1;
            }
        }

        return array_map(function (array $counts): string {
            arsort($counts);

            return implode(', ', array_map(fn ($a, $n) => "{$a} {$n}", array_keys($counts), $counts));
        }, $out);
    }

    /** Undo an automatic match: the idea goes back to HQ to decide, without the reply. */
    public function unmatch(Idea $idea): void
    {
        $idea->forceFill(['theme_id' => null, 'matched_by' => null, 'state' => 'open'])->save();
    }

    /**
     * The week at HQ, for the Monday email: new ideas by industry, not grouped yet, answered automatically, most asked.
     *
     * @return array{new: int, by_industry: array<string, int>, loose: int, answered: int, top: list<array{code: string, title: string, businesses: int}>, owed: int}
     */
    public function week(): array
    {
        $since = now()->subWeek();
        $new = Idea::query()->where('created_at', '>=', $since);

        return [
            'new' => (clone $new)->count(),
            'by_industry' => (clone $new)->get(['category_key'])->countBy(fn (Idea $i) => IndustryQuestions::industryName($i->category_key))->sortDesc()->all(),
            'loose' => Idea::query()->whereNull('theme_id')->count(),
            'answered' => (clone $new)->where('state', 'answered')->count(),
            'top' => array_values(IdeaTheme::query()->whereIn('status', ['new', 'planned', 'building'])
                ->withCount(['ideas as businesses' => fn ($q) => $q->select(DB::raw('count(distinct tenant_id)'))])
                ->orderByDesc('businesses')->limit(3)->get()
                ->map(fn (IdeaTheme $t) => ['code' => $t->code, 'title' => $t->title, 'businesses' => (int) $t->getAttribute('businesses')])->all()),
            'owed' => IdeaReward::query()->where('status', 'owed')->count(),
        ];
    }

    /** @param  list<string>  $lines */
    private function tell(IdeaTheme $theme, string $kind, string $subject, array $lines): void
    {
        foreach ($theme->ideas()->whereNotNull('tenant_id')->where('state', 'open')->distinct()->pluck('tenant_id') as $tenantId) {
            IdeaNotices::add((string) $tenantId, $theme->id, $kind, $subject, implode(' ', array_filter($lines)));
        }
        $ideas = $theme->ideas()->where('state', 'open')->whereNotNull('identity_id')->get(['tenant_id', 'identity_id'])->unique('identity_id');
        $contacts = $this->people->contacts(array_values(array_map('strval', $ideas->pluck('identity_id')->all())));
        foreach ($ideas as $idea) {
            $email = $contacts[(string) $idea->identity_id]['email'] ?? null;
            $tenant = $this->tenants->find((string) $idea->tenant_id);
            if ($email === null || $tenant === null) {
                continue;
            }
            try {
                Mail::to($email)->queue(new IdeaMail($subject, $lines, route('tenant.ideas', ['tenant' => $tenant->handle()])));
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    private function newCode(): string
    {
        do {
            $code = 'IDEA-';
            for ($i = 0; $i < 6; $i++) {
                $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
        } while (IdeaTheme::query()->where('code', $code)->exists());

        return $code;
    }
}
