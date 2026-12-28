<?php

declare(strict_types=1);

namespace Wurk\Website\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Models\HeadlineTest;
use Wurk\Website\Models\Page;
use Wurk\Website\Models\PageVersion;

/**
 * Sprint 137: "Test two headlines". The home page's hero is shown two ways — the words that are published (A) and the
 * owner's second hook (B) — half the visitors each. A visitor is put in a half by a one-way hash of their address and
 * browser with the test's id: nothing is stored, no cookie, and the same person keeps seeing the same version.
 *
 * Every enquiry, booking or order made on the site is counted for the version that visitor saw. Each day the test is
 * checked: after 14 days with at least 150 visits on each side, a version whose enquiry rate is clearly better (a
 * two-sided test at 95%) wins; after 28 days without a clear winner the published words stay. A winning B is put on the
 * page and published, unless the owner has unpublished changes waiting — then it keeps being shown until they publish.
 */
final readonly class HeadlineTests
{
    public const MIN_DAYS = 14;

    public const MAX_DAYS = 28;

    public const MIN_VIEWS = 150;

    private const BOTS = '/bot|crawl|spider|slurp|facebookexternalhit|whatsapp|preview|monitor|curl|wget|python|headless|lighthouse/i';

    public function __construct(private TenantContext $context, private Pages $pages) {}

    /** The business's running test, if any (cached briefly: it's read on every home page visit). */
    public function running(): ?HeadlineTest
    {
        if (! $this->context->has()) {
            return null;
        }
        $id = Cache::remember($this->cacheKey(), 300, fn () => HeadlineTest::query()->where('tenant_id', $this->context->id())->where('status', 'running')->value('id') ?? '');

        return $id === '' ? null : HeadlineTest::query()->whereKey((string) $id)->where('status', 'running')->first();
    }

    /** The latest test for the business (running or finished), for the owner's card. */
    public function latest(): ?HeadlineTest
    {
        return HeadlineTest::query()->where('tenant_id', $this->context->id())->latest('started_at')->first();
    }

    /**
     * Starts a test on the home page's published hero. A is what visitors see now; B must differ.
     *
     * @param  array{heading: string, text?: string|null, primaryLabel?: string|null}  $b
     */
    public function start(string $blockId, array $b, ?string $by): HeadlineTest
    {
        $home = Page::query()->where('is_home', true)->whereNotNull('published_version_id')->first()
            ?? throw ValidationException::withMessages(['b' => 'Publish your home page first — then you can test two headlines.']);
        $hero = $this->hero($this->published($home), $blockId)
            ?? throw ValidationException::withMessages(['b' => 'That section isn’t on your published home page. Publish your changes first.']);
        $a = self::words($hero['props'] ?? []);
        $b = ['heading' => trim($b['heading']), 'text' => trim((string) ($b['text'] ?? '')) ?: $a['text'], 'primaryLabel' => trim((string) ($b['primaryLabel'] ?? '')) ?: $a['primaryLabel']];
        if ($b['heading'] === '' || mb_strlen($b['heading']) > 160 || mb_strlen($b['text']) > 400 || mb_strlen($b['primaryLabel']) > 40) {
            throw ValidationException::withMessages(['b' => 'Give the second headline (up to 160 characters).']);
        }
        if ($b === $a) {
            throw ValidationException::withMessages(['b' => 'The second headline is the same as the one on your site. Pick a different hook.']);
        }
        if ($this->running() !== null) {
            throw ValidationException::withMessages(['b' => 'A test is already running. Stop it first.']);
        }
        $test = HeadlineTest::query()->create(['tenant_id' => $this->context->id(), 'page_id' => $home->id, 'block_id' => $blockId,
            'a' => $a, 'b' => $b, 'started_by' => $by, 'started_at' => now()]);
        Cache::forget($this->cacheKey());

        return $test->refresh();
    }

    public function stop(HeadlineTest $test): void
    {
        if ($test->status === 'running') {
            $test->update(['status' => 'stopped', 'ended_at' => now()]);
            Cache::forget($this->cacheKey());
        }
    }

    /** The owner chooses: A keeps the page as it is; B is put on the page and published. */
    public function keep(HeadlineTest $test, string $version): void
    {
        $test->update(['status' => $version === 'b' ? 'won_b' : 'won_a', 'ended_at' => $test->ended_at ?? now()]);
        Cache::forget($this->cacheKey());
        if ($version === 'b') {
            $this->apply($test);
        }
    }

    /** Which half a visitor is in: 'a' or 'b'. Stable for the person, never stored. */
    public function bucket(Request $request, HeadlineTest $test): string
    {
        return crc32($test->id.'|'.$request->ip().'|'.$request->userAgent()) % 2 === 0 ? 'a' : 'b';
    }

    /** The home page's HTML with version B's words in place of A's (only within the hero's own text). */
    public static function swap(string $body, HeadlineTest $test, string $version): string
    {
        if ($version !== 'b') {
            return $body;
        }
        foreach (['heading', 'text', 'primaryLabel'] as $k) {
            $from = (string) ($test->a[$k] ?? '');
            $to = (string) ($test->b[$k] ?? '');
            if ($from === '' || $from === $to) {
                continue;
            }
            foreach ([self::reactEscape(...), fn (string $s) => htmlspecialchars($s, ENT_QUOTES | ENT_HTML5)] as $esc) {
                $needle = '>'.$esc($from).'<';
                $at = strpos($body, $needle);
                if ($at !== false) {
                    $body = substr_replace($body, '>'.self::reactEscape($to).'<', $at, strlen($needle));
                    break;
                }
            }
        }

        return $body;
    }

    /** A visit to the home page by a person (not a bot), counted for the version they saw. */
    public function recordView(Request $request, HeadlineTest $test, string $version): void
    {
        if ($request->isMethod('GET') && preg_match(self::BOTS, (string) $request->userAgent()) !== 1) {
            HeadlineTest::query()->whereKey($test->id)->where('status', 'running')->increment('views_'.$version);
        }
    }

    /** An enquiry, booking or order made on the site: counted for the version that visitor sees. */
    public function recordLead(Request $request): void
    {
        $test = $this->running();
        if ($test !== null) {
            HeadlineTest::query()->whereKey($test->id)->where('status', 'running')->increment('leads_'.$this->bucket($request, $test));
        }
    }

    /**
     * The daily check. Returns the outcome, or null while it keeps running.
     *
     * @return 'won_a'|'won_b'|'no_winner'|null
     */
    public function decide(HeadlineTest $test): ?string
    {
        if ($test->status !== 'running') {
            return null;
        }
        $days = $test->started_at->diffInDays(now());
        $outcome = null;
        if ($days >= self::MIN_DAYS && min($test->views_a, $test->views_b) >= self::MIN_VIEWS) {
            $z = self::z($test->leads_a, $test->views_a, $test->leads_b, $test->views_b);
            if (abs($z) >= 1.96) {
                $outcome = $z > 0 ? 'won_b' : 'won_a';
            }
        }
        if ($outcome === null && $days >= self::MAX_DAYS) {
            $outcome = 'no_winner';
        }
        if ($outcome === null) {
            return null;
        }
        $test->update(['status' => $outcome, 'ended_at' => now()]);
        Cache::forget($this->cacheKey());
        if ($outcome === 'won_b') {
            $this->apply($test);
        }
        [$title, $body] = self::message($test, $outcome);
        app(PushNotifications::class)->notify('website', $title, $body, route('tenant.website.easy'), 'website.publish');

        return $outcome;
    }

    /**
     * What the owner is told.
     *
     * @return array{0: string, 1: string}
     */
    public static function message(HeadlineTest $test, string $outcome): array
    {
        $rate = fn (int $l, int $v) => $v === 0 ? 0.0 : $l / $v;
        $ra = $rate($test->leads_a, $test->views_a);
        $rb = $rate($test->leads_b, $test->views_b);

        return match ($outcome) {
            'won_b' => ['Your new headline won', '“'.$test->b['heading'].'” brought '.($ra > 0 ? round(($rb / $ra - 1) * 100).'% more' : 'more').' enquiries. It’s now on your home page.'],
            'won_a' => ['Your headline test is done', 'Your current headline brought more enquiries, so it stays.'],
            default => ['Your headline test is done', 'Both headlines did about the same after 28 days, so your current one stays. Try a different hook.'],
        };
    }

    /** Two-proportion z-score of B against A (positive: B converts better). */
    public static function z(int $leadsA, int $viewsA, int $leadsB, int $viewsB): float
    {
        if ($viewsA === 0 || $viewsB === 0) {
            return 0.0;
        }
        $pa = $leadsA / $viewsA;
        $pb = $leadsB / $viewsB;
        $p = ($leadsA + $leadsB) / ($viewsA + $viewsB);
        $se = sqrt($p * (1 - $p) * (1 / $viewsA + 1 / $viewsB));

        return $se === 0.0 ? 0.0 : ($pb - $pa) / $se;
    }

    /** React's text escaping, as the stored page HTML has it. */
    public static function reactEscape(string $s): string
    {
        return str_replace(['&', '<', '>', '"', "'"], ['&amp;', '&lt;', '&gt;', '&quot;', '&#x27;'], $s);
    }

    /**
     * @param  array<string, mixed>  $props
     * @return array{heading: string, text: string, primaryLabel: string}
     */
    public static function words(array $props): array
    {
        return ['heading' => (string) ($props['heading'] ?? ''), 'text' => (string) ($props['text'] ?? ''), 'primaryLabel' => (string) ($props['primaryLabel'] ?? '')];
    }

    /** Puts B's words on the page and publishes — only when the draft is what visitors see, so nothing half-done goes live. */
    private function apply(HeadlineTest $test): void
    {
        $page = Page::query()->find($test->page_id);
        if ($page === null || $page->published_version_id === null) {
            return;
        }
        $published = $this->published($page);
        if (json_decode($page->draft, true) !== $published) {
            return; // the owner has changes waiting: the card offers "Use the winning words"
        }
        foreach ($published['blocks'] ?? [] as $i => $block) {
            if (($block['id'] ?? null) === $test->block_id) {
                $published['blocks'][$i]['props'] = [...(array) ($block['props'] ?? []), ...$test->b];
            }
        }
        $this->pages->saveDraft($page, $published, $page->draft_revision, null);
        $this->pages->publish($page->refresh(), 'Winning headline from your test', null);
        $test->update(['applied' => true]);
    }

    /** @return array<string, mixed> */
    private function published(Page $page): array
    {
        return (array) json_decode((string) PageVersion::query()->whereKey($page->published_version_id)->value('content'), true);
    }

    /**
     * @param  array<string, mixed>  $doc
     * @return array<string, mixed>|null
     */
    private function hero(array $doc, string $blockId): ?array
    {
        foreach ((array) ($doc['blocks'] ?? []) as $block) {
            if (is_array($block) && ($block['id'] ?? null) === $blockId && ($block['type'] ?? null) === 'Hero') {
                return $block;
            }
        }

        return null;
    }

    private function cacheKey(): string
    {
        return 'website:headline-test:'.$this->context->id();
    }
}
