<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Tests\Support\InteractsWithIdentity;
use Wurk\Website\Support\Uploads\VirusScanner;

uses(InteractsWithIdentity::class);

/* Dec 2026 security: every file uploaded in WURK's back offices is virus-checked before any page sees it. */

beforeEach(function () {
    Route::middleware('web')->post('/_upload-check', fn () => back()->with('status', 'saved'));
    $this->verdict = VirusScanner::CLEAN;
    app()->instance(VirusScanner::class, new class($this) implements VirusScanner
    {
        public function __construct(private object $test) {}

        public function scan(string $contents): ?string
        {
            return $this->test->verdict;
        }
    });
    $this->send = fn () => $this->post($this->app('/_upload-check'), ['photo' => UploadedFile::fake()->image('slip.jpg')]);
});

it('refuses an infected file in plain words', function () {
    $this->verdict = VirusScanner::INFECTED;
    ($this->send)()->assertSessionHasErrors(['photo' => 'This file has a virus or other harmful content, so it wasn’t uploaded. Please check the file and try again.']);
});

it('lets clean files through', function () {
    ($this->send)()->assertSessionDoesntHaveErrors('photo')->assertSessionHas('status', 'saved');
});

it('holds uploads when the scanner is down in production, and lets them through on a test server', function () {
    $this->verdict = null;
    ($this->send)()->assertSessionDoesntHaveErrors('photo'); // testing: not production
    config(['wurk.clamav.when_unavailable' => 'block']);
    ($this->send)()->assertSessionHasErrors(['photo' => 'We couldn’t check this file for viruses just now, so it wasn’t uploaded. Please try again in a few minutes.']);
});

it('passes files too big for the scanner (videos), and requests with no files', function () {
    $this->verdict = VirusScanner::INFECTED;
    config(['wurk.clamav.max_bytes' => 10]);
    ($this->send)()->assertSessionDoesntHaveErrors('photo');
    $this->post($this->app('/_upload-check'), ['name' => 'x'])->assertSessionHas('status', 'saved');
});
