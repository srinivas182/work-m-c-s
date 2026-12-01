<?php

declare(strict_types=1);

use Wurk\Website\Support\Uploads\ClamdScanner;
use Wurk\Website\Support\Uploads\UnscannedTestScanner;
use Wurk\Website\Support\Uploads\VirusScanner;

/*
 * The VPS test server may run without ClamAV (CLAMAV_HOST=off): files are then released unscanned so testers can use
 * uploads — but never in production, where "off" is just an unreachable scanner and files stay held.
 */

it('uses ClamAV normally', function () {
    config(['wurk.clamav.host' => 'clamav']);
    expect(app(VirusScanner::class))->toBeInstanceOf(ClamdScanner::class);
});

it('releases files unscanned on a test server with scanning off', function () {
    config(['wurk.clamav.host' => 'off']);
    $scanner = app(VirusScanner::class);
    expect($scanner)->toBeInstanceOf(UnscannedTestScanner::class)->and($scanner->scan('anything'))->toBe(VirusScanner::CLEAN);
});

it('never switches scanning off in production: the file is held', function () {
    config(['wurk.clamav.host' => 'off']);
    app()->detectEnvironment(fn () => 'production');
    try {
        $scanner = app(VirusScanner::class);
        expect($scanner)->toBeInstanceOf(ClamdScanner::class)->and($scanner->scan('anything'))->toBeNull();
    } finally {
        app()->detectEnvironment(fn () => 'testing');
    }
});
