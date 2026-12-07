<?php

declare(strict_types=1);

use Tests\Support\InteractsWithIdentity;
use Wurk\Watchtower\Models\Incident;
use Wurk\Watchtower\Support\Recorder;
use Wurk\Watchtower\Support\Signal;

uses(InteractsWithIdentity::class);

/** Sprint 92: export what the Watchtower filters show — a spreadsheet with each problem's fix request, or the fix requests as one file. */
beforeEach(function () {
    config(['wurk.watchtower.ai' => false]);
    $record = fn (Signal $s) => app(Recorder::class)->record($s);
    $record(new Signal('job', 'sites|SiteBuilder.php:42', 'QueryException: Data too long', severity: 'high', exceptionClass: 'QueryException', message: 'Data too long for column', location: 'job AddSampleBusinesses'));
    $record(new Signal('exception', 'signup|Shards.php:30', 'InvalidArgumentException: Database connection not configured', exceptionClass: 'InvalidArgumentException', location: 'POST signup/complete'));
    $record(new Signal('frontend', 'react-418', '=HYPERLINK("http://evil")', location: 'browser'));
    Incident::query()->where('title', 'like', '%HYPERLINK%')->update(['status' => 'ignored']);
    $this->engineer = $this->staffWithRole('engineering', 'eng@wurk.co.za');
    $this->export = fn (string $query) => $this->actingAs($this->engineer)->get($this->admin('/watchtower/export?'.$query));
});

it('exports the filtered problems as a spreadsheet, worst first, each with its fix request', function () {
    $csv = ($this->export)('view=open&format=csv')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8')->streamedContent();
    $rows = array_map(fn ($l) => str_getcsv($l, escape: ''), preg_split('/\r?\n(?=WT-|$)/', ltrim($csv, "\u{FEFF}")));

    expect($rows[0])->toContain('Reference', 'Problem', 'Fix request')
        ->and(substr_count($csv, '## WURK fix request'))->toBe(2) // the ignored one isn't open
        ->and($csv)->toContain('QueryException: Data too long', 'InvalidArgumentException: Database connection not configured')
        ->and(strpos($csv, 'Data too long'))->toBeLessThan(strpos($csv, 'not configured')); // high before normal
});

it('follows the severity and kind filters, and never lets a title become a spreadsheet formula', function () {
    $high = ($this->export)('view=all&severity=high&format=csv')->streamedContent();
    expect($high)->toContain('Data too long')->not->toContain('not configured');

    $all = ($this->export)('view=all&kind=frontend&format=csv')->streamedContent();
    expect($all)->toContain("'=HYPERLINK")->not->toContain(',=HYPERLINK');
});

it('exports every fix request as one text file to paste or attach', function () {
    $md = ($this->export)('view=all&format=md')->assertOk()->assertDownload()->streamedContent();

    expect($md)->toStartWith('# WURK Watchtower — All problems (3,')
        ->and(substr_count($md, '## WURK fix request'))->toBe(3)
        ->and($md)->toContain('Please find the root cause');
});

it('is for staff who can see Watchtower', function () {
    $finance = $this->staffWithRole('finance', 'money@wurk.co.za');
    $this->actingAs($finance)->get($this->admin('/watchtower/export'))->assertForbidden();
});
