<?php

declare(strict_types=1);

namespace Wurk\Watchtower\Support;

use Illuminate\Support\Facades\DB;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Watchtower\Models\Incident;

/**
 * Sprint 93: problems are marked fixed when the fix is released. A commit that says "Fixes WT-9GGZ9N" (or "Fixed",
 * "Fix", with several references separated by commas or "and") marks that problem fixed in the release that brings it,
 * exactly as pressing "Mark fixed" does: if it happens again, it comes back as a regression.
 *
 * Each reference is applied once, ever. A later release carrying the same commit doesn't close the problem again,
 * so a regression after a fix stays open until someone deals with it.
 */
final readonly class ReleasedFixes
{
    public function __construct(private AuditLog $audit) {}

    /**
     * The references each commit says it fixes. Commits are separated by the ASCII record separator (0x1E), with the
     * hash and the message separated by the unit separator (0x1F) — `git log --format='%H%x1f%B%x1e'`. Plain text
     * (one message) works too.
     *
     * @return array<string, string|null> reference => commit
     */
    public static function parse(string $log): array
    {
        $found = [];
        foreach (explode("\x1e", $log) as $entry) {
            $parts = explode("\x1f", $entry, 2);
            $commit = count($parts) === 2 ? (trim($parts[0]) ?: null) : null;
            $message = $parts[count($parts) - 1];
            if (preg_match_all('/\bfix(?:es|ed)?\b\s*:?\s*((?:WT-[A-Z0-9]{6}(?:\s*(?:,|&|\band\b)\s*)?)+)/i', $message, $m)) {
                foreach ($m[1] as $list) {
                    preg_match_all('/WT-[A-Z0-9]{6}/i', $list, $refs);
                    foreach ($refs[0] as $ref) {
                        $found[strtoupper($ref)] ??= $commit;
                    }
                }
            }
        }

        return $found;
    }

    /**
     * Marks the problems fixed in this release, once per reference.
     *
     * @param  array<string, string|null>  $references  reference => commit
     * @return array{marked_fixed: list<string>, already_closed: list<string>, not_found: list<string>, done_before: list<string>}
     */
    public function apply(array $references, ?string $release = null): array
    {
        $release ??= Release::current();
        $result = ['marked_fixed' => [], 'already_closed' => [], 'not_found' => [], 'done_before' => []];
        $done = DB::table('watchtower_released_fixes')->whereIn('reference', array_keys($references))->pluck('reference')->all();
        foreach ($references as $reference => $commit) {
            if (in_array($reference, $done, true)) {
                $result['done_before'][] = $reference;

                continue;
            }
            $incident = self::find($reference);
            $outcome = match (true) {
                $incident === null => 'not_found',
                $incident->status === 'fixed' || $incident->status === 'ignored' => 'already_closed',
                default => 'marked_fixed',
            };
            if ($outcome === 'marked_fixed') {
                $incident?->forceFill(['status' => 'fixed', 'fixed_in' => $release, 'fixed_at' => now(), 'regressed_at' => null, 'ongoing' => false, 'updated_by' => null])->save();
                $this->audit->record('watchtower.fixed_by_release', 'watchtower_incident', $incident?->id, ['reference' => $reference, 'release' => $release, 'commit' => $commit], ['platform' => true]);
            }
            DB::table('watchtower_released_fixes')->insert(['reference' => $reference, 'commit' => $commit === null ? null : substr($commit, 0, 40), 'release' => $release, 'outcome' => $outcome, 'applied_at' => now()]);
            $result[$outcome][] = $reference;
        }

        return $result;
    }

    /** WT- and the last six characters of the problem's ID. */
    public static function find(string $reference): ?Incident
    {
        $tail = strtolower(substr($reference, 3));
        $matches = Incident::query()->where('id', 'like', '%'.$tail)->limit(2)->get();

        return $matches->count() === 1 ? $matches->first() : null; // never guess between two
    }
}
