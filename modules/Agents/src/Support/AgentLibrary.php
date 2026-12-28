<?php

declare(strict_types=1);

namespace Wurk\Agents\Support;

use Illuminate\Support\Facades\DB;
use Wurk\Agents\Models\AgentPost;

/**
 * Sprint 134b: the Share & Earn post library that ships with WURK (modules/Agents/resources/library). Each post is a
 * design — drawn in the agent's browser with their own link on the picture — plus a caption whose first line is the
 * hook and whose last line asks for a reply.
 */
final class AgentLibrary
{
    /** The tabs, in the order agents see them. Spotlight posts are made from businesses whose owners said yes. */
    public const TABS = ['agents', 'business', 'industry', 'questions', 'tips', 'myths', 'moments', 'spotlight'];

    public const LAYOUTS = ['photo', 'poll', 'ask', 'list', 'myth', 'stat'];

    public const THEMES = ['orange', 'violet', 'green', 'ink', 'cream', 'blue', 'yellow', 'rose'];

    /** @return list<array<string, mixed>> */
    public static function posts(): array
    {
        /** @var list<array<string, mixed>> */
        return require dirname(__DIR__, 2).'/resources/library/posts.php';
    }

    /** @return array{groups: array<string, array{label: string, industries: list<string>}>, words: array<string, string>} */
    public static function industries(): array
    {
        /** @var array{groups: array<string, array{label: string, industries: list<string>}>, words: array<string, string>} */
        return require dirname(__DIR__, 2).'/resources/library/industries.php';
    }

    /**
     * @param  array<string, mixed>  $p
     * @return array<string, mixed> the picture's design, from a library entry
     */
    public static function design(array $p): array
    {
        return array_filter(['layout' => $p['lay'], 'theme' => $p['th'], 'kicker' => $p['kick'] ?? null, 'headline' => $p['h'] ?? null,
            'sub' => $p['sub'] ?? null, 'photo' => $p['ph'] ?? null, 'items' => $p['items'] ?? null, 'myth' => $p['myth'] ?? null,
            'fact' => $p['fact'] ?? null, 'big' => $p['big'] ?? null], fn ($v) => $v !== null);
    }

    /** Adds the library posts this installation hasn't had yet (published), and returns how many. Never touches the rest. */
    public function sync(): int
    {
        $had = DB::table('agent_post_library')->pluck('seed_key')->flip();
        $added = 0;
        foreach (self::posts() as $i => $p) {
            $key = (string) $p['k'];
            if (isset($had[$key])) {
                continue;
            }
            DB::transaction(function () use ($p, $i, $key): void {
                AgentPost::query()->where('seed_key', $key)->exists() || AgentPost::query()->create([
                    'seed_key' => $key,
                    'title' => mb_substr(trim(str_replace(['[', ']'], '', (string) ($p['h'] ?? $p['myth']))), 0, 120),
                    'caption' => (string) $p['cap'],
                    'reply' => (string) $p['reply'],
                    'audience' => $p['tab'] === 'agents' ? 'agents' : 'businesses',
                    'tab' => (string) $p['tab'],
                    'industry_group' => $p['group'] ?? null,
                    'industries' => $p['ind'] ?? null,
                    'design' => self::design($p),
                    'published' => true,
                    'position' => 100 + (int) $i, // after anything HQ added by hand
                ]);
                DB::table('agent_post_library')->insert(['seed_key' => $key, 'added_at' => now()]);
            });
            $added++;
        }

        return $added;
    }
}
