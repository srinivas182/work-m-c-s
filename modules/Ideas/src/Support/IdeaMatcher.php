<?php

declare(strict_types=1);

namespace Wurk\Ideas\Support;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;
use Wurk\Ai\Contracts\Ai;
use Wurk\Ideas\Mail\IdeaMail;
use Wurk\Ideas\Models\Idea;
use Wurk\Ideas\Models\IdeaTheme;
use Wurk\Identity\Contracts\PeopleDirectory;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * Repeats handled for HQ (Sprint 102). A new idea is compared with the numbered ideas for its industry:
 * - already built (live): closed with a reply — how it works, and "tell us more" if it doesn't cover the need;
 * - planned or being built: joins it as another vote, and the owner is told it's coming;
 * - the same as a new idea: joins it as another vote, quietly.
 * Ask WURK decides when it's available; otherwise only a close word match counts. When unsure, HQ decides.
 */
final readonly class IdeaMatcher
{
    public function __construct(private Ai $ai, private PeopleDirectory $people, private TenantDirectory $tenants) {}

    public function handle(Idea $idea): ?IdeaTheme
    {
        if ($idea->theme_id !== null) {
            return null;
        }
        $themes = IdeaTheme::query()->where(fn ($q) => $q->whereNull('category_key')->orWhere('category_key', $idea->category_key))
            ->whereNot('status', 'declined')->latest()->limit(60)->get();
        if ($themes->isEmpty()) {
            return null;
        }
        $list = array_values($themes->all());
        [$theme, $how] = $this->byAi($idea, $list) ?? [$this->byWords($idea, $list), 'words'];
        if ($theme === null) {
            return null;
        }
        $idea->forceFill(['theme_id' => $theme->id, 'matched_by' => $how])->save();
        if ($idea->tenant_id === null) {
            return $theme; // a prospect's question: another vote, nobody to reply to
        }
        match ($theme->status) {
            'live' => $this->answer($idea, $theme),
            'planned', 'building' => $this->coming($idea, $theme),
            default => null,
        };

        return $theme;
    }

    /**
     * @param  list<IdeaTheme>  $themes
     * @return array{0: IdeaTheme|null, 1: string}|null null when Ask WURK couldn't say
     */
    private function byAi(Idea $idea, array $themes): ?array
    {
        $prompt = (string) json_encode([
            'idea' => Str::limit($idea->need.($idea->why ? ' — '.$idea->why : ''), 800),
            'existing' => array_map(fn (IdeaTheme $t) => ['code' => $t->code, 'title' => $t->title, 'summary' => Str::limit((string) $t->summary, 300)], $themes),
        ], JSON_UNESCAPED_UNICODE);
        try {
            $raw = $this->ai->run('content', self::PROMPT, $prompt, 200);
        } catch (Throwable) {
            return null;
        }
        $answer = json_decode((string) Str::of($raw)->after('{')->beforeLast('}')->prepend('{')->append('}'), true);
        if (! is_array($answer)) {
            return null;
        }
        $code = is_string($answer['code'] ?? null) && ($answer['sure'] ?? false) === true ? strtoupper($answer['code']) : null;
        foreach ($themes as $t) {
            if ($t->code === $code) {
                return [$t, 'ai'];
            }
        }

        return [null, 'ai'];
    }

    /** @param list<IdeaTheme> $themes */
    private function byWords(Idea $idea, array $themes): ?IdeaTheme
    {
        $words = self::words($idea->need);
        $best = null;
        $score = 0.0;
        foreach ($themes as $t) {
            $theirs = self::words($t->title.' '.$t->summary);
            $shared = count(array_intersect($words, $theirs));
            $union = count(array_unique([...$words, ...$theirs]));
            $s = $union === 0 ? 0 : $shared / $union;
            if ($shared >= 2 && $s >= 0.5 && $s > $score) {
                [$best, $score] = [$t, $s];
            }
        }

        return $best;
    }

    /** @return list<string> */
    private static function words(string $text): array
    {
        preg_match_all('/\p{L}{4,}/u', mb_strtolower($text), $m);

        return array_values(array_unique(array_diff($m[0], ['want', 'would', 'like', 'need', 'please', 'could', 'should', 'have', 'with', 'that', 'this', 'there', 'when', 'they', 'their', 'them', 'from', 'more', 'able', 'clients', 'customers', 'business'])));
    }

    private function answer(Idea $idea, IdeaTheme $theme): void
    {
        $how = trim((string) $theme->how_it_works) !== '' ? trim((string) $theme->how_it_works) : ($theme->summary ?: 'Look for it in your back office, or ask Ask WURK how to use it.');
        $reply = "Thank you for your idea! This is already in WURK: {$theme->title}.\n\nHow it works: {$how}\n\nIf it doesn't cover what you need, tell us more on the Ideas for WURK page — we read every one.";
        $idea->forceFill(['state' => 'answered', 'reply' => $reply, 'replied_at' => now()])->save();
        IdeaNotices::add((string) $idea->tenant_id, $theme->id, 'answered', "Good news: “{$theme->title}” is already in WURK", $reply);
        $this->email($idea, "Already in WURK: {$theme->title}", [$reply]);
    }

    private function coming(Idea $idea, IdeaTheme $theme): void
    {
        $reply = 'Thank you for your idea! Other owners asked for this too, and it’s '.($theme->status === 'building' ? 'being built now' : 'planned').": {$theme->title} ({$theme->code}). We'll tell you when it's live.";
        $idea->forceFill(['reply' => $reply, 'replied_at' => now()])->save();
        $this->email($idea, "Coming to WURK: {$theme->title}", [$reply]);
    }

    /** @param list<string> $lines */
    private function email(Idea $idea, string $subject, array $lines): void
    {
        $email = $idea->identity_id ? ($this->people->contacts([$idea->identity_id])[$idea->identity_id]['email'] ?? null) : null;
        $tenant = $this->tenants->find((string) $idea->tenant_id);
        if ($email !== null && $tenant !== null) {
            Mail::to($email)->queue(new IdeaMail($subject, $lines, route('tenant.ideas', ['tenant' => $tenant->handle()])));
        }
    }

    private const PROMPT = <<<'TXT'
        A small-business owner sent WURK (a business platform) an idea. Decide whether it asks for the same thing as one of the
        existing ideas. Only say it does when you're sure it's the same need, not merely the same topic.
        Answer with JSON only: {"code": "IDEA-XXXXXX" or null, "sure": true or false}
        TXT;
}
