<?php

declare(strict_types=1);

namespace Wurk\Growth\Support;

use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Growth\Mail\FundingRequestMail;
use Wurk\Growth\Models\FundingPartner;
use Wurk\Growth\Models\FundingRequest;
use Wurk\Identity\Contracts\PeopleDirectory;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * Funding from the business's own records (Sprint 39). The owner sees which of WURK's partners fit, and sends one a
 * request with the snapshot only after agreeing, for that lender alone. They can withdraw it (the lender is told to
 * delete what it received). WURK is paid a referral fee by the lender on what is funded; it never lends, advises on
 * credit or takes a cut of the business's sales.
 */
final readonly class Funding
{
    public function __construct(private TenantContext $context, private Snapshot $snapshot, private PeopleDirectory $people, private AuditLog $audit) {}

    /** The words the owner agrees to, for one lender. */
    public static function consent(string $partner): string
    {
        return 'I agree that WURK may send '.$partner.' my business’s name, my name, email and phone number, my monthly takings for the last 6 months, '
            .'how long the business has used WURK, and its reviews, so that '.$partner.' can contact me about funding. '.$partner.' decides on any funding '
            .'and its terms; WURK is not a lender and doesn’t give credit advice. I can withdraw this at any time, and '.$partner.' will be asked to delete it.';
    }

    /**
     * Partners, with whether this business fits each (and why not).
     *
     * @param  array{months_on_wurk: int, average_cents: int}  $snapshot
     * @return list<array{id: string, name: string, kind: string, blurb: string, ncr_number: string|null, max_amount_cents: int|null, website: string|null, fits: bool, why: string|null, consent: string}>
     */
    public function partners(array $snapshot): array
    {
        return array_values(FundingPartner::query()->where('active', true)->orderBy('name')->get()->map(fn (FundingPartner $p) => [
            'id' => $p->id, 'name' => $p->name, 'kind' => FundingPartner::KINDS[$p->kind] ?? $p->kind, 'blurb' => $p->blurb, 'ncr_number' => $p->ncr_number,
            'max_amount_cents' => $p->max_amount_cents, 'website' => $p->website,
            'fits' => ($why = $this->whyNot($p, $snapshot)) === null, 'why' => $why, 'consent' => self::consent($p->name),
        ])->all());
    }

    /** @param array{months_on_wurk: int, average_cents: int} $s */
    private function whyNot(FundingPartner $p, array $s): ?string
    {
        if ($s['months_on_wurk'] < $p->min_months) {
            return 'Asks for '.$p->min_months.' months of records on WURK (you have '.$s['months_on_wurk'].').';
        }
        if ($s['average_cents'] < $p->min_monthly_cents) {
            return 'Asks for takings of at least R'.number_format(intdiv($p->min_monthly_cents, 100), 0, '.', ' ').' a month on average.';
        }

        return null;
    }

    /** Sends a request to one partner, with consent. */
    public function apply(string $partnerId, int $amountCents, string $purpose, bool $agreed, string $identityId): FundingRequest
    {
        $partner = FundingPartner::query()->where('active', true)->findOrFail($partnerId);
        if (! $agreed) {
            throw ValidationException::withMessages(['agreed' => 'Tick the box to agree to share your figures with '.$partner->name.'.']);
        }
        $snapshot = $this->snapshot->build();
        if (($why = $this->whyNot($partner, $snapshot)) !== null) {
            throw ValidationException::withMessages(['partner' => $why]);
        }
        if ($partner->max_amount_cents !== null && $amountCents > $partner->max_amount_cents) {
            throw ValidationException::withMessages(['amount' => $partner->name.' funds up to R'.number_format(intdiv($partner->max_amount_cents, 100), 0, '.', ' ').'.']);
        }
        $open = FundingRequest::query()->where('tenant_id', $this->context->id())->where('partner_id', $partner->id)->whereIn('status', ['sent', 'contacted', 'approved'])->exists();
        if ($open) {
            throw ValidationException::withMessages(['partner' => 'You already have a request with '.$partner->name.'. They’ll be in touch.']);
        }
        $who = $this->people->contacts([$identityId])[$identityId] ?? ['name' => '', 'email' => null, 'phone' => null];
        $shared = [...$snapshot, 'owner' => ['name' => $who['name'], 'email' => $who['email'], 'phone' => $this->people->verifiedPhone($identityId) ?? $who['phone']]];
        $request = FundingRequest::query()->create(['tenant_id' => $this->context->id(), 'partner_id' => $partner->id, 'identity_id' => $identityId,
            'amount_cents' => $amountCents, 'purpose' => mb_substr(strip_tags($purpose), 0, 300), 'snapshot' => $shared, 'consent' => self::consent($partner->name),
            'consented_at' => now(), 'status' => 'sent']);
        Mail::to($partner->email)->send(new FundingRequestMail($request->id, $partner->name, $shared, $amountCents, $request->purpose, false));
        $this->audit->record('growth.funding_requested', 'funding_request', $request->id, ['partner' => $partner->name, 'amount_cents' => $amountCents, 'by' => $identityId]);

        return $request;
    }

    /** Withdraws consent: the lender is asked to delete what it received; WURK keeps the record of what was shared. */
    public function withdraw(string $requestId, string $identityId): void
    {
        $r = FundingRequest::query()->where('tenant_id', $this->context->id())->findOrFail($requestId);
        if (in_array($r->status, ['withdrawn', 'funded', 'declined'], true)) {
            throw ValidationException::withMessages(['request' => 'This request is already closed.']);
        }
        $r->update(['status' => 'withdrawn']);
        $partner = $r->partner;
        if ($partner !== null) {
            Mail::to($partner->email)->send(new FundingRequestMail($r->id, $partner->name, $r->snapshot, $r->amount_cents, $r->purpose, true));
        }
        $this->audit->record('growth.funding_withdrawn', 'funding_request', $r->id, ['by' => $identityId]);
    }

    /**
     * This business's requests, newest first.
     *
     * @return list<array{id: string, partner: string, amount_cents: int, purpose: string, status: string, funded_cents: int|null, date: string}>
     */
    public function requests(): array
    {
        return array_values(FundingRequest::query()->with('partner:id,name')->where('tenant_id', $this->context->id())->latest()->limit(20)->get()
            ->map(fn (FundingRequest $r) => ['id' => $r->id, 'partner' => $r->partner->name ?? '', 'amount_cents' => $r->amount_cents, 'purpose' => $r->purpose,
                'status' => $r->status, 'funded_cents' => $r->funded_cents, 'date' => $r->created_at->toDateString()])->all());
    }

    /**
     * Admin: what the lender reported. A funded request earns WURK's fee; the owner hears about each step.
     */
    public static function update(FundingRequest $r, string $status, ?int $fundedCents, ?string $note, string $by): void
    {
        $partner = $r->partner;
        $fee = $status === 'funded' && $fundedCents !== null && $partner !== null ? intdiv($fundedCents * $partner->fee_bp, 10000) : null;
        $r->update(['status' => $status, 'funded_cents' => $status === 'funded' ? $fundedCents : null, 'fee_cents' => $fee, 'note' => $note]);
        app(AuditLog::class)->record('growth.funding_updated', 'funding_request', $r->id, ['status' => $status, 'funded_cents' => $fundedCents, 'fee_cents' => $fee, 'by' => $by]);
        $tenant = app(TenantDirectory::class)->find($r->tenant_id);
        if ($tenant === null) {
            return;
        }
        $words = ['contacted' => 'has been in touch about your request', 'approved' => 'approved your request', 'funded' => 'paid out your funding',
            'declined' => 'couldn’t help this time'][$status] ?? null;
        if ($words !== null) {
            app(TenantContext::class)->run($tenant, fn () => app(PushNotifications::class)->notify('funding', ($partner->name ?? 'The lender').' '.$words,
                'See Money → Funding.', 'https://'.config('wurk.domains.app').'/'.$tenant->handle().'/funding', 'growth.funding'));
        }
    }
}
