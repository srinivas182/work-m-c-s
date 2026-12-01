<?php

declare(strict_types=1);

namespace Wurk\Growth\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Growth\Support\Funding;
use Wurk\Growth\Support\Snapshot;

/** Money → Funding (Sprint 39): the business in figures, partners that fit, requests with consent, and withdrawing. */
final readonly class FundingController
{
    public function __construct(private Funding $funding, private Snapshot $snapshot) {}

    public function show(): Response
    {
        $s = $this->snapshot->build();

        return Inertia::render('Growth::Funding', ['snapshot' => $s, 'partners' => $this->funding->partners($s), 'requests' => $this->funding->requests()]);
    }

    public function apply(Request $request): RedirectResponse
    {
        $d = $request->validate(['partner' => ['required', 'string', 'size:26'], 'amount' => ['required', 'integer', 'min:1000', 'max:50000000'],
            'purpose' => ['required', 'string', 'max:300'], 'agreed' => ['required', 'boolean']]);
        $partner = $this->funding->apply($d['partner'], (int) $d['amount'] * 100, $d['purpose'], (bool) $d['agreed'], (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', 'Sent to '.($partner->partner->name ?? 'the lender').'. They’ll contact you directly, usually within two working days.');
    }

    public function withdraw(Request $request, string $fundingRequest): RedirectResponse
    {
        $this->funding->withdraw($fundingRequest, (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', 'Withdrawn. We’ve asked the lender to delete your details.');
    }
}
