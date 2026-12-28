<?php

declare(strict_types=1);

namespace Wurk\Website\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Support\LocalPages;
use Wurk\Website\Support\Pages;

/** Sprint 141: Website → Local pages ("Box braids in Soweto"). */
final class LocalPagesController
{
    public function show(LocalPages $local, Pages $pages): Response
    {
        $pages->ensureSite();

        return Inertia::render('Website::LocalPages', [...$local->options(), 'maxServices' => LocalPages::MAX_SERVICES, 'maxAreas' => LocalPages::MAX_AREAS,
            'base' => route('tenant.website.local', [], false),
            'site' => (parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https').'://'.app(TenantContext::class)->current()->handle().'.'.config('wurk.domains.root')]);
    }

    public function build(Request $request, LocalPages $local, AuditLog $audit): RedirectResponse
    {
        $data = $request->validate([
            'services' => ['required', 'array', 'min:1', 'max:'.LocalPages::MAX_SERVICES], 'services.*' => ['string', 'max:120'],
            'areas' => ['required', 'array', 'min:1', 'max:'.LocalPages::MAX_AREAS], 'areas.*' => ['string', 'max:60'],
        ]);
        $n = $local->build(array_values($data['services']), array_values($data['areas']), Auth::id() === null ? null : (string) Auth::id());
        $audit->record('website.local_pages_built', 'site', null, ['services' => $data['services'], 'areas' => $data['areas'], 'pages' => $n]);

        return back()->with('status', $n === 1 ? 'Your local page is live.' : "Your {$n} local pages are live.");
    }

    public function clear(LocalPages $local, AuditLog $audit): RedirectResponse
    {
        $local->clear();
        $audit->record('website.local_pages_removed', 'site', null, []);

        return back()->with('status', 'Your local pages were removed.');
    }
}
