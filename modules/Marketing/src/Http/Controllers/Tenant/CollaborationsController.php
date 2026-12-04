<?php

declare(strict_types=1);

namespace Wurk\Marketing\Http\Controllers\Tenant;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Wurk\Marketing\Models\Collaboration;
use Wurk\Marketing\Models\Influencer;
use Wurk\Marketing\Support\CreatorCollaborations;
use Wurk\Marketing\Support\Directories;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Marketing → Influencers → paid collaborations (Sprint 77): the business sends a brief and a price, pays WURK once the
 * creator agrees, then approves the work (or asks for changes once, or tells WURK about a problem).
 */
final readonly class CollaborationsController
{
    public function __construct(private TenantContext $context, private CreatorCollaborations $collabs) {}

    public function propose(Request $request, string $influencer): RedirectResponse
    {
        abort_unless(app(Directories::class)->influencersOn(), 404);
        $i = Influencer::query()->findOrFail($influencer);
        $d = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'deliverables' => ['required', 'string', 'min:5', 'max:600'],
            'brief' => ['required', 'string', 'min:20', 'max:2000'],
            'due_on' => ['required', 'date', 'after:today', 'before:+120 days'],
            'price' => ['required', 'numeric', 'min:100', 'max:200000'],
        ], ['price.min' => 'The smallest paid collaboration is R100.', 'brief.min' => 'Tell them a little more: what you sell, who to reach, and what you’d like them to say.']);
        if ($i->sample) {
            return back()->with('status', 'That’s a sample profile, so nobody will answer — real creators appear here as WURK approves them.');
        }
        $this->collabs->propose($this->context->id(), $i, ['title' => strip_tags($d['title']), 'deliverables' => strip_tags($d['deliverables']), 'brief' => strip_tags($d['brief']),
            'due_on' => $d['due_on'], 'price_cents' => (int) round((float) $d['price'] * 100)]);

        return back()->with('status', "Sent to {$i->name}. When they accept, you pay WURK and they start — WURK holds the money until you approve their posts.");
    }

    public function takeCounter(string $collaboration): RedirectResponse
    {
        $this->collabs->takeCounter($this->mine($collaboration), $this->context->id());

        return back()->with('status', 'Agreed at their price. Pay to get them started.');
    }

    public function cancel(string $collaboration): RedirectResponse
    {
        $this->collabs->cancel($this->mine($collaboration), $this->context->id());

        return back()->with('status', 'Called off. Nothing was paid.');
    }

    public function pay(Request $request, string $collaboration): Response
    {
        $c = $this->mine($collaboration);
        $provider = (string) $request->validate(['provider' => ['required', 'string', 'max:30']])['provider'];
        $back = route('tenant.influencers');
        $url = $this->collabs->checkout($c, $this->context->id(), $provider, route('tenant.influencers.collabs.paid'), $back, $request->user()?->getAttribute('email'));

        return Inertia::location($url);
    }

    public function paid(Request $request): RedirectResponse
    {
        $reference = (string) $request->query('reference', '');
        $c = $this->collabs->handles($reference) ? $this->collabs->confirm($reference) : null;
        abort_unless($c === null || $c->tenant_id === $this->context->id(), 404);

        return redirect()->route('tenant.influencers')->with('status', $c?->status === 'funded'
            ? "Paid — {$c->title} has started. WURK holds the money until you approve the posts."
            : 'We’re waiting for the payment to be confirmed. It shows here as soon as it is.');
    }

    public function approve(string $collaboration): RedirectResponse
    {
        $this->collabs->approve($this->mine($collaboration), $this->context->id());

        return back()->with('status', 'Approved — WURK pays the creator. Thank you!');
    }

    public function changes(Request $request, string $collaboration): RedirectResponse
    {
        $what = (string) $request->validate(['what' => ['required', 'string', 'min:10', 'max:600']])['what'];
        $this->collabs->askChanges($this->mine($collaboration), $this->context->id(), strip_tags($what));

        return back()->with('status', 'Sent. They’ll make the changes and add the links again.');
    }

    public function problem(Request $request, string $collaboration): RedirectResponse
    {
        $what = (string) $request->validate(['what' => ['required', 'string', 'min:10', 'max:600']])['what'];
        $this->collabs->problem($this->mine($collaboration), $this->context->id(), strip_tags($what));

        return back()->with('status', 'WURK will look at it within 2 working days and contact you both. The money stays with WURK until then.');
    }

    private function mine(string $id): Collaboration
    {
        return Collaboration::query()->where('tenant_id', $this->context->id())->findOrFail($id);
    }
}
