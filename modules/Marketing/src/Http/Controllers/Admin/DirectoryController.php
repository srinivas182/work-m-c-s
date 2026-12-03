<?php

declare(strict_types=1);

namespace Wurk\Marketing\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Marketing\Jobs\AddSampleBusinesses;
use Wurk\Marketing\Models\Listing;
use Wurk\Marketing\Support\Directories;
use Wurk\Marketing\Support\SampleBusinesses;
use Wurk\Security\Contracts\PlatformSettings;

/** Admin → Business directory (Sprint 67): open or close wurkafrica.com/find, and sample businesses for a new server. */
final class DirectoryController
{
    public function __construct(private readonly Directories $directories, private readonly SampleBusinesses $samples) {}

    public function show(): Response
    {
        $visible = Listing::query()->where('visible', true);

        return Inertia::render('Marketing::Admin/Directory', [
            'on' => $this->directories->businessesOn(),
            'listed' => (clone $visible)->where('handle', 'not like', SampleBusinesses::PREFIX.'%')->count(),
            'samples' => $this->samples->count(),
            'notListed' => Listing::query()->where('visible', false)->count(),
            'url' => 'https://'.config('wurk.domains.root').'/find',
        ]);
    }

    public function update(Request $request, AuditLog $audit): RedirectResponse
    {
        $on = (bool) $request->validate(['on' => ['required', 'boolean']])['on'];
        $this->directories->set('businesses', $on, (string) $request->user()?->getAuthIdentifier());
        $audit->record($on ? 'directory.opened' : 'directory.closed', 'directory', 'businesses', [], ['platform' => true]);

        return back()->with('status', $on ? 'The business directory is open on the website.' : 'The business directory is closed. Listings are kept, ready for when it opens.');
    }

    public function addSamples(PlatformSettings $settings): RedirectResponse
    {
        $settings->set('directory.samples_added', true, null);
        AddSampleBusinesses::dispatch();

        return back()->with('status', 'Adding '.count(SampleBusinesses::BUSINESSES).' sample businesses — their websites take a few minutes to publish.');
    }

    public function removeSamples(AuditLog $audit): RedirectResponse
    {
        $n = $this->samples->remove();
        $audit->record('directory.samples_removed', 'directory', 'businesses', ['removed' => $n], ['platform' => true]);

        return back()->with('status', "Removed {$n} sample businesses.");
    }
}
