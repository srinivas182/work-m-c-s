<?php

declare(strict_types=1);

namespace Wurk\Marketing\Http\Controllers\Tenant;

use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Marketing\Models\Listing;
use Wurk\Marketing\Support\Directories;
use Wurk\Marketing\Support\Directory;
use Wurk\Marketing\Support\ProfileStrength;
use Wurk\Marketing\Support\ShopLocalResults;
use Wurk\Platform\Contracts\ProfileSections;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Website → Shop Local profile (Sprint 34 as "Directory listing"): how the business shows on Shop Local — its profile
 * strength and what to add (72), its Trust Score (70), its area, or leaving it.
 */
final readonly class ListingController
{
    public function __construct(private TenantContext $context, private Directory $directory) {}

    public function show(): Response
    {
        $l = $this->directory->refresh($this->context->current());

        return Inertia::render('Marketing::Tenant/Listing', [
            'listing' => ['name' => $l->name, 'summary' => $l->summary, 'suburb' => $l->suburb, 'city' => $l->city, 'listed' => $l->listed, 'visible' => $l->visible,
                'services' => count($l->services ?? []), 'reviews' => $l->reviews, 'trade' => $l->trade, 'bookable' => $l->bookable,
                'trust' => $l->trust_score, 'trustParts' => $l->trust ?? [], // 70: their Trust Score and how to raise it
                'pin' => $l->lat === null || $l->lng === null ? null : ['lat' => $l->lat, 'lng' => $l->lng]], // 74: their place on the map
            'mapStyle' => (string) config('wurk.maps.style'),
            // 72: how complete their profile is, and where on their website each part is edited (or added)
            'strength' => ProfileStrength::of($l),
            // 76: what Shop Local did for them: the last 30 days against the 30 before
            'results' => app(ShopLocalResults::class)->between(CarbonImmutable::now('Africa/Johannesburg')->subDays(29)->startOfDay(), CarbonImmutable::now('Africa/Johannesburg')),
            'links' => app()->bound(ProfileSections::class) ? app(ProfileSections::class)->links() : [],
            'url' => 'https://'.config('wurk.domains.root').'/b/'.$l->handle,
            'rootDomain' => (string) config('wurk.domains.root'),
            'directoryOn' => app(Directories::class)->businessesOn(), // 67: before WURK opens it, the listing waits
        ]);
    }

    /** Sprint 72: adds a section the profile needs to their website (a draft to fill in and publish) and opens it. */
    public function addSection(Request $request, AuditLog $audit): RedirectResponse
    {
        $key = (string) $request->validate(['section' => ['required', 'string', 'in:'.implode(',', ProfileStrength::SECTIONS)]])['section'];
        $href = app(ProfileSections::class)->add($key) ?? abort(404);
        $audit->record('directory.section_added', 'listing', $this->context->id(), ['section' => $key]);

        return redirect($href)->with('status', 'Added to your website. Fill it in and press Publish. Your Shop Local profile updates when you publish.');
    }

    /** Sprint 72: "Update my profile now" — what their published website says, on Shop Local straight away. */
    public function refresh(): RedirectResponse
    {
        $this->directory->refresh($this->context->current());

        return back()->with('status', 'Your Shop Local profile is up to date with your published website.');
    }

    /** Sprint 74: where the business is, on Shop Local's map (a pin the owner places; or taken off). */
    public function pin(Request $request, AuditLog $audit): RedirectResponse
    {
        $d = $request->validate(['lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'], 'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat']]);
        $l = $this->directory->refresh($this->context->current());
        $set = isset($d['lat'], $d['lng']);
        $l->update($set ? ['lat' => round((float) $d['lat'], 6), 'lng' => round((float) $d['lng'], 6), 'pin_source' => 'owner'] : ['lat' => null, 'lng' => null, 'pin_source' => null]);
        $audit->record('directory.pin_saved', 'listing', $this->context->id(), ['set' => $set]);

        return back()->with('status', $set ? 'Saved. Customers nearby now find you on the map.' : 'Your pin is off the map.');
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
