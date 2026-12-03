<?php

declare(strict_types=1);

namespace Wurk\Marketing\Http\Controllers\Tenant;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Marketing\Models\Listing;
use Wurk\Marketing\Support\Directories;
use Wurk\Marketing\Support\Directory;
use Wurk\Tenancy\Contracts\TenantContext;

/** Website → Directory listing (Sprint 34): how the business shows in the WURK Directory, its area, or leaving it. */
final readonly class ListingController
{
    public function __construct(private TenantContext $context, private Directory $directory) {}

    public function show(): Response
    {
        $l = $this->directory->refresh($this->context->current());

        return Inertia::render('Marketing::Tenant/Listing', [
            'listing' => ['name' => $l->name, 'summary' => $l->summary, 'suburb' => $l->suburb, 'city' => $l->city, 'listed' => $l->listed, 'visible' => $l->visible,
                'services' => count($l->services ?? []), 'reviews' => $l->reviews, 'trade' => $l->trade, 'bookable' => $l->bookable,
                'trust' => $l->trust_score, 'trustParts' => $l->trust ?? []], // 70: their Trust Score and how to raise it
            'url' => 'https://'.config('wurk.domains.root').'/b/'.$l->handle,
            'rootDomain' => (string) config('wurk.domains.root'),
            'directoryOn' => app(Directories::class)->businessesOn(), // 67: before WURK opens it, the listing waits
            'missing' => array_values(array_filter([
                $l->summary === null ? 'a few words about the business (your home page’s main text)' : null,
                $l->services === [] ? 'your services and prices' : null,
                $l->city === null ? 'your town' : null,
                $l->phone === null && $l->whatsapp === null ? 'a phone or WhatsApp number' : null,
            ])),
        ]);
    }

    public function save(Request $request, AuditLog $audit): RedirectResponse
    {
        $d = $request->validate(['listed' => ['required', 'boolean'], 'suburb' => ['nullable', 'string', 'max:80'], 'city' => ['nullable', 'string', 'max:80']]);
        $l = $this->directory->refresh($this->context->current());
        $l->update(['listed' => (bool) $d['listed'], 'suburb' => ($s = trim(strip_tags((string) ($d['suburb'] ?? '')))) === '' ? null : $s,
            'city' => ($c = trim(strip_tags((string) ($d['city'] ?? '')))) === '' ? null : $c, 'owner_set' => true]);
        $this->directory->refresh($this->context->current());
        $audit->record('directory.listing_saved', 'listing', $this->context->id(), ['listed' => (bool) $d['listed']]);

        return back()->with('status', $d['listed'] ? 'Saved. Your listing is up to date.' : 'You’re out of the WURK Directory. Switch it back on any time.');
    }
}
