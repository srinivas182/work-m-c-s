<?php

declare(strict_types=1);

namespace Wurk\Marketing\Support;

use Wurk\Ai\Contracts\Ai;
use Wurk\Ai\Contracts\AiUnavailable;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Marketing\Models\Guide;
use Wurk\Platform\Contracts\SearchPings;
use Wurk\Platform\Support\ArticleText;
use Wurk\Security\Contracts\PlatformSettings;

/**
 * Guides on WURK's site (Sprint 32): WURK AI writes a draft a day from a plan of topics × trades; WURK's staff check
 * and publish (or Admin lets them publish themselves). Published guides go in the sitemap and llms.txt, and search
 * engines are told straight away.
 */
final readonly class Guides
{
    /** Questions owners ask, per trade ({for} is the trade, e.g. "salons"). */
    public const ANGLES = [
        'How to get more bookings for {for} without paying for ads',
        'Cutting no-shows for {for}: deposits, reminders and WhatsApp',
        'Pricing for {for} in South Africa: a simple way to work out what to charge',
        'Keeping {for} running through load-shedding',
        'POPIA for {for}: what to do with your customers’ details',
        'Getting more Google reviews for {for}, the honest way',
        'WhatsApp for {for}: replies, bookings and messages customers like',
        'Starting out in {for}: a first-month checklist',
        'What to put on a website for {for} so customers book or buy',
        'Bringing customers back to {for}: loyalty that works',
        'Hiring and rosters for {for}: staff, shifts and paying people right',
        'Quiet months for {for}: ideas that bring in money',
    ];

    public function __construct(private Ai $ai, private PlatformSettings $settings, private AuditLog $audit) {}

    /** @return array{daily: int, auto_publish: bool} */
    public function settings(): array
    {
        $s = (array) $this->settings->get('marketing.content', []);

        return ['daily' => max(0, min(5, (int) ($s['daily'] ?? 1))), 'auto_publish' => (bool) ($s['auto_publish'] ?? false)];
    }

    /** @param array{daily: int, auto_publish: bool} $s */
    public function saveSettings(array $s, ?string $by): void
    {
        $this->settings->set('marketing.content', ['daily' => max(0, min(5, $s['daily'])), 'auto_publish' => $s['auto_publish']], $by);
    }

    /**
     * The next topics nobody has written yet, spread across trades (one trade isn't written about twice in a row).
     *
     * @return list<array{topic: string, industry: string}>
     */
    public function nextTopics(int $count): array
    {
        $used = array_flip(Guide::query()->pluck('topic')->map(fn ($t) => (string) $t)->all());
        $out = [];
        foreach (self::ANGLES as $angle) {
            foreach (IndustryPages::all() as $page) {
                $topic = str_replace('{for}', $page['for'], $angle);
                if (! isset($used[$topic])) {
                    $out[] = ['topic' => $topic, 'industry' => $page['slug']];
                    if (count($out) >= $count) {
                        return $out;
                    }
                }
            }
        }

        return $out;
    }

    /**
     * WURK AI writes a draft for $topic. Null when the answer wasn't usable (nothing is saved).
     *
     * @throws AiUnavailable
     */
    public function write(string $topic, ?string $industry, string $source = 'ai'): ?Guide
    {
        $trade = $industry === null ? null : IndustryPages::bySlug($industry);
        $system = 'You write guides for WURK (wurk.co.za), an all-in-one app for small businesses in South Africa: website, bookings, shop, '
            .'WhatsApp, customers and WURK AI. Help first; mention WURK at most twice, naturally, where it truly solves the problem. '.ArticleText::rules();
        $prompt = 'Topic: '.$topic.($trade ? "\nTrade: {$trade['name']} ({$trade['lead']})" : '');
        $article = ArticleText::fromAi($this->ai->run('content', $system, $prompt, 5000));
        if ($article === null) {
            return null;
        }
        $slug = ArticleText::slug($article['title']);
        $n = 1;
        $base = $slug;
        while (Guide::query()->where('slug', $slug)->exists()) {
            $slug = mb_substr($base, 0, 74).'-'.(++$n);
        }

        return Guide::query()->create([...$article, 'slug' => $slug, 'industry' => $trade['slug'] ?? null, 'topic' => mb_substr($topic, 0, 200),
            'description' => $article['description'] !== '' ? $article['description'] : mb_substr($article['title'], 0, 160), 'status' => 'draft', 'source' => $source]);
    }

    public function publish(Guide $guide, ?string $by): void
    {
        $guide->update(['status' => 'published', 'published_at' => $guide->published_at ?? now(), 'reviewed_by' => $by]);
        $this->audit->record('marketing.guide_published', 'guide', $guide->id, ['by' => $by ?? 'automatic'], ['platform' => true]);
        app(SearchPings::class)->changed(['https://'.config('wurk.domains.root').'/guides/'.$guide->slug, 'https://'.config('wurk.domains.root').'/guides']);
    }

    public function reject(Guide $guide, ?string $by): void
    {
        $guide->update(['status' => 'rejected', 'reviewed_by' => $by]);
        $this->audit->record('marketing.guide_rejected', 'guide', $guide->id, ['by' => $by], ['platform' => true]);
    }

    /** The day's drafts (and publishing, when switched on). Returns how many were written. */
    public function writeToday(): int
    {
        $s = $this->settings();
        $written = 0;
        foreach ($this->nextTopics($s['daily']) as $t) {
            try {
                $guide = $this->write($t['topic'], $t['industry']);
            } catch (AiUnavailable) {
                break; // try again tomorrow
            }
            if ($guide !== null) {
                $written++;
                if ($s['auto_publish']) {
                    $this->publish($guide, null);
                }
            }
        }

        return $written;
    }
}
