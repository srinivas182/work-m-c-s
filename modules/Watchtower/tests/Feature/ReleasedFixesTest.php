<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Wurk\Watchtower\Support\FixRequest;
use Wurk\Watchtower\Support\Recorder;
use Wurk\Watchtower\Support\ReleasedFixes;
use Wurk\Watchtower\Support\Signal;

/** Sprint 93: a released commit that says "Fixes WT-…" marks that problem fixed, once — and if it comes back, it's a regression. */
beforeEach(function () {
    config(['wurk.watchtower.ai' => false, 'wurk.release' => '1.0.0-rc.2']);
    $this->problem = fn (string $group) => app(Recorder::class)->record(new Signal('exception', $group, "Boom {$group}", exceptionClass: 'RuntimeException', location: 'GET /'));
});

it('reads which problems each commit says it fixes, in the ways people write it', function () {
    $log = "abc123\x1fFix: business pages failing under Octane\n\nFixes WT-9GGZ9N, WT-88WA2A and WT-r3ss5n\x1e"
        ."def456\x1fSprint 92: export\n\nSee WT-AAAAAA for context.\x1e"
        ."0aa111\x1fTidy up\n\nfixed: WT-6H269Z & WT-BBBBBB\x1e";

    expect(ReleasedFixes::parse($log))->toBe(['WT-9GGZ9N' => 'abc123', 'WT-88WA2A' => 'abc123', 'WT-R3SS5N' => 'abc123', 'WT-6H269Z' => '0aa111', 'WT-BBBBBB' => '0aa111'])
        ->and(ReleasedFixes::parse('Fixes WT-123ABC'))->toBe(['WT-123ABC' => null]); // a plain message
});

it('marks the problems fixed in this release, leaves the ones already dealt with, and applies each reference once', function () {
    $open = ($this->problem)('a');
    $ignored = ($this->problem)('b');
    $ignored->forceFill(['status' => 'ignored'])->save();
    $file = tempnam(sys_get_temp_dir(), 'log');
    file_put_contents($file, "c1\x1fFixes {$open->reference()}, {$ignored->reference()} and WT-ZZZZZZ\x1e");

    $this->artisan('watchtower:fixes-released', ['--file' => $file])
        ->expectsOutputToContain("Marked fixed: {$open->reference()}")->expectsOutputToContain('Not on this server: WT-ZZZZZZ')->assertSuccessful();
    expect($open->fresh())->status->toBe('fixed')->fixed_in->toBe('1.0.0-rc.2')
        ->and($ignored->fresh()->status)->toBe('ignored')
        ->and(DB::table('watchtower_released_fixes')->orderBy('reference')->pluck('outcome', 'reference')->all())
        ->toEqualCanonicalizing([$open->reference() => 'marked_fixed', $ignored->reference() => 'already_closed', 'WT-ZZZZZZ' => 'not_found']);

    // It comes back: a regression. The next release carries the same commit, but doesn't close it again.
    ($this->problem)('a');
    expect($open->fresh())->status->toBe('new')->regressed_at->not->toBeNull();
    config(['wurk.release' => '1.0.0-rc.3']);
    $this->artisan('watchtower:fixes-released', ['--file' => $file])->expectsOutputToContain('0 problem(s) marked fixed')->assertSuccessful();
    expect($open->fresh()->status)->toBe('new');
    unlink($file);
});

it('asks for the reference in the commit message in every fix request', function () {
    $i = ($this->problem)('c');
    expect(FixRequest::for($i))->toContain("put \"Fixes {$i->reference()}\" in the commit message");
});

it('never guesses between two problems that share a reference', function () {
    $a = ($this->problem)('d');
    $b = ($this->problem)('e');
    DB::table('watchtower_incidents')->where('id', $b->id)->update(['id' => substr($b->id, 0, 20).substr($a->id, -6)]);

    expect(ReleasedFixes::find($a->reference()))->toBeNull();
});
