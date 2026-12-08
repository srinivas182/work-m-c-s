<?php

declare(strict_types=1);

namespace Wurk\Ideas\Support;

use Illuminate\Support\Facades\DB;
use Wurk\Ideas\Models\IdeaTheme;

/**
 * Sprint 102, like Watchtower's "Fixes WT-…": a commit that says "Ships IDEA-7K2Q9M" (or "Shipped", "Ship", several
 * separated by commas or "and") marks that idea live in the release that brings it — the owners who asked are told
 * and their thank-you credits are queued. Each reference is applied once, ever.
 */
final readonly class ShippedIdeas
{
    public function __construct(private IdeaBoard $board) {}

    /** @return array<string, string|null> reference => commit */
    public static function parse(string $log): array
    {
        $found = [];
        foreach (explode("\x1e", $log) as $entry) {
            $parts = explode("\x1f", $entry, 2);
            $commit = count($parts) === 2 ? (trim($parts[0]) ?: null) : null;
            if (preg_match_all('/\bship(?:s|ped)?\b\s*:?\s*((?:IDEA-[A-Z0-9]{6}(?:\s*(?:,|&|\band\b)\s*)?)+)/i', $parts[count($parts) - 1], $m)) {
                foreach ($m[1] as $list) {
                    preg_match_all('/IDEA-[A-Z0-9]{6}/i', $list, $refs);
                    foreach ($refs[0] as $ref) {
                        $found[strtoupper($ref)] ??= $commit;
                    }
                }
            }
        }

        return $found;
    }

    /**
     * @param  array<string, string|null>  $references
     * @return array{shipped: list<string>, already_live: list<string>, not_found: list<string>, done_before: list<string>}
     */
    public function apply(array $references, ?string $release = null): array
    {
        $release ??= mb_substr((string) config('wurk.release', 'dev'), 0, 40) ?: 'dev';
        $result = ['shipped' => [], 'already_live' => [], 'not_found' => [], 'done_before' => []];
        $done = DB::table('idea_released')->whereIn('reference', array_keys($references))->pluck('reference')->all();
        foreach ($references as $reference => $commit) {
            if (in_array($reference, $done, true)) {
                $result['done_before'][] = $reference;

                continue;
            }
            $theme = IdeaTheme::query()->where('code', $reference)->first();
            $outcome = match (true) {
                $theme === null => 'not_found',
                $theme->status === 'live' => 'already_live',
                default => 'shipped',
            };
            if ($outcome === 'shipped' && $theme !== null) {
                $this->board->ship($theme, $release, null);
            }
            DB::table('idea_released')->insert(['reference' => $reference, 'commit' => $commit === null ? null : substr($commit, 0, 40), 'release' => $release, 'outcome' => $outcome, 'applied_at' => now()]);
            $result[$outcome][] = $reference;
        }

        return $result;
    }
}
